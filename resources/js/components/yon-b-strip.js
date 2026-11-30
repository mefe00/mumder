/*
 * Home page direction B: the horizontal photo strip (resources/views/onizleme/ana-sayfa/b.blade.php). The strip itself
 * scrolls natively (scroll-snap, focusable, arrow keys); these two buttons only move it by about one screen for
 * pointer and touch users. Smooth scrolling is dropped when the visitor prefers reduced motion.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('yonBStrip', () => ({
        scrollBy(direction) {
            const strip = this.$refs.strip;
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            strip.scrollBy({ left: direction * strip.clientWidth * 0.8, behavior: reduced ? 'auto' : 'smooth' });
        },

        previous() {
            this.scrollBy(-1);
        },

        next() {
            this.scrollBy(1);
        },
    }));
});
