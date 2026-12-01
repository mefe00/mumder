/*
 * Scroll state of the floating header (resources/views/components/site-header.blade.php). It only flips data-scrolled
 * once the page has moved; the stylesheet deepens the shadow of the bar. A plain state change, not an entrance animation.
 * Alpine's CSP build: the markup only names properties and bindings.
 */
document.addEventListener('alpine:init', () => {
    const THRESHOLD = 24;

    window.Alpine.data('siteHeaderScroll', () => ({
        scrolled: false,

        init() {
            this.sync();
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
