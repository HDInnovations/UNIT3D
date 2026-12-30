const KINDS = ['complete', 'specials', 'special', 'season', 'pack', 'episode'];

const dropdownsIn = (root, kinds) =>
    Array.from(
        root.querySelectorAll(kinds.map((kind) => `summary[x-bind="${kind}"]`).join()),
        (summary) => summary.parentElement,
    );

export default () => ({
    expanded: false,
    observer: null,
    init() {
        // Only the expand-all button uses `expanded`
        if (!this.$root.querySelector('[x-bind="all"]')) {
            return;
        }

        const refresh = () => {
            const dropdowns = dropdownsIn(document, KINDS);

            this.expanded = dropdowns.length > 0 && dropdowns.every((el) => el.open);
        };

        this.observer = new MutationObserver(refresh);
        this.observer.observe(this.$root, {
            attributeFilter: ['open'],
            childList: true,
            subtree: true,
        });

        refresh();
    },
    destroy() {
        this.observer?.disconnect();
    },
    complete: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, KINDS);
        },
    },
    specials: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, KINDS);
        },
    },
    special: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(this.$el.parentNode.parentNode, ['special']);
        },
    },
    season: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, KINDS);
        },
    },
    pack: {},
    episode: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(this.$el.parentNode.parentNode, ['episode']);
        },
    },
    all: {
        ['x-on:click.prevent']() {
            this.toggle(document, KINDS);
        },
    },
    toggle(root, kinds) {
        const dropdowns = dropdownsIn(root, kinds);
        const open = !dropdowns.every((el) => el.open);

        dropdowns.forEach((el) => (el.open = open));
    },
});
