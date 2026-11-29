/*
 * Mobile menu (resources/views/components/nav/mobile-menu.blade.php): a full-screen dialog opened by the "Menü" button
 * below 1024 px. Alpine's CSP build only understands names in the markup, so the logic lives here.
 *
 *  - Opening moves focus to the "Kapat" button, keeps Tab and Shift+Tab inside the drawer (and pulls stray focus back)
 *    and locks the page behind it (no scrolling).
 *  - Esc (anywhere) and "Kapat" close it; focus returns to the "Menü" button.
 *  - Growing the window to desktop width closes it without touching focus.
 */
document.addEventListener('alpine:init', () => {
    const FOCUSABLE = 'a[href], button:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';
    const LOCK = 'overflow-hidden';

    window.Alpine.data('mobileMenu', () => {
        // Kept outside the reactive object: Alpine would wrap the MediaQueryList in a proxy.
        let desktop = null;
        let onChange = null;

        return {
            open: false,

            init() {
                desktop = window.matchMedia('(min-width: 64rem)');
                onChange = () => {
                    if (desktop.matches) this.close(false);
                };
                desktop.addEventListener('change', onChange);
            },

            destroy() {
                if (desktop) desktop.removeEventListener('change', onChange);

                document.documentElement.classList.remove(LOCK);
            },

            openMenu() {
                this.open = true;
                document.documentElement.classList.add(LOCK);
                this.$nextTick(() => this.$refs.close.focus());
            },

            close(restoreFocus = true) {
                if (!this.open) return;

                this.open = false;
                document.documentElement.classList.remove(LOCK);

                if (restoreFocus) this.$refs.opener.focus();
            },

            focusables() {
                return Array.from(this.$refs.drawer.querySelectorAll(FOCUSABLE)).filter((item) => item.offsetParent !== null);
            },

            keepFocusInside(event) {
                const items = this.focusables();

                if (items.length === 0) return;

                const first = items[0];
                const last = items[items.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },

            opener: {
                ['@click']() {
                    this.openMenu();
                },
                [':aria-expanded']() {
                    return this.open ? 'true' : 'false';
                },
            },

            drawer: {
                ['x-show']() {
                    return this.open;
                },
                // On the window: Esc closes the drawer wherever focus happens to be.
                ['@keydown.escape.window']() {
                    this.close();
                },
                ['@keydown.tab'](event) {
                    this.keepFocusInside(event);
                },
                ['@focusin.window'](event) {
                    if (this.open && !this.$refs.drawer.contains(event.target)) this.$refs.close.focus();
                },
            },

            closer: {
                ['@click']() {
                    this.close();
                },
            },
        };
    });
});
