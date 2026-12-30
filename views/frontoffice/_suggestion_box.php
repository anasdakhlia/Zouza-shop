<?php
/**
 * Composant partiel : Boîte de suggestion client (saveur ou nouveau produit) -> WhatsApp
 *
 * Variables optionnelles :
 * - array  $whatsappConfig     (injecté automatiquement par Controller::render pour le layout 'front')
 * - string $suggestionReturnTo ('/about' ou '/products')
 * - string $suggestionInputId  (id unique pour l'accessibilité du label)
 * - string $suggestionOld
 * - string $suggestionError
 */
$waCfg            = $whatsappConfig ?? [];
$waSuggestionOn   = class_exists('WhatsApp') && WhatsApp::isEnabled($waCfg);
$waDisplayPhone   = class_exists('WhatsApp') ? WhatsApp::formatDisplayNumber((string)($waCfg['whatsapp'] ?? '')) : '';
$returnTarget     = in_array(($suggestionReturnTo ?? '/about'), ['/about', '/products'], true) ? $suggestionReturnTo : '/about';
$inputId          = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($suggestionInputId ?? 'clientSuggestionInput')) ?: 'clientSuggestionInput';
$oldVal           = trim((string)($suggestionOld ?? ''));
$errMsg           = trim((string)($suggestionError ?? ''));
$hasErr           = ($errMsg !== '');
?>
<section class="card card-zouza p-4 p-md-5 mt-4 bg-white" aria-labelledby="<?= e($inputId) ?>Title">
    <div class="row g-3 align-items-center">
        <div class="col-lg-5">
            <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
                &#128161; <?= e(__('suggest.badge')) ?>
            </span>
            <h2 id="<?= e($inputId) ?>Title" class="h4 fw-bold text-dark mb-2">
                <?= e(__('suggest.title')) ?>
            </h2>
            <p class="text-muted small mb-0" style="line-height: 1.65;">
                <?= e(__('suggest.desc')) ?>
            </p>
        </div>

        <div class="col-lg-7">
            <?php if ($waSuggestionOn): ?>
                <form method="POST"
                      action="<?= e(Lang::url('/about/suggest')) ?>"
                      class="zouza-suggestion-form"
                      novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                    <input type="hidden" name="return_to" value="<?= e($returnTarget) ?>">

                    <label for="<?= e($inputId) ?>" class="form-label fw-semibold text-dark small mb-2">
                        <?= e(__('suggest.label')) ?> <span class="text-danger">*</span>
                    </label>

                    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-start gap-2">
                        <div class="flex-grow-1">
                            <input type="text"
                                   id="<?= e($inputId) ?>"
                                   name="suggestion"
                                   value="<?= e($oldVal) ?>"
                                   maxlength="200"
                                   required
                                   class="form-control form-control-lg rounded-pill px-4 <?= $hasErr ? 'is-invalid' : '' ?>"
                                   style="font-size: 0.95rem;"
                                   placeholder="<?= e(__('suggest.placeholder')) ?>"
                                   aria-describedby="<?= e($inputId) ?>Help <?= e($inputId) ?>Feedback">
                            <div id="<?= e($inputId) ?>Feedback" class="invalid-feedback ps-3">
                                <?= $hasErr ? e($errMsg) : e(__('suggest.invalid')) ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-whatsapp-zouza px-4 py-2 text-nowrap flex-shrink-0" style="min-height: 46px;">
                            <?= WhatsApp::iconSvg(18) ?>
                            <span><?= e(__('suggest.btn')) ?></span>
                        </button>
                    </div>

                    <div id="<?= e($inputId) ?>Help" class="form-text text-muted small mt-2 ps-1">
                        <?= e(__('suggest.help', ['phone' => $waDisplayPhone !== '' ? ' (' . $waDisplayPhone . ')' : ''])) ?>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-light border rounded-4 mb-0 small text-muted">
                    <?= e(__('suggest.unavailable')) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    if (window.__zouzaSuggestionBound) return;
    window.__zouzaSuggestionBound = true;

    document.addEventListener('submit', function (ev) {
        const form = ev.target;
        if (!form || !form.classList.contains('zouza-suggestion-form')) return;

        const input = form.querySelector('input[name="suggestion"]');
        const feedback = form.querySelector('.invalid-feedback');
        if (!input) return;

        const val = input.value.trim();
        if (val.length < 2) {
            ev.preventDefault();
            input.classList.add('is-invalid');
            if (feedback) {
                feedback.textContent = 'Veuillez saisir une suggestion de saveur ou de produit (au moins 2 caractères).';
            }
            input.focus();
            return;
        }

        input.value = val;
        input.classList.remove('is-invalid');
    });

    document.addEventListener('input', function (ev) {
        const input = ev.target;
        if (!input || !input.closest('.zouza-suggestion-form')) return;
        if (input.value.trim().length >= 2) {
            input.classList.remove('is-invalid');
        }
    });
})();
</script>
