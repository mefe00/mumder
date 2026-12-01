/*
 * Slider dots with a progress bar (resources/views/components/slider.blade.php): a child of the `slider` component
 * (resources/js/components/slider.js). It adds no slider logic of its own: it reads the parent's reactive state
 * (index, playing, hovered, focused, reducedMotion) and calls its advance().
 *
 *  - The dot of the current slide is marked aria-current="true", is longer than the others and shows a bar that fills in 7 s
 *    (the slider's delay).
 *  - data-running is "true" only while the slider moves by itself. On every change it goes through "reset" (an empty bar, no
 *    transition) and back, so the bar and the slide timer stay in step. Paused or reduced motion: "false", a static full bar.
 *  - A dot is a button: click, Enter and Space go to that slide.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('sliderDots', () => {
        // Kept outside the reactive object: Alpine would wrap them in proxies.
        let slider = null;
        let dots = [];

        return {
            init() {
                const host = this.$root.closest('[data-slider]');

                if (!host) return;

                slider = window.Alpine.$data(host);
                dots = Array.from(this.$root.querySelectorAll('[data-dot]'));

                window.Alpine.effect(() => this.sync());

                // The controls are shown (x-cloak removed) a moment after init: restart the first bar once it is on screen, or it would
                // appear already full.
                requestAnimationFrame(() => requestAnimationFrame(() => this.sync()));
            },

            sync() {
                const index = slider.index;
                const running = slider.playing && !slider.hovered && !slider.focused && !slider.reducedMotion && slider.count > 1;

                dots.forEach((dot, position) => dot.setAttribute('aria-current', position === index ? 'true' : 'false'));

                this.$root.dataset.running = 'reset';
                // Reading the layout makes the browser see the empty bar, so the fill starts again from zero.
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
