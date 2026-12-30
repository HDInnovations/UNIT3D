/**
 * Selects rows of a list in the browser: one by one, by group, all of them, or by dragging across
 * them, which Escape takes back.
 *
 * <section x-data="bulkSelect($wire.entangle('checked'))">
 *     <header data-select-header>
 *         <input type="checkbox" x-bind="selectAll" />
 *         <button x-bind="deselectAll">Deselect all</button>
 *     </header>
 *     <details data-select-group>
 *         <summary><x-bulk-select.group /> Group</summary>
 *         <table>
 *             <tr><x-bulk-select.item :value="1" /></tr>
 *         </table>
 *     </details>
 * </section>
 *
 * The header and the groups are optional, and groups can be nested. While a header with
 * `position: sticky` is pinned, a drag scrolls the list from below it. `selected` holds the values
 * of the selected rows, and a row that leaves the list is deselected.
 */

const ITEM = '[x-bind="selectItem"]';
const GROUP = '[x-bind="selectGroup"]';
const ALL = '[x-bind="selectAll"]';
const HEADER = '[data-select-header]';
const CHECKBOX = 'input[type="checkbox"]';

// How close to the edge of the list a drag scrolls the page, and by how much per frame at most.
const EDGE = 40;
const FASTEST = 20;

const checkboxOf = (handle) => handle.querySelector(CHECKBOX);
const itemsIn = (root) => Array.from(root.querySelectorAll(`${ITEM} ${CHECKBOX}`));
const itemsOf = (handle) =>
    handle.matches(ITEM) ? [checkboxOf(handle)] : itemsIn(handle.closest('[data-select-group]'));

/**
 * The farthest stop from the first one that the pointer has reached. Over a gap between two stops,
 * such as the header of a group, it stays on the last one reached.
 */
const reachedStop = (stops, from, y) => {
    let at = from;

    if (y >= stops[from].top) {
        while (at + 1 < stops.length && stops[at + 1].top <= y) {
            at++;
        }
    } else {
        while (at > 0 && stops[at - 1].bottom >= y) {
            at--;
        }
    }

    return at;
};

/**
 * How far to scroll in a frame: faster the closer the pointer is to the edge.
 */
const scrollSpeed = (y, top, bottom) => {
    const depth = y < top + EDGE ? y - top - EDGE : Math.max(0, y - bottom + EDGE);

    return Math.round(FASTEST * Math.max(-1, Math.min(1, depth / EDGE)));
};

/**
 * Whether the items can have changed, rather than only some text.
 */
const changesItems = (mutations) =>
    mutations.some(
        ({ type, addedNodes, removedNodes }) =>
            type === 'attributes' ||
            [...addedNodes, ...removedNodes].some((node) => node.nodeType === Node.ELEMENT_NODE),
    );

const pressable = {
    ['x-on:change']() {
        this.select(itemsOf(this.$el), checkboxOf(this.$el).checked);
    },
    ['x-on:pointerdown']() {
        this.startDrag(this.$el, this.$event);
    },
};

export default (selected = []) => {
    let root = null;
    let observer = null;
    let drag = null;

    // Cached until the list changes
    let items = [];
    let summaries = [];

    return {
        selected: selected,
        init() {
            // Inside of a nested component, `this.$root` is the root of that one
            root = this.$root;

            this.$watch('selected', () => this.refresh());

            observer = new MutationObserver((mutations) => {
                if (changesItems(mutations)) {
                    this.redrawn();
                }
            });
            observer.observe(root, {
                attributeFilter: ['value'],
                childList: true,
                subtree: true,
            });

            this.scan();
            this.refresh();
        },
        destroy() {
            this.endDrag();
            observer.disconnect();
        },
        selectAll: {
            ['x-on:change']() {
                this.select(items, this.$el.checked);
            },
        },
        deselectAll: {
            ['x-on:click']() {
                this.selected = [];
            },
            ['x-bind:disabled']() {
                return this.selected.length === 0;
            },
        },
        selectGroup: {
            ...pressable,
            // A click would fold the group
            ['x-on:click.stop']() {
                if (this.$event.target !== checkboxOf(this.$el)) {
                    this.$event.preventDefault();
                    checkboxOf(this.$el).click();
                }
            },
        },
        selectItem: {
            ...pressable,
            ['x-on:click.self']() {
                checkboxOf(this.$el).click();
            },
        },
        select(items, wanted, selected = this.selected) {
            const values = new Set(selected.map(String));

            items.forEach((item) => (wanted ? values.add(item.value) : values.delete(item.value)));

            this.selected = Array.from(values);
        },
        scan() {
            items = itemsIn(root);
            summaries = [
                ...Array.from(root.querySelectorAll(ALL), (checkbox) => ({ checkbox, items })),
                ...Array.from(root.querySelectorAll(GROUP), (group) => ({
                    checkbox: checkboxOf(group),
                    items: itemsOf(group),
                })),
            ];
        },
        /**
         * Checks what is selected. A checkbox for several items gets a dash when only some are.
         */
        refresh() {
            const values = new Set(this.selected.map(String));

            items.forEach((item) => (item.checked = values.has(item.value)));

            summaries.forEach(({ checkbox, items }) => {
                const count = items.filter((item) => item.checked).length;

                checkbox.checked = count > 0 && count === items.length;
                checkbox.indeterminate = count > 0 && count < items.length;
            });
        },
        redrawn() {
            const before = items;

            this.scan();

            if (
                before.length !== items.length ||
                before.some((item, index) => item !== items[index])
            ) {
                this.cancelDrag();
            }

            const shown = new Set(items.map((item) => item.value));
            const selected = this.selected.filter((value) => shown.has(String(value)));

            if (selected.length < this.selected.length) {
                this.selected = selected;
            } else {
                this.refresh();
            }
        },
        startDrag(handle, event) {
            if (event.button !== 0 || !event.isPrimary) {
                return;
            }

            this.endDrag();

            const listeners = new AbortController();
            const listen = (type, listener) =>
                window.addEventListener(
                    type,
                    (event) => {
                        // Not of another finger
                        if ((event.pointerId ?? drag.pointerId) === drag.pointerId) {
                            listener(event);
                        }
                    },
                    // Scroll events don't bubble
                    { capture: type === 'scroll', signal: listeners.signal },
                );
            const abandon = () => {
                this.cancelDrag();
                this.endDrag();
            };

            drag = {
                handle,
                listeners,
                pointerId: event.pointerId,
                startY: event.clientY,
                y: event.clientY,
                stops: null,
                frame: null,
                cancelled: false,
            };

            listen('pointermove', (event) => {
                // Let go outside the window
                if (event.buttons === 0) {
                    this.endDrag();

                    return;
                }

                drag.y = event.clientY;
                this.dragOver();
            });
            listen('scroll', () => this.dragOver());
            listen('pointerup', (event) => {
                // A quick drag of the mouse can be let go without a move before
                if (event.pointerType === 'mouse') {
                    drag.y = event.clientY;
                    this.dragOver();
                }

                // A click that slips off the checkbox sideways still is one
                if (!drag.stops && !drag.cancelled && !drag.handle.contains(event.target)) {
                    checkboxOf(drag.handle).click();
                    drag.cancelled = true;
                }

                this.endDrag(true);
            });
            // The browser would drag text that is marked
            listen('dragstart', (event) => event.preventDefault());
            listen('pointercancel', abandon);
            listen('blur', abandon);
            listen('keydown', (event) => {
                if (event.key === 'Escape') {
                    this.cancelDrag();
                }
            });
        },
        /**
         * Gives every item from the first to the one reached the state the first one turns to, and
         * the others back the state they had.
         */
        dragOver() {
            if (drag.cancelled) {
                return;
            }

            const { top, bottom } = drag.handle.parentElement.getBoundingClientRect();

            if (!drag.stops) {
                // Still a click
                if (drag.y >= top && drag.y < bottom) {
                    return;
                }

                this.measureDrag(top);
            }

            if (!drag.frame) {
                this.scrollDrag();
            }

            const to = reachedStop(drag.stops, drag.from, drag.y - top);

            if (to === drag.to) {
                return;
            }

            drag.to = to;
            this.select(
                drag.stops
                    .slice(Math.min(drag.from, to), Math.max(drag.from, to) + 1)
                    .flatMap((stop) => stop.items),
                drag.wanted,
                drag.before,
            );
        },
        /**
         * Measures from where the drag began, which holds however the list scrolls or moves.
         */
        measureDrag(origin) {
            const kind = drag.handle.matches(ITEM) ? ITEM : GROUP;
            const handles = Array.from(root.querySelectorAll(kind)).filter((handle) =>
                handle.checkVisibility(),
            );

            drag.stops = handles.map((handle) => {
                const { top, bottom } = handle.parentElement.getBoundingClientRect();

                return {
                    top: top - origin,
                    bottom: bottom - origin,
                    items: itemsOf(handle),
                };
            });
            drag.from = handles.indexOf(drag.handle);
            drag.to = null;
            drag.before = Array.from(this.selected);
            drag.wanted = !itemsOf(drag.handle).every((item) => item.checked);
            drag.header = root.querySelector(HEADER);
            drag.pinned = parseFloat(drag.header && getComputedStyle(drag.header).top) || 0;
        },
        /**
         * Scrolls for as long as the drag is held at an edge of the list and there is more of it.
         */
        scrollDrag() {
            const header = drag.header?.getBoundingClientRect();
            const isPinned = header && Math.round(header.top) <= drag.pinned;
            const top = isPinned ? Math.max(header.bottom, drag.pinned) : drag.pinned;
            const speed = scrollSpeed(drag.y, top, window.innerHeight);
            const before = window.scrollY;

            drag.frame = null;

            // Not away from where the drag is heading, when it starts close to an edge
            if (speed !== 0 && Math.sign(speed) === Math.sign(drag.y - drag.startY)) {
                window.scrollBy({ top: speed, behavior: 'instant' });
            }

            if (window.scrollY !== before) {
                drag.frame = requestAnimationFrame(() => this.scrollDrag());
            }
        },
        cancelDrag() {
            if (!drag || drag.cancelled) {
                return;
            }

            if (drag.stops) {
                this.selected = drag.before;
            }

            drag.cancelled = true;
            cancelAnimationFrame(drag.frame);
        },
        endDrag(released = false) {
            if (!drag) {
                return;
            }

            const dragged = drag.stops || drag.cancelled;

            drag.listeners.abort();
            cancelAnimationFrame(drag.frame);
            drag = null;

            // Letting go sends a click as well, which would toggle the checkbox under the pointer
            if (released && dragged) {
                const click = new AbortController();
                const once = { capture: true, once: true, signal: click.signal };

                window.addEventListener(
                    'click',
                    (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        click.abort();
                    },
                    once,
                );
                window.addEventListener('pointerdown', () => click.abort(), once);
                setTimeout(() => click.abort());
            }
        },
    };
};
