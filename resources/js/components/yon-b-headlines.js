/*
 * Home page direction B (resources/views/onizleme/ana-sayfa/b.blade.php): the numbered list of headlines under the hero.
 *
 * It sits inside the element that carries the shared `slider` component (resources/js/components/slider.js) and only
 * steps that slider to the slide whose button was pressed; timing, pause, keyboard and live region stay with `slider`.
 * Alpine's CSP build only understands names in the markup, so the logic lives here (x-bind="headline" on every button,
 * data-index holds the slide number).
 *
 * The slider's data is read with Alpine.$data() from the slider element: calling its methods through the merged scope of
 * this nested component would give them the wrong $root.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('yonBHeadlines', () => {
        // Kept outside the reactive object: it is the (already reactive) data of the slider.
        let slider = null;

        return {
            init() {
                slider = window.Alpine.$data(this.$root.closest('[data-hero]'));
            },

            isActive(button) {
                return slider !== null && slider.index === Number(button.dataset.index);
            },

            headline: {
                ['@click'](event) {
                    const target = Number(event.currentTarget.dataset.index);

                    slider.advance(target - slider.index);
                },
                [':aria-current']() {
                    return this.isActive(this.$el) ? 'true' : 'false';
                },
            },
        };
    });
});
