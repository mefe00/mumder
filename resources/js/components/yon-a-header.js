/*
 * Direction A header (resources/views/onizleme/ana-sayfa/a.blade.php): transparent with white text over the hero,
 * white with a shadow once the page has moved. It only flips data-scrolled; the colours are classes in the markup.
 * A plain state change, not an entrance animation. Alpine's CSP build: the markup only names properties and bindings.
 */
document.addEventListener('alpine:init', () => {
    const THRESHOLD = 24;

    window.Alpine.data('yonAHeader', () => ({
        scrolled: false,

        init() {
            this.sync();

            /*
             * The drawer (the shared `mobileMenu` component) moves focus to "Kapat" on the next tick, but Alpine's x-show
             * shows the drawer one animation frame later, so that focus() can land on a hidden button and be lost.
             * Once the drawer is on screen, put the focus there. Harmless when the shared component already did it.
             */
            this.$root.addEventListener('click', (event) => {
                if (!event.target.closest('[aria-controls="mobil-menu"]')) return;

                const close = this.$root.querySelector('[data-drawer-close]');
                const focusWhenShown = (tries) => {
                    if (close.offsetParent !== null) {
                        if (document.activeElement !== close) close.focus();
                    } else if (tries > 0) {
                        requestAnimationFrame(() => focusWhenShown(tries - 1));
                    }
                };

                requestAnimationFrame(() => focusWhenShown(5));
            });
        },

        sync() {
            this.scrolled = window.scrollY > THRESHOLD;
        },

        root: {
            ['@scroll.window.passive']() {
                this.sync();
            },
            [':data-scrolled']() {
                return this.scrolled ? 'true' : 'false';
            },
        },
    }));
});
