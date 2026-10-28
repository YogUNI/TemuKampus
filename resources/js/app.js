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
            document.documentElement.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.panel?.focus());
        },

        close() {
            this.open = false;
            document.documentElement.style.overflow = '';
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

    /*
     * Tabs: role="tablist" with roving focus and arrow-key navigation
     * (docs/04-DESIGN.md §7). Panels are rendered by x-tabs.panel.
     */
    Alpine.data('tabs', (initial) => ({
        active: initial,

        select(id) {
            this.active = id;
        },

        onKeydown(event) {
            const tabs = [...this.$el.querySelectorAll('[role="tab"]')];
            const current = tabs.indexOf(document.activeElement);

            if (current < 0) {
                return;
            }

            const moves = {
                ArrowRight: (current + 1) % tabs.length,
                ArrowLeft: (current - 1 + tabs.length) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            };

            if (!(event.key in moves)) {
                return;
            }

            event.preventDefault();
            tabs[moves[event.key]].focus();
            this.active = tabs[moves[event.key]].dataset.tab;
        },
    }));
});

window.Alpine = Alpine;

Alpine.start();
