<?php
$actionBase = $profileActionBase ?? '/admin/profile';
$isDevEmail = !empty($isDevEmail);
$needsRehash = !empty($needsRehash);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Compte &amp; Sécurité Administrateur</h1>
        <p class="text-muted small mb-0">
            Gérez votre adresse email de connexion et renforcez la protection du mot de passe d'administration.
        </p>
    </div>
    <a href="<?= BASE_URL ?>/admin" class="btn btn-outline-secondary btn-sm">
        &larr; Tableau de bord
    </a>
</div>

<?php if ($isDevEmail || $needsRehash): ?>
    <div class="alert alert-warning border shadow-sm rounded-3 p-3 mb-4 d-flex align-items-start gap-3" role="alert">
        <span class="fs-4" aria-hidden="true">&#128274;</span>
        <div class="small">
            <strong class="d-block text-dark mb-1">Action recommandée avant mise en production :</strong>
            <?php if ($isDevEmail): ?>
                <div>&bull; Ce compte utilise encore une adresse de développement (<code><?= e($user['email']) ?></code>). Remplacez-la par l'adresse email réelle du propriétaire.</div>
            <?php endif; ?>
            <?php if ($needsRehash): ?>
                <div>&bull; Mettez à jour votre mot de passe pour bénéficier des derniers paramètres de hachage.</div>
            <?php endif; ?>
            <div class="mt-1 text-muted">Pour une sécurité optimale, utilisez également un mot de passe unique et complexe d'au moins 12 caractères (différent du mot de passe d'installation).</div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card admin-card p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fs-4 fw-bold bg-primary"
                     style="width: 54px; height: 54px;">
                    <?= mb_strtoupper(mb_substr((string)$user['prenom'], 0, 1)) . mb_strtoupper(mb_substr((string)$user['nom'], 0, 1)) ?>
                </div>
                <div>
                    <h2 class="h5 fw-bold text-dark mb-0"><?= e($user['prenom'] . ' ' . $user['nom']) ?></h2>
                    <div class="small text-muted">
                        Rôle : <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= e($user['role']) ?></span>
                        &bull; Créé le <?= date('d/m/Y', strtotime((string)$user['created_at'])) ?>
                    </div>
                </div>
            </div>

            <h3 class="h6 fw-bold text-dark mb-3">Informations du compte</h3>

            <form method="POST" action="<?= BASE_URL . $actionBase ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="prenom" class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                        <input type="text"
                               id="prenom"
                               name="prenom"
                               class="form-control"
                               value="<?= e($user['prenom']) ?>"
                               required
                               maxlength="100">
                    </div>

                    <div class="col-sm-6">
                        <label for="nom" class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nom"
                               name="nom"
                               class="form-control"
                               value="<?= e($user['nom']) ?>"
                               required
                               maxlength="100">
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label small fw-semibold">Adresse email de connexion <span class="text-danger">*</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               class="form-control"
                               value="<?= e($user['email']) ?>"
                               required
                               maxlength="191">
                    </div>

                    <div class="col-12">
                        <label for="telephone" class="form-label small fw-semibold">Téléphone</label>
                        <input type="tel"
                               id="telephone"
                               name="telephone"
                               class="form-control"
                               value="<?= e($user['telephone'] ?? '') ?>"
                               placeholder="+216 20 000 000"
                               maxlength="30">
                    </div>

                    <div class="col-12">
                        <label for="current_password_email" class="form-label small fw-semibold">
                            Mot de passe actuel <span class="text-muted fw-normal">(requis uniquement si vous modifiez l'email)</span>
                        </label>
                        <input type="password"
                               id="current_password_email"
                               name="current_password_email"
                               class="form-control"
                               autocomplete="current-password"
                               placeholder="Laissez vide si l'email ne change pas">
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        Enregistrer les coordonnées
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card admin-card p-4 h-100">
            <h2 class="h5 fw-bold text-dark mb-3 pb-2 border-bottom">&#128274; Modifier le mot de passe administrateur</h2>

            <div class="p-3 bg-light border rounded-3 small text-muted mb-3">
                <strong class="text-dark d-block mb-1">Politique de sécurité active :</strong>
                <ul class="mb-0 ps-3">
                    <li>Minimum <strong>12 caractères</strong> (72 octets maximum).</li>
                    <li>Au moins <strong>1 majuscule</strong>, <strong>1 minuscule</strong>, <strong>1 chiffre</strong> et <strong>1 caractère spécial</strong>.</li>
                    <li>La modification régénère l'identifiant de session et révoque toute autre session ouverte.</li>
                </ul>
            </div>

            <form method="POST" action="<?= BASE_URL . $actionBase ?>/password">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold">Mot de passe actuel <span class="text-danger">*</span></label>
                    <input type="password"
                           id="current_password"
                           name="current_password"
                           class="form-control"
                           autocomplete="current-password"
                           required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label small fw-semibold">Nouveau mot de passe <span class="text-danger">*</span></label>
                    <input type="password"
                           id="new_password"
                           name="new_password"
                           class="form-control"
                           placeholder="12 caractères minimum"
                           autocomplete="new-password"
                           required
                           minlength="12"
                           maxlength="72">
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label small fw-semibold">Confirmer le nouveau mot de passe <span class="text-danger">*</span></label>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="Répétez le nouveau mot de passe"
                           autocomplete="new-password"
                           required
                           minlength="12"
                           maxlength="72">
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-dark px-4 fw-semibold">
                        Mettre à jour le mot de passe
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
