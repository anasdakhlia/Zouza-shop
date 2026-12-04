/**
 * ZOUZA SHOP - Script Interactif du Configurateur de Coffrets Personnalisables
 *
 * Gère le calcul dynamique en direct :
 * - Incrémentation et décrémentation des saveurs
 * - Respect strict de la capacité de la boîte
 * - Jauge de progression et décompte des pièces restantes
 * - Calcul en direct du montant total sans frais de packaging
 * - Activation conditionnelle du bouton de soumission
 */

document.addEventListener('DOMContentLoaded', function () {
    const appContainer = document.getElementById('boxConfiguratorApp');
    if (!appContainer) {
        return;
    }

    const capacity = parseInt(appContainer.getAttribute('data-capacity'), 10);
    if (!capacity || isNaN(capacity) || capacity <= 0) {
        return;
    }

    const form = document.getElementById('configuratorForm');
    const summaryPieces = document.getElementById('summaryPieces');
    const remainingPieces = document.getElementById('remainingPieces');
    const statusAlertBox = document.getElementById('statusAlertBox');
    const progressBar = document.getElementById('capacityProgressBar');
    const liveTotalPrice = document.getElementById('liveTotalPrice');
    const btnSubmit = document.getElementById('btnSubmitComposition');
    const btnAddToCart = document.getElementById('btnAddToCartDirect');
    const btnMobileSubmit = document.getElementById('btnMobileSubmitComposition');
    const mobileSummaryPieces = document.getElementById('mobileSummaryPieces');
    const mobileLiveTotalPrice = document.getElementById('mobileLiveTotalPrice');
    const selectedFlavorsList = document.getElementById('selectedFlavorsList');
    const emptySelectionMsg = document.getElementById('emptySelectionMsg');

    const flavorCards = document.querySelectorAll('.flavor-card');
    if (document.getElementById('mobileStickyBar')) {
        document.body.classList.add('has-sticky-bar');
    }

    /**
     * Convertit une chaîne de prix décimal
     *  '1.200' en millimes entiers (1200)
     */
    function parsePriceToMillimes(priceStr) {
        const clean = String(priceStr).trim();
        const parts = clean.split('.');
        const dinars = parseInt(parts[0], 10) || 0;
        let millimes = 0;
        if (parts[1]) {
            const decPadded = (parts[1] + '000').substring(0, 3);
            millimes = parseInt(decPadded, 10) || 0;
        }
        return (dinars * 1000) + millimes;
    }

    /**
     * Formate un montant en millimes entiers en chaîne DT (ex: 8100 -> '8.100 DT')
     */
    function formatMillimesToPrice(millimes) {
        const dinars = Math.floor(millimes / 1000);
        const remainder = millimes % 1000;
        const remainderPadded = String(remainder).padStart(3, '0');
        return dinars + '.' + remainderPadded + ' DT';
    }

    /**
     * Met à jour l'ensemble de l'interface utilisateur en direct
     */
    function updateUI() {
        let totalPieces = 0;
        let totalMillimes = 0;
        const selectedItems = [];

        flavorCards.forEach(function (card) {
            const input = card.querySelector('.flavor-qty-input');
            const minusBtn = card.querySelector('.btn-qty-minus');
            const plusBtn = card.querySelector('.btn-qty-plus');
            const unitPriceRaw = card.getAttribute('data-unit-price') || '0';
            const flavorName = card.querySelector('h3').textContent.trim();

            const qty = parseInt(input.value, 10) || 0;
            totalPieces += qty;

            const unitMillimes = parsePriceToMillimes(unitPriceRaw);
            const lineMillimes = unitMillimes * qty;
            totalMillimes += lineMillimes;

            // Gestion de l'état des boutons de chaque carte
            if (minusBtn) {
                minusBtn.disabled = (qty <= 0);
            }

            if (qty > 0) {
                card.classList.add('active-selected');
                selectedItems.push({
                    name: flavorName,
                    qty: qty,
                    subtotal: formatMillimesToPrice(lineMillimes)
                });
            } else {
                card.classList.remove('active-selected');
            }
        });

        // Désactivation des boutons '+' si la capacité totale est atteinte
        const isFull = (totalPieces >= capacity);
        flavorCards.forEach(function (card) {
            const plusBtn = card.querySelector('.btn-qty-plus');
            if (plusBtn) {
                plusBtn.disabled = isFull;
            }
        });

        // 1. Mise à jour des compteurs et de la barre de progression
        if (summaryPieces) {
            summaryPieces.textContent = totalPieces;
        }
        if (mobileSummaryPieces) {
            mobileSummaryPieces.textContent = totalPieces + ' / ' + capacity;
        }

        const percentage = Math.min(100, Math.round((totalPieces / capacity) * 100));
        if (progressBar) {
            progressBar.style.width = percentage + '%';
            progressBar.setAttribute('aria-valuenow', totalPieces);

            if (totalPieces === capacity) {
                progressBar.className = 'progress-bar bg-success';
            } else if (totalPieces > capacity) {
                progressBar.className = 'progress-bar bg-danger';
            } else {
                progressBar.className = 'progress-bar progress-bar-zouza';
            }
        }

        // 2. Mise à jour de l'alerte d'état et du bouton de validation
        const remaining = capacity - totalPieces;
        if (statusAlertBox) {
            if (totalPieces < capacity) {
                statusAlertBox.className = 'alert alert-warning py-2 px-3 small rounded-3 mb-3';
                statusAlertBox.textContent = '';
                statusAlertBox.appendChild(document.createTextNode('Il vous reste '));
                const strongRem = document.createElement('strong');
                strongRem.id = 'remainingPieces';
                strongRem.textContent = String(remaining);
                statusAlertBox.appendChild(strongRem);
                statusAlertBox.appendChild(document.createTextNode(' pièce(s) à choisir pour compléter ce coffret.'));
                if (btnSubmit) btnSubmit.disabled = true;
                if (btnAddToCart) btnAddToCart.disabled = true;
                if (btnMobileSubmit) btnMobileSubmit.disabled = true;
            } else if (totalPieces === capacity) {
                statusAlertBox.className = 'alert alert-success py-2 px-3 small rounded-3 mb-3';
                statusAlertBox.textContent = '';
                const strongOk = document.createElement('strong');
                strongOk.textContent = '✓ Coffret complet (' + capacity + ' pièces) ! ';
                statusAlertBox.appendChild(strongOk);
                statusAlertBox.appendChild(document.createTextNode('Vous pouvez valider votre coffret.'));
                const hintDiv = document.createElement('div');
                hintDiv.className = 'mt-1 small';
                hintDiv.style.fontSize = '0.76rem';
                hintDiv.style.opacity = '0.9';
                hintDiv.textContent = 'Pour augmenter une saveur (+), diminuez d\'abord une autre saveur (−).';
                statusAlertBox.appendChild(hintDiv);
                if (btnSubmit) btnSubmit.disabled = false;
                if (btnAddToCart) btnAddToCart.disabled = false;
                if (btnMobileSubmit) btnMobileSubmit.disabled = false;
            } else {
                statusAlertBox.className = 'alert alert-danger py-2 px-3 small rounded-3 mb-3';
                statusAlertBox.textContent = 'Attention : vous avez sélectionné ' + (totalPieces - capacity) + ' pièce(s) en trop.';
                if (btnSubmit) btnSubmit.disabled = true;
                if (btnAddToCart) btnAddToCart.disabled = true;
                if (btnMobileSubmit) btnMobileSubmit.disabled = true;
            }
        }

        // 3. Mise à jour du prix total en direct
        const formattedTotal = formatMillimesToPrice(totalMillimes);
        if (liveTotalPrice) {
            liveTotalPrice.textContent = formattedTotal;
        }
        if (mobileLiveTotalPrice) {
            mobileLiveTotalPrice.textContent = formattedTotal;
        }

        // 4. Liste détaillée des pièces choisies (construction DOM sûre)
        if (selectedFlavorsList) {
            selectedFlavorsList.textContent = '';
            if (selectedItems.length === 0) {
                const emptyP = document.createElement('p');
                emptyP.className = 'text-muted small text-center mb-0 py-2';
                emptyP.id = 'emptySelectionMsg';
                emptyP.textContent = 'Aucune pièce sélectionnée pour le moment.';
                selectedFlavorsList.appendChild(emptyP);
            } else {
                const ul = document.createElement('ul');
                ul.className = 'list-unstyled mb-0 small';
                selectedItems.forEach(function (item) {
                    const li = document.createElement('li');
                    li.className = 'd-flex justify-content-between align-items-center py-1 border-bottom border-light gap-2';

                    const labelSpan = document.createElement('span');
                    const qtyStrong = document.createElement('strong');
                    qtyStrong.textContent = item.qty + ' × ';
                    labelSpan.appendChild(qtyStrong);
                    labelSpan.appendChild(document.createTextNode(item.name));

                    const priceSpan = document.createElement('span');
                    priceSpan.className = 'text-zouza fw-semibold text-nowrap';
                    priceSpan.textContent = item.subtotal;

                    li.appendChild(labelSpan);
                    li.appendChild(priceSpan);
                    ul.appendChild(li);
                });
                selectedFlavorsList.appendChild(ul);
            }
        }
    }

    // Gestion des clics sur '+' et '-'
    flavorCards.forEach(function (card) {
        const input = card.querySelector('.flavor-qty-input');
        const minusBtn = card.querySelector('.btn-qty-minus');
        const plusBtn = card.querySelector('.btn-qty-plus');

        if (plusBtn && input) {
            plusBtn.addEventListener('click', function () {
                let totalPieces = 0;
                document.querySelectorAll('.flavor-qty-input').forEach(function (inp) {
                    totalPieces += parseInt(inp.value, 10) || 0;
                });

                if (totalPieces < capacity) {
                    input.value = (parseInt(input.value, 10) || 0) + 1;
                    updateUI();
                }
            });
        }

        if (minusBtn && input) {
            minusBtn.addEventListener('click', function () {
                const currentVal = parseInt(input.value, 10) || 0;
                if (currentVal > 0) {
                    input.value = currentVal - 1;
                    updateUI();
                }
            });
        }
    });

    // Initialisation immédiate au chargement (prend en compte un éventuel pré-remplissage)
    updateUI();
});

