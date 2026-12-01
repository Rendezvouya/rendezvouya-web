<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$old = $old ?? [];
$govs = $governorates ?? ['Tunis', 'Ariana', 'Sousse', 'Sfax'];
$specs = $specialties ?? ['Médecine Générale', 'Cardiologie', 'Dermatologie', 'Pédiatrie', 'Ophtalmologie', 'ORL'];
$titles = $doctorTitles ?? ['Dr.', 'Pr.'];
$selectedRole = (string) ($old['role'] ?? 'user');
$selectedTitle = (string) ($old['doctor_title'] ?? 'Dr.');
$selectedSpec = (string) ($old['specialty'] ?? '');
?>
<section class="auth-wrapper auth-wrapper--wide">
    <div class="card">
        <div class="auth-header">
            <h1>Créer un compte</h1>
            <p>Inscription sécurisée à la plateforme Rendezvouya (Patient, Médecin ou Clinique).</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $err): ?>
                    <div><?= $e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=register" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="reg_role">Type de compte (Rôle) *</label>
                <select id="reg_role" name="role" required>
                    <option value="user" <?= $selectedRole === 'user' ? 'selected' : '' ?>>Patient</option>
                    <option value="doctor" <?= $selectedRole === 'doctor' ? 'selected' : '' ?>>Médecin (Dr. / Pr.)</option>
                    <option value="clinic" <?= $selectedRole === 'clinic' ? 'selected' : '' ?>>Clinique</option>
                </select>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div id="register-doctor-fields" class="<?= $selectedRole === 'doctor' ? '' : 'is-hidden' ?>">
                <div class="form-row-2">
                    <div class="form-group">
                        <label for="reg_doctor_title">Titre professionnel *</label>
                        <select id="reg_doctor_title" name="doctor_title" <?= $selectedRole === 'doctor' ? 'required' : 'disabled' ?>>
                            <?php foreach ($titles as $t): ?>
                                <option value="<?= $e($t) ?>" <?= $selectedTitle === $t ? 'selected' : '' ?>>
                                    <?= $t === 'Pr.' ? 'Pr. (Professeur)' : 'Dr. (Docteur)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="reg_specialty">Spécialité *</label>
                        <select id="reg_specialty" name="specialty" <?= $selectedRole === 'doctor' ? 'required' : 'disabled' ?>>
                            <option value="">— Choisir une spécialité —</option>
                            <?php foreach ($specs as $sp): ?>
                                <option value="<?= $e($sp) ?>" <?= $selectedSpec === $sp ? 'selected' : '' ?>><?= $e($sp) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                </div>

                <div class="tariff-info-box">
                    <strong><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Tarifs réglementés par l'État (CNOM Tunisie)</strong><br>
                    Le tarif de consultation est fixé automatiquement selon votre spécialité :
                    <strong>50 TND</strong> (Généraliste — C) &bull;
                    <strong>80 TND</strong> (Spécialiste — CS) &bull;
                    <strong>100 TND</strong> (Psychiatre / Neurologue — CNPSY) &bull;
                    <strong>120 TND</strong> (Psychothérapeute — PSY).
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_username">Nom d'utilisateur *</label>
                    <input
                        type="text"
                        id="reg_username"
                        name="username"
                        value="<?= $e($old['username'] ?? '') ?>"
                        placeholder="ex: youssef_benali"
                        autocomplete="username"
                        required
                        data-validate-type="username"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_fullname" id="reg_fullname_label">Nom complet *</label>
                    <input
                        type="text"
                        id="reg_fullname"
                        name="full_name"
                        value="<?= $e($old['full_name'] ?? '') ?>"
                        placeholder="ex: Youssef Ben Ali"
                        autocomplete="name"
                        required
                        data-validate-minlen="3"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_email">Adresse Email *</label>
                    <input
                        type="email"
                        id="reg_email"
                        name="email"
                        value="<?= $e($old['email'] ?? '') ?>"
                        placeholder="youssef@email.tn"
                        autocomplete="email"
                        required
                        data-validate-type="email"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_phone">Téléphone (8 chiffres)</label>
                    <input
                        type="tel"
                        id="reg_phone"
                        name="phone"
                        value="<?= $e($old['phone'] ?? '') ?>"
                        placeholder="22345678"
                        autocomplete="tel"
                        data-validate-type="phone_optional"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_gov">Gouvernorat *</label>
                <select id="reg_gov" name="governorate" required>
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>" <?= ($old['governorate'] ?? 'Tunis') === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="reg_password">Mot de passe * (min. 8 caractères)</label>
                    <input
                        type="password"
                        id="reg_password"
                        name="password"
                        autocomplete="new-password"
                        required
                        data-validate-minlen="8"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="reg_confirm">Confirmer le mot de passe *</label>
                    <input
                        type="password"
                        id="reg_confirm"
                        name="password_confirm"
                        autocomplete="new-password"
                        required
                        data-validate-match="reg_password"
                    >
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <?php if (!empty($turnstileSiteKey)): ?>
                <div class="cf-turnstile" data-sitekey="<?= $e($turnstileSiteKey) ?>" data-action="register"></div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
        </form>

        <div class="auth-footer">
            Déjà inscrit ? <a href="index.php?action=login">Se connecter</a>
        </div>
    </div>
</section>
