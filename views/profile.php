<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
$govs = $governorates ?? [];
$specs = $specialties ?? [];
$titles = $doctorTitles ?? ['Dr.', 'Pr.'];
$cnamList = $cnamModes ?? ['Conventionné CNAM', 'Tiers Payant CNAM', 'Remboursement Direct', 'Non conventionné'];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';

$roleLabel = match ($user->getRole()) {
    'doctor' => 'Médecin',
    'clinic' => 'Clinique',
    'admin'  => 'Administrateur',
    default  => 'Patient',
};
?>
<div class="page-header">
    <div>
        <h1>Mon Profil</h1>
        <p>Modifiez vos informations personnelles, votre numéro de téléphone, vos préférences et votre mot de passe.</p>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;">
        <span class="badge badge-info"><?= $e($roleLabel) ?></span>
        <span class="badge">@<?= $e($user->getUsername()) ?></span>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success"><?= $e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $err): ?>
            <div><?= $e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Informations du compte</h2>
    <form method="POST" action="index.php?action=update_profile" class="form-stack" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

        <?php if ($user->getRole() === 'doctor'): ?>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="prof_title">Titre professionnel (Dr. / Pr.) *</label>
                    <select id="prof_title" name="doctor_title" required>
                        <?php foreach ($titles as $t): ?>
                            <option value="<?= $e($t) ?>" <?= ($user->getDoctorTitle() ?: 'Dr.') === $t ? 'selected' : '' ?>>
                                <?= $t === 'Pr.' ? 'Pr. (Professeur)' : 'Dr. (Docteur)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="prof_spec">Spécialité *</label>
                    <select id="prof_spec" name="specialty" required>
                        <option value="">— Choisir une spécialité —</option>
                        <?php
                        $currentSpec = $user->getSpecialty();
                        if ($currentSpec !== '' && !in_array($currentSpec, $specs, true)) {
                            $specs[] = $currentSpec;
                        }
                        foreach ($specs as $sp):
                        ?>
                            <option value="<?= $e($sp) ?>" <?= $currentSpec === $sp ? 'selected' : '' ?>><?= $e($sp) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-row-2">
            <div class="form-group">
                <label for="prof_fullname"><?= $user->getRole() === 'clinic' ? 'Nom de la clinique *' : 'Nom complet *' ?></label>
                <input
                    type="text"
                    id="prof_fullname"
                    name="full_name"
                    value="<?= $e($user->getFullName()) ?>"
                    required
                    data-validate-minlen="3"
                >
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-group">
                <label for="prof_phone">Téléphone (8 chiffres)</label>
                <input
                    type="tel"
                    id="prof_phone"
                    name="phone"
                    value="<?= $e($user->getPhone()) ?>"
                    placeholder="22345678"
                    data-validate-type="phone_optional"
                >
                <small class="field-error" aria-live="polite"></small>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="prof_email">Adresse Email *</label>
                <input
                    type="email"
                    id="prof_email"
                    name="email"
                    value="<?= $e($user->getEmail()) ?>"
                    required
                    data-validate-type="email"
                >
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-group">
                <label for="prof_gov">Gouvernorat *</label>
                <select id="prof_gov" name="governorate" required>
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>" <?= $user->getGovernorate() === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"></small>
            </div>
        </div>

        <?php if ($user->getRole() === 'doctor'): ?>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="prof_cnam">Convention CNAM</label>
                    <select id="prof_cnam" name="cnam_mode">
                        <?php foreach ($cnamList as $cm): ?>
                            <option value="<?= $e($cm) ?>" <?= $user->getCnamMode() === $cm ? 'selected' : '' ?>><?= $e($cm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="prof_fee">Tarif de consultation (TND)</label>
                    <input
                        type="number"
                        id="prof_fee"
                        name="consultation_fee"
                        step="1"
                        min="0"
                        max="500"
                        value="<?= $e((string) $user->getConsultationFee()) ?>"
                    >
                </div>
            </div>
        <?php endif; ?>

        <hr style="border:none;border-top:1px solid var(--border, #e2e8f0);margin:0.5rem 0;">
        <h3 style="margin:0;">Sécurité — Changer le mot de passe (optionnel)</h3>
        <p class="muted" style="margin:0;font-size:0.85rem;">Laissez ces champs vides si vous ne souhaitez pas modifier votre mot de passe.</p>

        <div class="form-row-2">
            <div class="form-group">
                <label for="prof_current_pw">Mot de passe actuel</label>
                <input type="password" id="prof_current_pw" name="current_password" autocomplete="current-password">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label for="prof_new_pw">Nouveau mot de passe (min. 8 car.)</label>
                <input type="password" id="prof_new_pw" name="new_password" autocomplete="new-password" data-validate-minlen="8">
                <small class="field-error" aria-live="polite"></small>
            </div>
        </div>

        <div class="form-group">
            <label for="prof_new_pw_confirm">Confirmer le nouveau mot de passe</label>
            <input type="password" id="prof_new_pw_confirm" name="new_password_confirm" autocomplete="new-password" data-validate-match="prof_new_pw">
            <small class="field-error" aria-live="polite"></small>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
    </form>
</section>
