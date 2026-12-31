const ALL_DROPDOWNS = ['complete', 'specials', 'special', 'season', 'pack', 'episode'];

export default () => ({
    complete: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, ALL_DROPDOWNS);
        },
    },
    specials: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, ALL_DROPDOWNS);
        },
    },
    special: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(this.$el.parentNode.parentNode, ['special']);
        },
    },
    season: {
        ['x-on:click.ctrl.prevent']() {
            this.toggle(document, ALL_DROPDOWNS);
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
            this.toggle(document, ALL_DROPDOWNS);
        },
    },
    toggle(root, dropdowns) {
        let query = dropdowns.map((dropdown) => `details:has([x-bind="${dropdown}"])`).join();

        let elements = root.querySelectorAll(query);

        if (Array.from(elements).every((el) => el.open)) {
            elements.forEach((el) => (el.open = false));
        } else {
            elements.forEach((el) => (el.open = true));
        }
    },
});
