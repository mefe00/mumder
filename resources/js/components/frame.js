/*
 * Preview frame (/_onizleme/cerceve/{genislik}): shows a page in an iframe of a fixed width, so media
 * queries answer for that width, and scales the iframe down when the window is narrower.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('frame', () => ({
        scale: 1,

        init() {
            this.width = Number(this.$root.dataset.width);
            // The x-ref elements below are registered after init() runs.
            this.$nextTick(() => this.fit());
            this.onResize = () => this.fit();
            window.addEventListener('resize', this.onResize);
        },

        destroy() {
            window.removeEventListener('resize', this.onResize);
        },

        get scaleLabel() {
            return `Ölçek %${Math.round(this.scale * 100)}`;
        },

        fit() {
            const stage = this.$refs.stage;
            const holder = this.$refs.holder;
            const frame = this.$refs.frame;

            this.scale = Math.min(1, stage.clientWidth / this.width);

            holder.style.width = `${this.width * this.scale}px`;
            holder.style.height = `${stage.clientHeight}px`;

            frame.style.transformOrigin = 'top left';
            frame.style.transform = `scale(${this.scale})`;
            frame.style.height = `${stage.clientHeight / this.scale}px`;
        },
    }));
});
