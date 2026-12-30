/**
 * Lets a header with `position: sticky` stop below the header of the site, which not every theme
 * pins, through `--pinned-header-height`.
 */
export default () => ({
    observer: null,
    init() {
        this.observer = new ResizeObserver(([{ target }]) => {
            const isPinned = ['sticky', 'fixed'].includes(getComputedStyle(target).position);

            document.documentElement.style.setProperty(
                '--pinned-header-height',
                `${isPinned ? target.offsetHeight : 0}px`,
            );
        });

        document.querySelectorAll('body > header').forEach((el) => this.observer.observe(el));
    },
    destroy() {
        this.observer.disconnect();
    },
});
