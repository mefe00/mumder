/*
 * Direction C, hero progress dots (resources/views/onizleme/ana-sayfa/c.blade.php). One tiny component per dot, placed
 * inside the element that holds x-data="slider": it reads the slider's current index and, on a click, steps the
 * slider to its own position with the slider's own advance(), so the timer, focus handling and live region stay in one place.
 *
 * The markup gives every dot x-data="yonCDot", x-bind="dot" and data-position="0".
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('yonCDot', () => ({
        slider() {
            return window.Alpine.$data(this.$root.parentElement);
        },

        position() {
            return Number(this.$root.dataset.position);
        },

        go() {
            const slider = this.slider();

            slider.advance(this.position() - slider.index);
        },

        dot: {
            ['@click']() {
                this.go();
            },
            [':aria-current']() {
                return this.slider().index === this.position() ? 'true' : 'false';
            },
            [':data-active']() {
                return this.slider().index === this.position() ? 'true' : 'false';
            },
        },
    }));
});
