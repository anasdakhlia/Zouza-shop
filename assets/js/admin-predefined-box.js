/**
 * ZOUZA SHOP — Back Office : Calculateur & validation de composition de coffret prédéfini
 * Partagé entre predefined_boxes/create.php et predefined_boxes/edit.php
 */
document.addEventListener('DOMContentLoaded', function () {
    const boxSelect = document.getElementById('box_id');
    const displayTarget = document.getElementById('displayTargetCapacity');
    const displaySelected = document.getElementById('displaySelectedCount');
    const displayRemaining = document.getElementById('displayRemainingCount');
    const mobileDisplaySelected = document.getElementById('mobileDisplaySelected');
    const mobileDisplayTotal = document.getElementById('mobileDisplayTotal');
    const progressBar = document.getElementById('compositionProgressBar');
    const statusAlert = document.getElementById('compositionStatusAlert');
    const displayPrice = document.getElementById('displayTotalPrice');
    const submitBtn = document.getElementById('submitBtn');
    const mobileSubmitBtn = document.getElementById('mobileSubmitBtn');
    const resetBtn = document.getElementById('resetCompositionBtn');
    const qtyInputs = document.querySelectorAll('.piece-qty-input');
    const rows = document.querySelectorAll('.piece-item-row');
    const form = document.getElementById('predefinedBoxForm');

    if (!boxSelect || !form) {
        return;
    }

    function updateCalculations() {
        const selectedOption = boxSelect.options[boxSelect.selectedIndex];
        const targetCapacity = selectedOption && selectedOption.dataset.capacity
            ? parseInt(selectedOption.dataset.capacity, 10)
            : 0;

        let totalSelected = 0;
        let totalMillimes = 0;

        rows.forEach(function (row) {
            const input = row.querySelector('.piece-qty-input');
            const qty = input ? (parseInt(input.value, 10) || 0) : 0;
            const priceMillimes = parseInt(row.dataset.priceMillimes, 10) || 0;
            const minusBtn = row.querySelector('.btn-qty-minus');

            if (minusBtn) {
                minusBtn.disabled = (qty <= 0);
            }

            if (qty > 0) {
                totalSelected += qty;
                totalMillimes += (priceMillimes * qty);
                row.classList.add('is-selected');
            } else {
                row.classList.remove('is-selected');
            }
        });

        if (displayTarget) {
            displayTarget.textContent = targetCapacity > 0 ? targetCapacity + ' pièce(s)' : 'Non défini';
        }
        if (displaySelected) {
            displaySelected.textContent = totalSelected + ' pièce(s)';
        }
        if (mobileDisplaySelected) {
            mobileDisplaySelected.textContent = totalSelected + ' / ' + (targetCapacity > 0 ? targetCapacity : 0) + ' pièce(s)';
        }

        const remaining = targetCapacity - totalSelected;
        if (displayRemaining) {
            if (targetCapacity === 0) {
                displayRemaining.textContent = '-';
                displayRemaining.className = 'fw-bold fs-6 text-muted';
            } else if (remaining === 0) {
                displayRemaining.textContent = 'Parfait ! (0)';
                displayRemaining.className = 'fw-bold fs-6 text-success';
            } else if (remaining > 0) {
                displayRemaining.textContent = 'Manque ' + remaining + ' pièce(s)';
                displayRemaining.className = 'fw-bold fs-6 text-warning';
            } else {
                displayRemaining.textContent = 'Trop de pièces (' + Math.abs(remaining) + ' en trop)';
                displayRemaining.className = 'fw-bold fs-6 text-danger';
            }
        }

        if (progressBar && statusAlert) {
            if (targetCapacity > 0) {
                const percent = Math.min(100, Math.round((totalSelected / targetCapacity) * 100));
                progressBar.style.width = percent + '%';
                progressBar.setAttribute('aria-valuenow', String(totalSelected));
                progressBar.setAttribute('aria-valuemax', String(targetCapacity));

                if (totalSelected === targetCapacity) {
                    progressBar.className = 'progress-bar bg-success';
                    statusAlert.className = 'alert alert-success py-2 px-3 small mb-3';
                    statusAlert.textContent = '✓ Composition parfaite ! La boîte est exactement remplie.';
                    if (submitBtn) submitBtn.disabled = false;
                    if (mobileSubmitBtn) mobileSubmitBtn.disabled = false;
                } else if (totalSelected < targetCapacity) {
                    progressBar.className = 'progress-bar bg-warning';
                    statusAlert.className = 'alert alert-warning py-2 px-3 small mb-3';
                    statusAlert.textContent = 'Il manque encore ' + remaining + ' pièce(s) pour atteindre la capacité requise.';
                    if (submitBtn) submitBtn.disabled = true;
                    if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
                } else {
                    progressBar.className = 'progress-bar bg-danger';
                    statusAlert.className = 'alert alert-danger py-2 px-3 small mb-3';
                    statusAlert.textContent = 'Capacité dépassée de ' + Math.abs(remaining) + ' pièce(s). Veuillez ajuster les quantités.';
                    if (submitBtn) submitBtn.disabled = true;
                    if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
                }
            } else {
                progressBar.style.width = '0%';
                progressBar.setAttribute('aria-valuenow', '0');
                progressBar.className = 'progress-bar bg-secondary';
                statusAlert.className = 'alert alert-warning py-2 px-3 small mb-3';
                statusAlert.textContent = 'Veuillez sélectionner un format de boîte pour commencer.';
                if (submitBtn) submitBtn.disabled = true;
                if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
            }
        }

        const dinars = Math.floor(totalMillimes / 1000);
        const remainder = totalMillimes % 1000;
        const formattedPrice = dinars + '.' + String(remainder).padStart(3, '0') + ' DT';
        if (displayPrice) {
            displayPrice.textContent = formattedPrice;
        }
        if (mobileDisplayTotal) {
            mobileDisplayTotal.textContent = formattedPrice;
        }
    }

    boxSelect.addEventListener('change', updateCalculations);

    qtyInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            const val = parseInt(this.value, 10);
            if (isNaN(val) || val < 0) {
                this.value = '0';
            }
            updateCalculations();
        });
    });

    document.querySelectorAll('.btn-qty-plus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = this.parentElement ? this.parentElement.querySelector('.piece-qty-input') : null;
            if (!input) return;
            input.value = String((parseInt(input.value, 10) || 0) + 1);
            updateCalculations();
        });
    });

    document.querySelectorAll('.btn-qty-minus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = this.parentElement ? this.parentElement.querySelector('.piece-qty-input') : null;
            if (!input) return;
            const val = parseInt(input.value, 10) || 0;
            if (val > 0) {
                input.value = String(val - 1);
                updateCalculations();
            }
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            qtyInputs.forEach(function (input) {
                input.value = '0';
            });
            updateCalculations();
        });
    }

    form.addEventListener('submit', function (e) {
        const selectedOption = boxSelect.options[boxSelect.selectedIndex];
        const targetCapacity = selectedOption && selectedOption.dataset.capacity
            ? parseInt(selectedOption.dataset.capacity, 10)
            : 0;
        let total = 0;
        qtyInputs.forEach(function (input) {
            total += parseInt(input.value, 10) || 0;
        });

        if (targetCapacity <= 0 || total !== targetCapacity) {
            e.preventDefault();
            if (statusAlert) {
                statusAlert.className = 'alert alert-danger py-2 px-3 small mb-3 fw-semibold';
                statusAlert.textContent = 'Impossible d\'enregistrer : la composition doit totaliser exactement '
                    + targetCapacity + ' pièce(s) (actuel : ' + total + ').';
                statusAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return false;
        }
        return true;
    });

    updateCalculations();
});
