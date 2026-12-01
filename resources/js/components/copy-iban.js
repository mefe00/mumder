/*
 * "IBAN'ı kopyala" on a bank account card (resources/views/pages/page/form.blade.php). The card is x-data="copyIban" with the
 * IBAN, without spaces, in data-iban; the button is x-bind="trigger" and the status line x-bind="status".
 * The result is told in the status line (role="status", polite): the button's own words do not change.
 * Clipboard API first; where it is missing (an address that is not https) the old copy command on a hidden field.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('copyIban', () => ({
        message: '',
        timer: null,

        async copy() {
            const iban = this.$root.dataset.iban || '';
            let done = false;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(iban);
                    done = true;
                }
            } catch (error) {
                done = false;
            }

            if (!done) done = this.fallback(iban);

            this.tell(done ? 'IBAN kopyalandı.' : 'Kopyalanamadı; IBAN’ı elle seçip kopyalayın.');
        },

        fallback(text) {
            const before = document.activeElement;
            const field = document.createElement('textarea');

            field.value = text;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.opacity = '0';
            document.body.appendChild(field);
            field.select();

            let ok = false;

            try {
                ok = document.execCommand('copy');
            } catch (error) {
                ok = false;
            }

            document.body.removeChild(field);

            // Selecting the hidden field took the focus: give it back to the button that was pressed.
            if (before instanceof HTMLElement) before.focus();

            return ok;
        },

        tell(text) {
            this.message = text;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.message = '';
            }, 4000);
        },

        trigger: {
            ['@click']() {
                this.copy();
            },
        },

        status: {
            ['x-text']() {
                return this.message;
            },
        },
    }));
});
