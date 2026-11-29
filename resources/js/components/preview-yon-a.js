/*
 * Direction A preview behaviour. Deleted together with the previews in task 12.
 *
 * Alpine's CSP build only understands property and method names in the markup, so every expression lives
 * here: components return objects, and elements attach to them with x-data="name" and x-bind="part".
 */
document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    const FOCUSABLE = 'a[href], button:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

    /**
     * One header entry with a submenu: a dropdown list or the mega menu. Opens on click, on keyboard
     * activation and on mouse hover; Esc closes it and returns focus to the button.
     */
    Alpine.data('navItem', () => ({
        open: false,
        hoverOpened: false,

        close() {
            this.open = false;
            this.hoverOpened = false;
        },

        root: {
            ['@pointerenter'](event) {
                if (event.pointerType !== 'mouse') return;

                this.open = true;
                this.hoverOpened = true;
            },
            ['@pointerleave'](event) {
                if (event.pointerType !== 'mouse') return;

                this.close();
            },
            ['@keydown.escape']() {
                if (!this.open) return;

                this.close();
                this.$refs.trigger.focus();
            },
            ['@focusout'](event) {
                // Focus moved to another element outside this entry: close. A null target (click on plain text) keeps it open.
                if (event.relatedTarget && !this.$root.contains(event.relatedTarget)) {
                    this.close();
                }
            },
            ['@click.outside']() {
                this.close();
            },
        },

        trigger: {
            ['@click'](event) {
                // A mouse click on an entry that hover just opened keeps it open; keyboard and touch toggle.
                if (event.detail > 0 && this.hoverOpened) {
                    this.hoverOpened = false;
                    return;
                }

                this.open = !this.open;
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

    /**
     * Mobile menu: a full-screen dialog opened by the "Menü" button. Focus moves into it, Tab is kept
     * inside, Esc closes it and focus returns to the button. Closes by itself when the window grows to desktop.
     */
    Alpine.data('mobileMenu', () => ({
        open: false,

        init() {
            this.desktop = window.matchMedia('(min-width: 64rem)');
            this.desktop.addEventListener('change', () => {
                if (this.desktop.matches) this.close(false);
            });
        },

        openMenu() {
            this.open = true;
            document.documentElement.dataset.menuOpen = '';
            this.$nextTick(() => this.$refs.close.focus());
        },

        close(restoreFocus = true) {
            if (!this.open) return;

            this.open = false;
            delete document.documentElement.dataset.menuOpen;

            if (restoreFocus) this.$refs.opener.focus();
        },

        keepFocusInside(event) {
            const items = Array.from(this.$refs.drawer.querySelectorAll(FOCUSABLE)).filter((item) => item.offsetParent !== null);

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
            ['@keydown.escape']() {
                this.close();
            },
            ['@keydown.tab'](event) {
                this.keepFocusInside(event);
            },
        },

        closer: {
            ['@click']() {
                this.close();
            },
        },
    }));

    /**
     * The homepage news slider. Moves on by itself every 7 seconds unless the user stopped it, the pointer
     * or keyboard focus is inside it, or the visitor prefers reduced motion (then it never moves by itself).
     */
    Alpine.data('newsSlider', () => ({
        index: 0,
        count: 0,
        playing: true,
        held: false,
        reducedMotion: false,

        init() {
            this.count = this.slides().length;

            const query = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.reducedMotion = query.matches;
            this.playing = !query.matches;
            query.addEventListener('change', () => {
                this.reducedMotion = query.matches;
                this.playing = !query.matches;
                this.schedule();
            });

            this.render();
            this.schedule();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        slides() {
            return Array.from(this.$root.querySelectorAll('[data-slide]'));
        },

        get counter() {
            return `${this.index + 1} / ${this.count}`;
        },

        get canAutoplay() {
            return !this.reducedMotion;
        },

        get stopped() {
            return !this.playing;
        },

        get toggleLabel() {
            return this.playing ? 'Otomatik geçişi durdur' : 'Otomatik geçişi başlat';
        },

        get liveMode() {
            return this.playing ? 'off' : 'polite';
        },

        render() {
            this.slides().forEach((slide, position) => {
                slide.hidden = position !== this.index;
            });

            // Fetch the next slide's image ahead of time so the change never shows an empty frame.
            const upcoming = this.slides()[(this.index + 1) % this.count];
            const image = upcoming ? upcoming.querySelector('img') : null;
            if (image) image.loading = 'eager';
        },

        schedule() {
            clearTimeout(this.timer);

            if (!this.playing || this.held || this.count < 2) return;

            this.timer = setTimeout(() => this.advance(1), 7000);
        },

        advance(step) {
            this.index = (this.index + step + this.count) % this.count;
            this.render();
            this.schedule();
        },

        prev() {
            this.advance(-1);
        },

        next() {
            this.advance(1);
        },

        toggle() {
            this.playing = !this.playing;
            this.schedule();
        },

        region: {
            ['@pointerenter'](event) {
                if (event.pointerType !== 'mouse') return;

                this.held = true;
                this.schedule();
            },
            ['@pointerleave'](event) {
                if (event.pointerType !== 'mouse') return;

                this.held = false;
                this.schedule();
            },
            ['@focusin']() {
                this.held = true;
                this.schedule();
            },
            ['@focusout']() {
                this.held = false;
                this.schedule();
            },
            ['@keydown.arrow-left']() {
                this.prev();
            },
            ['@keydown.arrow-right']() {
                this.next();
            },
        },
    }));
});
