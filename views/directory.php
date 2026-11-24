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
?>

<!-- PERSONALIZED CLIENT WELCOME BANNER -->
<section class="client-welcome mb-24" aria-labelledby="welcome-heading">
    <div class="client-welcome-text">
        <span class="hero-eyebrow"><i class="fa-solid fa-sparkles" aria-hidden="true"></i> Espace Santé Personnel</span>
        <h1 id="welcome-heading">Bonjour<?= $userName !== '' ? ', ' . $e($userName) : '' ?></h1>
        <p>Trouvez votre praticien, réservez en un clic avec estimation CNAM ou utilisez l'Assistant Symptômes IA.</p>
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

<!-- DOCTOR CARDS GRID -->
<?php if (empty($doctors)): ?>
    <div class="card empty-state">
        <i class="fa-solid fa-user-doctor" aria-hidden="true"></i>
        <h3>Aucun médecin trouvé</h3>
        <p class="muted">Essayez d'élargir votre recherche ou réinitialisez les filtres.</p>
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">Afficher tous les médecins</a>
    </div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($doctors as $doc): ?>
            <?php
            $docId = $doc->getId();
            $spec = $doc->getSpecialty() ?: 'Médecine Générale';
            $fee = $doc->getConsultationFee();
            $isProf = $doc->getDoctorTitle() === 'Pr.';
            $initials = $initialsFor($doc->getFullName());
            ?>
            <article class="card doctor-card">
                <header class="doctor-header">
                    <div class="doctor-identity">
                        <div class="doc-avatar <?= $isProf ? 'doc-avatar--prof' : '' ?>" aria-hidden="true"><?= $e($initials) ?></div>
                        <div>
                            <div class="doctor-title-row">
                                <h3><?= $e($doc->getDisplayName()) ?></h3>
                                <?php if ($isProf): ?>
                                    <span class="badge badge-warning">Professeur</span>
                                <?php endif; ?>
                            </div>
                            <div class="doctor-meta">
                                <span class="badge badge-info"><?= $e($spec) ?></span>
                                <span class="badge"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></span>
                                <span class="badge badge-success"><?= $e($doc->getCnamMode()) ?></span>
                            </div>
                            <p class="doctor-phone">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($doc->getPhone() ?: 'Non renseigné') ?>
                            </p>
                        </div>
                    </div>
                    <div class="price-pill">
                        <strong><?= number_format($fee, 0) ?> TND</strong>
                        <span>Consultation</span>
                    </div>
                </header>

                <form method="POST" action="index.php?action=book_rdv" class="booking-panel form-stack" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="doctor_id" value="<?= $docId ?>">

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="date_<?= $docId ?>">Date *</label>
                            <input type="date" id="date_<?= $docId ?>" name="appointment_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required data-validate-type="future_date">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="time_<?= $docId ?>">Créneau *</label>
                            <select id="time_<?= $docId ?>" name="appointment_time" required>
                                <?php foreach ($slots as $slot): ?>
                                    <option value="<?= $slot ?>"><?= $slot ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="reason_<?= $docId ?>">Motif *</label>
                            <input type="text" id="reason_<?= $docId ?>" name="visit_reason" placeholder="Ex: Consultation, bilan..." required data-validate-minlen="3">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="cnam_<?= $docId ?>">Carte CNAM</label>
                            <select id="cnam_<?= $docId ?>" name="cnam_card_type">
                                <option value="jaune">Carnet Jaune (70%)</option>
                                <option value="rouge">Carnet Rouge (90%)</option>
                                <option value="apci">APCI (100%)</option>
                                <option value="none">Sans CNAM</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Confirmer le rendez-vous
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
