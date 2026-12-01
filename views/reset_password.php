<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$token = (string) ($token ?? '');
$tokenValid = (bool) ($tokenValid ?? false);
?>
<section class="auth-wrapper">
    <div class="card">
        <div class="auth-header">
            <img src="assets/img/brand-icon.png" alt="Rendezvouya" style="width:44px;height:44px;border-radius:10px;">
            <h1>Nouveau mot de passe</h1>
            <p>Choisissez un nouveau mot de passe sécurisé pour votre compte.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= $e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!$tokenValid): ?>
            <div class="alert alert-warning">
                Ce lien de réinitialisation est invalide ou a expiré (validité : 1 heure).
            </div>
            <a href="index.php?action=forgot_password" class="btn btn-primary btn-block">Demander un nouveau lien</a>
        <?php else: ?>
            <form method="POST" action="index.php?action=reset_password&token=<?= urlencode($token) ?>" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="token" value="<?= $e($token) ?>">

                <div class="form-group">
                    <label for="rp_password">Nouveau mot de passe * (min. 8 caractères)</label>
                    <input type="password" id="rp_password" name="password" autocomplete="new-password" required data-validate-minlen="8">
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="rp_confirm">Confirmer le mot de passe *</label>
                    <input type="password" id="rp_confirm" name="password_confirm" autocomplete="new-password" required data-validate-match="rp_password">
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Réinitialiser mon mot de passe</button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            <a href="index.php?action=login">&larr; Retour à la connexion</a>
        </div>
    </div>
</section>
