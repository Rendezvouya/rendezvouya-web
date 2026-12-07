<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel[] $doctors */
$doctors = $doctors ?? [];
$catalog = $catalog ?? [];
$filterSpec = $filterSpec ?? '';
$filterGov = $filterGov ?? '';
$filterQuery = $filterQuery ?? '';
$govs = $governorates ?? [];
$upcomingCount = (int) ($upcomingCount ?? 0);
$userName = (string) ($userName ?? '');
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$slots = ['08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];

$initialsFor = static function (string $fullName): string {
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini !== '' ? $ini : 'MD';
};

// Données JSON pour la mini-carte (points rouges des médecins)
$mapDoctors = [];
foreach ($doctors as $doc) {
    $tariff = AuthController::getRegulatedConsultationFee($doc->getSpecialty());
    $mapDoctors[] = [
        'id'          => $doc->getId(),
        'name'        => $doc->getDisplayName(),
        'specialty'   => $doc->getSpecialty() ?: 'Médecine Générale',
        'governorate' => $doc->getGovernorate(),
        'address'     => $doc->getAddress(),
        'fee'         => (int) round($tariff['fee']),
        'lat'         => $doc->getLatitude(),
        'lng'         => $doc->getLongitude(),
    ];
}
$mapDoctorsJson = htmlspecialchars((string) json_encode($mapDoctors, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

// Pagination propre des cartes (12 par page), tandis que la mini-carte affiche TOUS les médecins filtrés
$totalDoctors = count($doctors);
$perPage = 12;
$totalPages = max(1, (int) ceil($totalDoctors / $perPage));
$page = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
$pagedDoctors = array_slice($doctors, ($page - 1) * $perPage, $perPage);

$pageUrl = static function (int $p) use ($filterSpec, $filterGov, $filterQuery): string {
    $params = ['action' => 'directory', 'page' => $p];
    if ($filterSpec !== '') $params['specialty'] = $filterSpec;
    if ($filterGov !== '') $params['governorate'] = $filterGov;
    if ($filterQuery !== '') $params['q'] = $filterQuery;
    return 'index.php?' . http_build_query($params);
};
?>

<!-- PERSONALIZED CLIENT WELCOME BANNER -->
<section class="client-welcome mb-24" aria-labelledby="welcome-heading">
    <div class="client-welcome-text">
        <span class="hero-eyebrow"><i class="fa-solid fa-sparkles" aria-hidden="true"></i> Espace Santé Personnel</span>
        <h1 id="welcome-heading">Bonjour<?= $userName !== '' ? ', ' . $e($userName) : '' ?></h1>
        <p>Trouvez votre praticien à proximité, consultez les tarifs réglementés CNOM et réservez en un clic.</p>
    </div>

    <div class="client-quick-grid">
        <a href="index.php?action=user_space" class="quick-tile">
            <span class="quick-tile-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
            <div>
                <strong><?= $upcomingCount ?> RDV à venir</strong>
                <span>Voir mon calendrier &amp; fiche</span>
            </div>
        </a>
        <a href="index.php?action=assistant" class="quick-tile">
            <span class="quick-tile-icon quick-tile-icon--info"><i class="fa-solid fa-robot" aria-hidden="true"></i></span>
            <div>
                <strong>Assistant IA</strong>
                <span>Analyser mes symptômes</span>
            </div>
        </a>
        <a href="index.php?action=store" class="quick-tile">
            <span class="quick-tile-icon quick-tile-icon--success"><i class="fa-solid fa-kit-medical" aria-hidden="true"></i></span>
            <div>
                <strong>Parapharmacie</strong>
                <span>Commander du matériel</span>
            </div>
        </a>
    </div>
</section>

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

<!-- SEARCH & SPECIALTY CHIPS -->
<section class="card search-panel mb-24" aria-label="Rechercher un médecin">
    <form method="GET" action="index.php" class="filter-bar">
        <input type="hidden" name="action" value="directory">
        <div class="form-group">
            <label for="filter_q">Recherche par nom ou spécialité</label>
            <input type="text" id="filter_q" name="q" value="<?= $e($filterQuery) ?>" placeholder="Ex: Pr. Amira, Cardiologie, Tunis...">
        </div>
        <div class="form-group">
            <label for="filter_spec">Spécialité</label>
            <select id="filter_spec" name="specialty">
                <option value="">Toutes</option>
                <?php foreach (array_keys($catalog) as $specName): ?>
                    <option value="<?= $e($specName) ?>" <?= $filterSpec === $specName ? 'selected' : '' ?>><?= $e($specName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="filter_gov">Gouvernorat</label>
            <select id="filter_gov" name="governorate">
                <option value="">Tous</option>
                <?php foreach ($govs as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Filtrer
        </button>
    </form>

    <div class="specialty-chips" aria-label="Filtres rapides par spécialité">
        <a href="index.php?action=directory<?= $filterGov !== '' ? '&governorate=' . urlencode($filterGov) : '' ?>"
           class="chip <?= $filterSpec === '' ? 'chip--active' : '' ?>">
            Toutes (<?= count($doctors) ?>)
        </a>
        <?php foreach (array_keys($catalog) as $specName): ?>
            <a href="index.php?action=directory&specialty=<?= urlencode($specName) ?><?= $filterGov !== '' ? '&governorate=' . urlencode($filterGov) : '' ?>"
               class="chip <?= $filterSpec === $specName ? 'chip--active' : '' ?>">
                <?= $e($specName) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- MINI-CARTE INTERACTIVE DES MEDECINS A PROXIMITE -->
<section class="card mb-24" aria-label="Carte des médecins à proximité">
    <div class="map-card-header">
        <div>
            <h2 style="margin:0;"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Médecins à proximité</h2>
            <small id="map-location-status" class="muted">Localisation en cours...</small>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btn-locate-me" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Me localiser
            </button>
            <button type="button" id="btn-sort-nearest" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-arrow-up-short-wide" aria-hidden="true"></i> Trier par proximité
            </button>
        </div>
    </div>
    <div id="doctors-mini-map"
         class="mini-map"
         data-doctors="<?= $mapDoctorsJson ?>"
         data-user-lat="<?= $e((string) ($userLat ?? 36.8065)) ?>"
         data-user-lng="<?= $e((string) ($userLng ?? 10.1815)) ?>"
         data-has-gps="<?= !empty($hasGps) ? '1' : '0' ?>"></div>
    <div class="map-legend">
        <span><span class="legend-dot legend-dot--blue"></span> Votre position</span>
        <span><span class="legend-dot legend-dot--red"></span> Cabinets médicaux (cliquez sur un point rouge pour voir le médecin)</span>
    </div>
</section>

<!-- DOCTOR CARDS GRID -->
<?php if (empty($doctors)): ?>
    <div class="card empty-state">
        <i class="fa-solid fa-user-doctor" aria-hidden="true"></i>
        <h3>Aucun médecin trouvé</h3>
        <p class="muted">Essayez d'élargir votre recherche ou réinitialisez les filtres.</p>
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">Afficher tous les médecins</a>
    </div>
<?php else: ?>
    <div id="doctors-cards-grid" class="grid-2">
        <?php foreach ($pagedDoctors as $doc): ?>
            <?php
            $docId = $doc->getId();
            $spec = $doc->getSpecialty() ?: 'Médecine Générale';
            $tariff = AuthController::getRegulatedConsultationFee($spec);
            $fee = $tariff['fee'];
            $isProf = $doc->getDoctorTitle() === 'Pr.';
            $initials = $initialsFor($doc->getFullName());
            ?>
            <article class="card doctor-card"
                     data-lat="<?= $doc->getLatitude() !== null ? $e((string) $doc->getLatitude()) : '' ?>"
                     data-lng="<?= $doc->getLongitude() !== null ? $e((string) $doc->getLongitude()) : '' ?>">
                <header class="doctor-header">
                    <div class="doctor-identity">
                        <?php if ($doc->getAvatarPath() !== ''): ?>
                            <img src="<?= $e($doc->getAvatarPath()) ?>" alt="<?= $e($doc->getDisplayName()) ?>" class="doc-avatar-img">
                        <?php else: ?>
                            <div class="doc-avatar <?= $isProf ? 'doc-avatar--prof' : '' ?>" aria-hidden="true"><?= $e($initials) ?></div>
                        <?php endif; ?>
                        <div>
                            <div class="doctor-title-row">
                                <h3>
                                    <a href="index.php?action=doctor_profile&id=<?= $docId ?>" style="color:inherit;">
                                        <?= $e($doc->getDisplayName()) ?>
                                    </a>
                                </h3>
                                <?php if ($isProf): ?>
                                    <span class="badge badge-warning">Professeur</span>
                                <?php endif; ?>
                            </div>
                            <div class="doctor-meta">
                                <span class="badge badge-info"><?= $e($spec) ?></span>
                                <span class="badge"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></span>
                                <span class="distance-badge js-distance-badge is-hidden"></span>
                            </div>
                            <p class="doctor-phone">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($doc->getPhone() ?: 'Non renseigné') ?>
                                <?php if ($doc->getAddress() !== ''): ?>
                                    &bull; <?= $e($doc->getAddress()) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="price-pill" title="Tarif officiel CNOM Tunisie (<?= $e($tariff['range']) ?>)">
                        <strong><?= number_format($fee, 0) ?> TND</strong>
                        <span>Tarif CNOM <?= $e($tariff['code']) ?></span>
                    </div>
                </header>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                    <span class="badge badge-success"><?= $e($doc->getCnamMode()) ?></span>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <a href="index.php?action=doctor_profile&id=<?= $docId ?>" class="btn btn-outline btn-sm">
                            <i class="fa-solid fa-id-card" aria-hidden="true"></i> Profil &amp; diplômes
                        </a>
                        <button type="button"
                                class="btn btn-primary btn-sm js-toggle-booking"
                                aria-expanded="false"
                                aria-controls="booking-panel-<?= $docId ?>"
                                data-target="booking-panel-<?= $docId ?>">
                            <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Prendre rendez-vous
                        </button>
                    </div>
                </div>

                <form id="booking-panel-<?= $docId ?>" method="POST" action="index.php?action=book_rdv" class="booking-panel form-stack" data-validate="true" novalidate hidden>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="doctor_id" value="<?= $docId ?>">

                    <div class="form-group">
                        <label for="date_<?= $docId ?>">Date du rendez-vous *</label>
                        <input type="date" id="date_<?= $docId ?>" name="appointment_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required data-validate-type="future_date">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group js-slot-picker" data-doctor-id="<?= $docId ?>">
                        <div class="slot-picker-header">
                            <label style="margin:0;">Créneau disponible *</label>
                            <span class="badge badge-info js-slot-duration">Séance : <?= FrontController::getSpecialtyDurationMinutes($spec) ?> min</span>
                        </div>
                        <input type="hidden" name="appointment_time" value="" required>
                        <div class="slot-grid js-slot-grid"></div>
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="reason_<?= $docId ?>">Motif de la consultation *</label>
                        <input type="text" id="reason_<?= $docId ?>" name="visit_reason" placeholder="Ex: Consultation, bilan, suivi..." required data-validate-minlen="3">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Confirmer le rendez-vous
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="card mt-16" aria-label="Pagination des médecins" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <span class="muted" style="font-size:0.88rem;">
                Affichage de <strong><?= count($pagedDoctors) ?></strong> sur <strong><?= $totalDoctors ?></strong> médecins (Page <?= $page ?> / <?= $totalPages ?>)
            </span>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <?php if ($page > 1): ?>
                    <a href="<?= $e($pageUrl($page - 1)) ?>" class="btn btn-outline btn-sm">&larr; Précédent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= $e($pageUrl($page + 1)) ?>" class="btn btn-primary btn-sm">Suivant &rarr;</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
<?php endif; ?>
