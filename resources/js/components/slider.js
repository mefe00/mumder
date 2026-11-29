/*
 * News slider (resources/views/components/slider.blade.php), WAI-ARIA APG carousel pattern.
 *
 * Alpine's CSP build only understands property and method names in the markup, so every expression lives here.
 * The markup shows the first slide without JavaScript; this script hides the others and moves on.
 *
 *  - Moves by itself every 7 seconds.
 *  - Stops while the pointer is over it or keyboard focus is inside it, and while the visitor has pressed "Durdur".
 *  - Never sets a timer when the visitor prefers reduced motion (schedule() returns first); the pause button is
 *    hidden then because nothing moves by itself.
 *  - Left and right arrow keys step through the slides while focus is inside. When focus was on the slide that goes
 *    away (its link), it moves to the link of the new slide, so it never falls back to <body>.
 *  - aria-live is "off" while it plays on its own and "polite" when it is stopped or focus is inside, so that a
 *    screen reader announces a slide the visitor moved to but not every automatic change.
 */
document.addEventListener('alpine:init', () => {
    const DELAY = 7000;

    window.Alpine.data('slider', () => {
        // Kept outside the reactive object: Alpine would wrap the MediaQueryList in a proxy.
        let query = null;
        let onMotionChange = null;

        return {
            index: 0,
            count: 0,
            playing: false,
            hovered: false,
            focused: false,
            reducedMotion: false,

            init() {
                this.count = this.slides().length;

                query = window.matchMedia('(prefers-reduced-motion: reduce)');
                this.reducedMotion = query.matches;
                this.playing = !query.matches;
                onMotionChange = () => {
                    this.reducedMotion = query.matches;
                    this.playing = !query.matches;
                    this.schedule();
                };
                query.addEventListener('change', onMotionChange);

                this.render();
                this.schedule();
            },

            destroy() {
                clearTimeout(this.timer);

                if (query && onMotionChange) query.removeEventListener('change', onMotionChange);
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
                return this.playing ? 'Durdur' : 'Oynat';
            },

            get live() {
                return this.playing && !this.focused ? 'off' : 'polite';
            },

            // "true" or "false" as text: Alpine removes an attribute whose value is the boolean false.
            get coverless() {
                const slide = this.slides()[this.index];

                return String(!!slide && slide.querySelector('[data-slide-media]') === null);
            },

            render() {
                const slides = this.slides();

                slides.forEach((slide, position) => {
                    slide.hidden = position !== this.index;
                });

                // Fetch the next slide's image ahead of time: a hidden image would never load lazily.
                const upcoming = slides[(this.index + 1) % this.count];
                const image = upcoming ? upcoming.querySelector('img') : null;
                if (image) image.loading = 'eager';
            },

            schedule() {
                clearTimeout(this.timer);

                if (this.reducedMotion || !this.playing || this.hovered || this.focused || this.count < 2) return;

                this.timer = setTimeout(() => this.advance(1), DELAY);
            },

            advance(step) {
                const leaving = this.slides()[this.index];
                // The slide that is about to be hidden: if focus is inside it, it would be lost (document.body).
                const focusWasInside = !!leaving && leaving.contains(document.activeElement);

                this.index = (this.index + step + this.count) % this.count;
                this.render();

                if (focusWasInside) {
                    const link = this.slides()[this.index].querySelector('a[href]');
                    if (link) link.focus();
                }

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

                    this.hovered = true;
                    this.schedule();
                },
                ['@pointerleave'](event) {
                    if (event.pointerType !== 'mouse') return;

                    this.hovered = false;
                    this.schedule();
                },
                ['@focusin']() {
                    this.focused = true;
                    this.schedule();
                },
                ['@focusout'](event) {
                    // Focus moving to another element inside the slider is not leaving it.
                    if (event.relatedTarget && this.$root.contains(event.relatedTarget)) return;

                    this.focused = false;
                    this.schedule();
                },
                ['@keydown.arrow-left']() {
                    this.prev();
                },
                ['@keydown.arrow-right']() {
                    this.next();
                },
            },
        };
    });
});
