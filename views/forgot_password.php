<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$old = $old ?? [];
$resetMessage = $resetMessage ?? '';
?>
<section class="auth-wrapper">
    <div class="card">
        <div class="auth-header">
            <img src="assets/img/brand-icon.png" alt="Rendezvouya" style="width:44px;height:44px;border-radius:10px;">
            <h1>Mot de passe oublié</h1>
            <p>Saisissez votre adresse email pour recevoir un lien de réinitialisation.</p>
        </div>

        <?php if ($resetMessage !== ''): ?>
            <div class="alert alert-success" role="status">
                <strong><i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i> Email envoyé !</strong><br>
                <?= $e($resetMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= $e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=forgot_password" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="forgot_email">Adresse Email de votre compte *</label>
                <input
                    type="email"
                    id="forgot_email"
                    name="email"
                    value="<?= $e($old['email'] ?? '') ?>"
                    placeholder="exemple@rendezvouya.tn"
                    autocomplete="email"
                    required
                    data-validate-type="email"
                >
                <small class="field-error" aria-live="polite"></small>
            </div>

            <?php if (!empty($turnstileSiteKey)): ?>
                <div class="cf-turnstile" data-sitekey="<?= $e($turnstileSiteKey) ?>" data-action="forgot_password"></div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block">Envoyer l'email de confirmation</button>
        </form>

        <div class="auth-footer">
            <a href="index.php?action=login">&larr; Retour à la connexion</a>
        </div>
    </div>
</section>
