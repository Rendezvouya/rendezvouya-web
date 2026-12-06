<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
$govs = $governorates ?? [];
$specs = $specialties ?? [];
$titles = $doctorTitles ?? ['Dr.', 'Pr.'];
$cnamList = $cnamModes ?? ['Conventionné CNAM', 'Tiers Payant CNAM', 'Remboursement Direct', 'Non conventionné'];
$certificates = $certificates ?? [];
$tariffInfo = $tariffInfo ?? AuthController::getRegulatedConsultationFee($user->getSpecialty());
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';

$roleLabel = match ($user->getRole()) {
    'doctor'    => 'Médecin',
    'secretary' => 'Secrétaire Médicale',
    'clinic'    => 'Clinique',
    'admin'     => 'Administrateur',
    default     => 'Patient',
};
?>
<div class="page-header">
    <div>
        <h1>Mon Profil</h1>
        <p>Personnalisez vos informations, votre photo et vos diplômes (optionnel).</p>
    </div>
    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
        <span class="badge badge-info"><?= $e($roleLabel) ?></span>
        <span class="badge">@<?= $e($user->getUsername()) ?></span>
        <?php if ($user->getRole() === 'doctor'): ?>
            <a href="index.php?action=doctor_profile&id=<?= $user->getId() ?>" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i> Voir mon profil public
            </a>
        <?php endif; ?>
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

<section class="card mb-24">
    <h2>Informations du compte</h2>
    <form method="POST" action="index.php?action=update_profile" enctype="multipart/form-data" class="form-stack" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

        <?php if ($user->getRole() === 'doctor'): ?>
            <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                <?php if ($user->getAvatarPath() !== ''): ?>
                    <img src="<?= $e($user->getAvatarPath()) ?>" alt="Photo de profil" class="linkedin-avatar" style="width:72px;height:72px;">
                <?php else: ?>
                    <div class="linkedin-avatar" style="width:72px;height:72px;font-size:1.4rem;">
                        <?= $e(mb_strtoupper(mb_substr($user->getFullName() ?: 'MD', 0, 2))) ?>
                    </div>
                <?php endif; ?>
                <div class="form-group" style="flex:1;min-width:220px;">
                    <label for="prof_avatar">Photo de profil (optionnel — JPG, PNG, WEBP, max 2 Mo)</label>
                    <input type="file" id="prof_avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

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

            <div class="tariff-info-box">
                <strong><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Tarif officiel réglementé (CNOM Tunisie) :</strong>
                <strong><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
                (Catégorie <?= $e($tariffInfo['category']) ?> — Code <code><?= $e($tariffInfo['code']) ?></code>, grille <?= $e($tariffInfo['range']) ?>).
                <span class="muted">Ce tarif est fixé par l'État et s'adapte automatiquement à votre spécialité.</span>
            </div>
        <?php endif; ?>

        <div class="form-row-2">
            <div class="form-group">
                <label for="prof_fullname"><?= $user->getRole() === 'clinic' ? 'Nom de la clinique *' : 'Nom complet *' ?></label>
                <input type="text" id="prof_fullname" name="full_name" value="<?= $e($user->getFullName()) ?>" required data-validate-minlen="3">
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-group">
                <label for="prof_phone">Téléphone (8 chiffres)</label>
                <input type="tel" id="prof_phone" name="phone" value="<?= $e($user->getPhone()) ?>" placeholder="22345678" data-validate-type="phone_optional">
                <small class="field-error" aria-live="polite"></small>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="prof_email">Adresse Email *</label>
                <input type="email" id="prof_email" name="email" value="<?= $e($user->getEmail()) ?>" required data-validate-type="email">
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
                    <label for="prof_address">Adresse du cabinet (optionnel)</label>
                    <input type="text" id="prof_address" name="address" value="<?= $e($user->getAddress()) ?>" placeholder="Ex: Centre Urbain Nord, Tunis">
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="prof_lat">Latitude GPS (optionnel pour la carte)</label>
                    <input type="text" id="prof_lat" name="latitude" value="<?= $e($user->getLatitude() !== null ? (string) $user->getLatitude() : '') ?>" placeholder="36.846500">
                </div>
                <div class="form-group">
                    <label for="prof_lng">Longitude GPS (optionnel pour la carte)</label>
                    <div style="display:flex;gap:0.5rem;">
                        <input type="text" id="prof_lng" name="longitude" value="<?= $e($user->getLongitude() !== null ? (string) $user->getLongitude() : '') ?>" placeholder="10.197200">
                        <button type="button" id="btn-use-my-coords" class="btn btn-outline btn-sm" style="white-space:nowrap;">
                            <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Ma position
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="prof_bio">À propos / Parcours professionnel (optionnel — style LinkedIn)</label>
                <textarea id="prof_bio" name="bio" rows="3" placeholder="Présentez votre parcours, vos spécialisations, votre expérience hospitalière..."><?= $e($user->getBio()) ?></textarea>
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

<?php if ($user->getRole() === 'doctor'): ?>
    <section class="card">
        <h2><i class="fa-solid fa-award" aria-hidden="true"></i> Mes Diplômes &amp; Certificats (Optionnel)</h2>
        <p class="muted" style="margin-top:0;">Ajoutez des photos de vos diplômes ou certifications pour enrichir votre profil public.</p>

        <form method="POST" action="index.php?action=add_certificate" enctype="multipart/form-data" class="form-stack mb-24" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <div class="form-row-2">
                <div class="form-group">
                    <label for="cert_title">Intitulé du diplôme / certificat *</label>
                    <input type="text" id="cert_title" name="cert_title" placeholder="Ex: Doctorat d'État en Médecine" required data-validate-minlen="3">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="cert_inst">Université / Organisme</label>
                    <input type="text" id="cert_inst" name="cert_institution" placeholder="Ex: Faculté de Médecine de Tunis">
                </div>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="cert_year">Année d'obtention</label>
                    <input type="text" id="cert_year" name="cert_year" placeholder="Ex: 2019">
                </div>
                <div class="form-group">
                    <label for="cert_img">Image du certificat (JPG, PNG, WEBP, max 2 Mo) *</label>
                    <input type="file" id="cert_img" name="cert_image" accept="image/jpeg,image/png,image/webp" required>
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>
            <div>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-upload" aria-hidden="true"></i> Ajouter ce certificat
                </button>
            </div>
        </form>

        <?php if (empty($certificates)): ?>
            <p class="muted">Aucun certificat ajouté pour le moment.</p>
        <?php else: ?>
            <div class="cert-grid">
                <?php foreach ($certificates as $cert): ?>
                    <article class="cert-card">
                        <a href="<?= $e($cert['image_path']) ?>" target="_blank" rel="noopener">
                            <img src="<?= $e($cert['image_path']) ?>" alt="<?= $e($cert['title']) ?>" class="cert-thumb">
                        </a>
                        <div class="cert-body">
                            <strong><?= $e($cert['title']) ?></strong>
                            <?php if (!empty($cert['institution'])): ?>
                                <small class="muted"><?= $e($cert['institution']) ?></small>
                            <?php endif; ?>
                            <?php if (!empty($cert['year_obtained'])): ?>
                                <span class="badge" style="align-self:flex-start;"><?= $e($cert['year_obtained']) ?></span>
                            <?php endif; ?>
                            <form method="POST" action="index.php?action=delete_certificate" class="mt-16" data-confirm="Supprimer ce certificat ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="certificate_id" value="<?= (int) $cert['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
