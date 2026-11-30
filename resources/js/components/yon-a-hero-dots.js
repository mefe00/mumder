/*
 * Direction A hero: the dot indicator with a progress bar, a child of the existing `slider` component
 * (resources/js/components/slider.js). It adds no slider logic of its own: it reads the parent's reactive state
 * (index, playing, hovered, focused, reducedMotion) and calls its advance().
 *
 *  - The dot of the current slide is marked aria-current="true" and shows a bar that fills in 7 s (the slider's delay).
 *  - data-running is "true" only while the slider moves by itself; it flips to "false" and back on every change, which
 *    restarts the CSS animation so the bar and the slide timer stay in step. Paused or reduced motion: a static full bar.
 *  - A dot is a button: click, Enter and Space go to that slide.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('yonAHeroDots', () => {
        // Kept outside the reactive object: Alpine would wrap them in proxies.
        let slider = null;
        let dots = [];

        return {
            init() {
                const host = this.$root.closest('[data-hero-slider]');

                if (!host) return;

                slider = window.Alpine.$data(host);
                dots = Array.from(this.$root.querySelectorAll('[data-dot]'));

                window.Alpine.effect(() => this.sync());
            },

            sync() {
                const index = slider.index;
                const running = slider.playing && !slider.hovered && !slider.focused && !slider.reducedMotion && slider.count > 1;

                dots.forEach((dot, position) => dot.setAttribute('aria-current', position === index ? 'true' : 'false'));

                this.$root.dataset.running = 'false';
                // Reading the layout makes the browser see the "false" state, so the animation starts again from zero.
                void this.$root.offsetWidth;
                this.$root.dataset.running = running ? 'true' : 'false';
            },

            go(event) {
                const target = Number(event.currentTarget.dataset.index);

                slider.advance(target - slider.index);
            },
        };
    });
});
