/*
 * Header disclosure (resources/views/components/nav/mega-menu.blade.php and dropdown.blade.php): a button that
 * shows and hides a panel of links. Not an ARIA menu: the panel is plain content inside <nav aria-label="Ana menü">,
 * the button carries aria-expanded and aria-controls.
 *
 * Alpine's CSP build only understands property and method names in the markup, so every expression lives here.
 * The markup uses x-data="disclosure" on the <li> and x-bind="root" / "trigger" / "panel" on its parts.
 *
 *  - Opens with a click, Enter or Space (a native button click). Also opens when a mouse pointer rests on it, but only
 *    on devices that can hover ((hover: hover)); touch never opens by hover.
 *  - A click on an entry that hover just opened keeps it open (pinned); the pointer leaving closes only a hover-opened one.
 *  - Closes on Esc wherever focus is (WCAG 1.4.13: a hover-opened panel closes without moving the pointer or focus);
 *    when focus is inside the entry it goes back to the button. Also closes on a click outside and when focus leaves.
 *  - Only one is open: opening one tells the others to close.
 */
document.addEventListener('alpine:init', () => {
    let counter = 0;

    window.Alpine.data('disclosure', () => ({
        open: false,
        hoverOpened: false,
        uid: 0,

        init() {
            this.uid = ++counter;
        },

        canHover(event) {
            return event.pointerType === 'mouse' && window.matchMedia('(hover: hover)').matches;
        },

        show() {
            this.open = true;
            window.dispatchEvent(new CustomEvent('disclosure-open', { detail: this.uid }));
        },

        close() {
            this.open = false;
            this.hoverOpened = false;
        },

        root: {
            ['@pointerenter'](event) {
                if (this.open || !this.canHover(event)) return;

                this.show();
                this.hoverOpened = true;
            },
            ['@pointerleave'](event) {
                if (this.hoverOpened && this.canHover(event)) this.close();
            },
            ['@keydown.escape.window']() {
                if (!this.open) return;

                const focusInside = this.$root.contains(document.activeElement);

                this.close();

                if (focusInside) this.$refs.trigger.focus();
            },
            ['@focusout'](event) {
                // Focus went to something outside this entry: close. A null target (a click on plain text) keeps it open.
                if (event.relatedTarget && !this.$root.contains(event.relatedTarget)) this.close();
            },
            ['@click.outside']() {
                this.close();
            },
            ['@disclosure-open.window'](event) {
                if (event.detail !== this.uid) this.close();
            },
        },

        trigger: {
            ['@click'](event) {
                // A mouse click on an entry that hover just opened pins it open; every other click toggles.
                if (event.detail > 0 && this.hoverOpened) {
                    this.hoverOpened = false;
                    return;
                }

                if (this.open) {
                    this.close();
                } else {
                    this.show();
                }
            },
            [':aria-expanded']() {
                return this.open ? 'true' : 'false';
            },
        },

        panel: {
            ['x-show']() {
                return this.open;
            },
        },
    }));
});
