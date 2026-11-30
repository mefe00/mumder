/*
 * Section navigation (resources/views/components/section-nav.blade.php): on a phone the pages of the section are one row that
 * scrolls sideways. On load the row is moved so that the current page stands in view; only the row moves, never the page.
 * The markup uses x-data="sectionNav" on the <nav> and x-ref="list" on the <ul>.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('sectionNav', () => ({
        init() {
            const list = this.$refs.list;
            const current = list ? list.querySelector('[aria-current="page"]') : null;

            if (!current || list.scrollWidth <= list.clientWidth) return;

            list.scrollLeft = current.offsetLeft - (list.clientWidth - current.offsetWidth) / 2;
        },
    }));
});
