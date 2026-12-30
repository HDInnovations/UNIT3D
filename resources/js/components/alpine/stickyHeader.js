/**
 * Tells `.panel__header--sticky` where the header of the site ends. Its height depends on the width
 * of the window, and not every theme pins it.
 */
export default () => ({
    observer: null,
    init() {
        this.observer = new ResizeObserver(([{ target }]) => {
            const isPinned = getComputedStyle(target).position === 'sticky';

            document.documentElement.style.setProperty(
                '--pinned-header-height',
                `${isPinned ? target.getBoundingClientRect().height : 0}px`,
            );
        });

        this.observer.observe(document.querySelector('body > header'));
    },
    destroy() {
        this.observer.disconnect();
    },
});
