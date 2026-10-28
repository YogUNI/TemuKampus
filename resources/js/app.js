import Alpine from 'alpinejs';

/*
 * Modal & bottom sheet: focus moves into the panel, Tab is trapped, Esc closes,
 * and focus returns to the element that opened it (docs/04-DESIGN.md §7, §11).
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('modal', () => ({
        open: false,
        trigger: null,

        show() {
            this.trigger = document.activeElement;
            this.open = true;
            this.$nextTick(() => this.$refs.panel?.focus());
        },

        close() {
            this.open = false;
            this.trigger?.focus?.();
        },

        trapTab(event) {
            const panel = this.$refs.panel;

            if (!panel) {
                return;
            }

            const focusable = panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }));

    /*
     * Toast: dismissible and self-hiding, 5 s by default (docs/04-DESIGN.md §7).
     */
    Alpine.data('toast', (duration = 5000) => ({
        open: true,

        init() {
            if (duration > 0) {
                setTimeout(() => (this.open = false), duration);
            }
        },

        dismiss() {
            this.open = false;
        },
    }));
});

window.Alpine = Alpine;

Alpine.start();
