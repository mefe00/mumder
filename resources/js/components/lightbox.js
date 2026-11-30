/*
 * Photo viewer (resources/views/components/content/photo-grid.blade.php): the tiles of an album open a modal <dialog>.
 *
 * Alpine's CSP build only understands property and method names in the markup, so every expression lives here.
 * The photos are the [data-photo] buttons inside the component (src, srcset, alt and caption in data attributes).
 *
 *  - showModal() makes the page behind inert and traps the focus in the dialog; Esc closes it (the browser's own "cancel").
 *    When it closes, the focus goes back to the tile that opened it.
 *  - Left and Right arrow keys step, Home and End jump to the first and the last photo; the arrow buttons and a swipe do the same.
 *  - The photo's address, srcset, alt text and caption are read from the data attributes of the tile buttons and written to the one
 *    image element, which has no src until the viewer opens.
 *  - A click that started on the photo or a button and ended on the empty stage (a drag) does not close the viewer.
 *  - The count ("3 / 55") is visible; the status line (count, alt text) is read out politely by screen readers.
 *  - Nothing is animated, so there is nothing to reduce for prefers-reduced-motion.
 */
document.addEventListener('alpine:init', () => {
    const SWIPE = 50;

    window.Alpine.data('lightbox', () => {
        // Kept outside the reactive object: an element wrapped in a proxy would not be the same element.
        let opener = null;
        let startX = null;
        let pressed = null;

        return {
            index: 0,
            count: 0,
            alt: '',
            text: '',

            init() {
                this.count = this.photos().length;
            },

            photos() {
                return Array.from(this.$root.querySelectorAll('[data-photo]'));
            },

            get counter() {
                return `${this.index + 1} / ${this.count}`;
            },

            get caption() {
                return this.text;
            },

            get announcement() {
                return this.alt === '' ? this.counter : `${this.counter}: ${this.alt}`;
            },

            open(event) {
                opener = event.currentTarget;
                this.count = this.photos().length;
                this.show(Number(opener.dataset.index));

                if (!this.$refs.dialog.open) this.$refs.dialog.showModal();

                this.$refs.close.focus();
            },

            close() {
                this.$refs.dialog.close();
            },

            closed() {
                if (opener) opener.focus();
            },

            track(event) {
                pressed = event.target;
            },

            // A click on the empty stage (not on the photo or a button) closes it; so does a click on the dialog itself. Only when the
            // press began on the same empty spot: a drag from the photo to the stage ends in a click on the stage and must not close it.
            backdrop(event) {
                const empty = event.target === this.$refs.dialog || event.target.hasAttribute('data-dismiss');

                if (empty && pressed === event.target) this.close();

                pressed = null;
            },

            show(index) {
                if (this.count === 0) return;

                this.index = (index + this.count) % this.count;

                const photo = this.photos()[this.index].dataset;
                const image = this.$refs.image;

                image.srcset = photo.srcset || '';
                image.sizes = '100vw';
                image.src = photo.src;
                image.alt = photo.alt || '';

                this.alt = photo.alt || '';
                this.text = photo.caption || '';

                // Warm the next one so that stepping forward does not wait.
                const following = this.photos()[(this.index + 1) % this.count];
                if (following) new Image().src = following.dataset.src;
            },

            next() {
                this.show(this.index + 1);
            },

            previous() {
                this.show(this.index - 1);
            },

            onKey(event) {
                const keys = {
                    ArrowRight: () => this.next(),
                    ArrowLeft: () => this.previous(),
                    Home: () => this.show(0),
                    End: () => this.show(this.count - 1),
                };

                if (!keys[event.key] || event.altKey || event.ctrlKey || event.metaKey) return;

                event.preventDefault();
                keys[event.key]();
            },

            // Touch only: a mouse drag over the photo is not a swipe.
            swipeStart(event) {
                startX = event.pointerType === 'touch' ? event.clientX : null;
            },

            swipeEnd(event) {
                if (startX === null) return;

                const distance = event.clientX - startX;
                startX = null;

                if (Math.abs(distance) < SWIPE) return;

                if (distance < 0) this.next();
                else this.previous();
            },
        };
    });
});
