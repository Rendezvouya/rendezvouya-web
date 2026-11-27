<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
$certificates = $certificates ?? [];
$tariffInfo = $tariffInfo ?? AuthController::getRegulatedConsultationFee($doctor->getSpecialty());
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$slots = ['08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
$initials = mb_strtoupper(mb_substr($doctor->getFullName() ?: 'MD', 0, 2));
$isLogged = isset($_SESSION['user_id'], $_SESSION['role']);
?>

<div class="mb-16">
    <a href="index.php?action=directory" class="btn btn-outline btn-sm">&larr; Retour à l'annuaire</a>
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

<!-- EN-TETE PROFIL PROFESSIONNEL (STYLE LINKEDIN) -->
<section class="card mb-24">
    <div class="linkedin-hero">
        <?php if ($doctor->getAvatarPath() !== ''): ?>
            <img src="<?= $e($doctor->getAvatarPath()) ?>" alt="<?= $e($doctor->getDisplayName()) ?>" class="linkedin-avatar">
        <?php else: ?>
            <div class="linkedin-avatar" aria-hidden="true"><?= $e($initials) ?></div>
        <?php endif; ?>

        <div style="flex:1;min-width:240px;">
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                <h1 style="margin:0;font-size:1.55rem;"><?= $e($doctor->getDisplayName()) ?></h1>
                <?php if ($doctor->getDoctorTitle() === 'Pr.'): ?>
                    <span class="badge badge-warning">Professeur</span>
                <?php endif; ?>
                <span class="badge badge-info"><?= $e($doctor->getSpecialty() ?: 'Médecine Générale') ?></span>
            </div>

            <div class="doctor-meta" style="margin-top:0.5rem;">
                <span class="badge"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doctor->getGovernorate()) ?></span>
                <span class="badge badge-success"><?= $e($doctor->getCnamMode()) ?></span>
                <span id="single-doc-distance" class="distance-badge is-hidden"></span>
            </div>

            <p class="muted" style="margin:0.5rem 0 0;font-size:0.9rem;">
                <?php if ($doctor->getAddress() !== ''): ?>
                    <i class="fa-solid fa-building" aria-hidden="true"></i> <?= $e($doctor->getAddress()) ?> &bull;
                <?php endif; ?>
                <i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($doctor->getPhone() ?: 'Non renseigné') ?>
            </p>
        </div>

        <div class="price-pill">
            <strong><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
            <span>Tarif CNOM <?= $e($tariffInfo['code']) ?> (<?= $e($tariffInfo['range']) ?>)</span>
        </div>
    </div>
</section>

<div class="grid-2 mb-24">
    <div class="form-stack">
        <!-- A PROPOS -->
        <section class="card">
            <h2><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> À propos &amp; Parcours</h2>
            <?php if ($doctor->getBio() !== ''): ?>
                <p style="margin:0;white-space:pre-line;"><?= $e($doctor->getBio()) ?></p>
            <?php else: ?>
                <p class="muted" style="margin:0;">Ce praticien n'a pas encore renseigné sa biographie professionnelle.</p>
            <?php endif; ?>
        </section>

        <!-- DIPLOMES & CERTIFICATS -->
        <section class="card">
            <h2><i class="fa-solid fa-award" aria-hidden="true"></i> Diplômes &amp; Certificats</h2>
            <?php if (empty($certificates)): ?>
                <p class="muted" style="margin:0;">Aucun diplôme ou certificat ajouté pour le moment.</p>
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
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="form-stack">
        <!-- LOCALISATION DU CABINET -->
        <?php if ($doctor->getLatitude() !== null && $doctor->getLongitude() !== null): ?>
            <section class="card">
                <h2><i class="fa-solid fa-map-pin" aria-hidden="true"></i> Localisation du cabinet</h2>
                <div id="doctor-single-map"
                     class="mini-map mini-map--sm"
                     data-lat="<?= $e((string) $doctor->getLatitude()) ?>"
                     data-lng="<?= $e((string) $doctor->getLongitude()) ?>"
                     data-label="<?= $e($doctor->getDisplayName() . ' — ' . ($doctor->getAddress() ?: $doctor->getGovernorate())) ?>">
                </div>
            </section>
        <?php endif; ?>

        <!-- PRISE DE RDV -->
        <section class="card">
            <h2><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Prendre Rendez-vous</h2>
            <?php if (!$isLogged): ?>
                <p class="muted">Connectez-vous pour réserver un créneau avec <?= $e($doctor->getDisplayName()) ?>.</p>
                <a href="index.php?action=login" class="btn btn-primary btn-block">Se connecter</a>
            <?php else: ?>
                <form method="POST" action="index.php?action=book_rdv" class="form-stack" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="doctor_id" value="<?= $doctor->getId() ?>">

                    <div class="form-group">
                        <label for="dp_date">Date du rendez-vous *</label>
                        <input type="date" id="dp_date" name="appointment_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required data-validate-type="future_date">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group js-slot-picker" data-doctor-id="<?= $doctor->getId() ?>">
                        <div class="slot-picker-header">
                            <label style="margin:0;">Créneau disponible *</label>
                            <span class="badge badge-info js-slot-duration">Séance : <?= FrontController::getSpecialtyDurationMinutes($doctor->getSpecialty()) ?> min</span>
                        </div>
                        <input type="hidden" name="appointment_time" value="" required>
                        <div class="slot-grid js-slot-grid"></div>
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="dp_reason">Motif de la consultation *</label>
                        <input type="text" id="dp_reason" name="visit_reason" placeholder="Ex: Consultation, bilan, suivi..." required data-validate-minlen="3">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Confirmer le rendez-vous</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
