const PpdbAdminListCalonModule = {
    init() {
        this.filterCard = document.getElementById('ppdbCalonFilterCard');
        this.formLoginAs = document.getElementById('formLoginAs');
        this.modalLoginAsEl = document.getElementById('modalLoginAs');
        this.modalCalonNamaEl = document.getElementById('modalCalonNama');
        this.btnConfirmLoginAs = document.getElementById('btnConfirmLoginAs');

        this.loginAsBase = (this.filterCard?.dataset.loginAsBase || '').replace(/\/$/, '');
        this.hasActiveCopyFilter = this.filterCard?.dataset.hasActiveCopyFilter === '1';
        this.targetCalonId = 0;

        this.bindLoginAsActions();
        this.bindValueCopy();
    },

    bindLoginAsActions() {
        if (!this.modalLoginAsEl || !this.modalCalonNamaEl || !this.btnConfirmLoginAs || !this.formLoginAs || this.loginAsBase === '') {
            return;
        }

        const loginAsModal = bootstrap.Modal.getOrCreateInstance(this.modalLoginAsEl);

        document.querySelectorAll('.btn-login-as').forEach((btn) => {
            btn.addEventListener('click', () => {
                const calonId = parseInt(btn.dataset.id || '0', 10);
                const calonNama = btn.dataset.nama || '-';
                if (calonId <= 0) {
                    return;
                }

                this.targetCalonId = calonId;
                this.modalCalonNamaEl.textContent = calonNama;
                loginAsModal.show();
            });
        });

        this.btnConfirmLoginAs.addEventListener('click', () => {
            if (this.targetCalonId <= 0) {
                return;
            }

            this.formLoginAs.action = `${this.loginAsBase}/${this.targetCalonId}/login-as`;
            this.formLoginAs.submit();
        });
    },

    bindValueCopy() {
        document.querySelectorAll('.js-copy-value').forEach((trigger) => {
            trigger.addEventListener('click', async (event) => {
                event.preventDefault();

                if (!this.hasActiveCopyFilter) {
                    if (typeof UI !== 'undefined' && typeof UI.toast === 'function') {
                        UI.toast('Aktifkan minimal satu filter sebelum menyalin data.', 'warning');
                    }
                    return;
                }

                const value = trigger.dataset.copyValue || '';
                const label = trigger.dataset.copyLabel || 'Data';
                if (value === '') {
                    return;
                }

                try {
                    await navigator.clipboard.writeText(value);
                } catch (error) {
                    const fallback = document.createElement('textarea');
                    fallback.value = value;
                    document.body.appendChild(fallback);
                    fallback.select();
                    document.execCommand('copy');
                    fallback.remove();
                }

                this.showCopyTooltip(trigger, `${label} sudah di-copy`);
            });
        });
    },

    showCopyTooltip(targetEl, message) {
        const rect = targetEl.getBoundingClientRect();
        const tip = document.createElement('div');
        tip.className = 'copy-flash-tooltip';
        tip.textContent = message;
        document.body.appendChild(tip);

        const tipRect = tip.getBoundingClientRect();
        const top = Math.max(8, rect.top - tipRect.height - 8);
        const left = Math.max(8, rect.left + (rect.width / 2) - (tipRect.width / 2));

        tip.style.top = `${top}px`;
        tip.style.left = `${left}px`;

        requestAnimationFrame(() => {
            tip.classList.add('show');
        });

        setTimeout(() => {
            tip.classList.remove('show');
            setTimeout(() => {
                tip.remove();
            }, 180);
        }, 1200);
    },
};

document.addEventListener('DOMContentLoaded', () => PpdbAdminListCalonModule.init());
