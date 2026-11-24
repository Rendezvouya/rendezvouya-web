<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel[] $doctors */
$doctors = $doctors ?? [];
$catalog = $catalog ?? [];
$filterSpec = $filterSpec ?? '';
$filterGov = $filterGov ?? '';
$filterQuery = $filterQuery ?? '';
$govs = $governorates ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$slots = ['08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
?>
<div class="page-header">
    <div>
        <h1>Médecins &amp; Rendez-vous</h1>
        <p>Recherchez un médecin par spécialité ou gouvernorat et réservez votre créneau.</p>
    </div>
    <a href="index.php?action=assistant" class="btn btn-outline">
        <i class="fa-solid fa-robot" aria-hidden="true"></i> Besoin d'aide ? Assistant IA
    </a>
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

<div class="card mb-24">
    <form method="GET" action="index.php" class="filter-bar">
        <input type="hidden" name="action" value="directory">
        <div class="form-group">
            <label for="filter_q">Recherche</label>
            <input type="text" id="filter_q" name="q" value="<?= $e($filterQuery) ?>" placeholder="Nom du médecin ou spécialité...">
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
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </form>
</div>

<?php if (empty($doctors)): ?>
    <div class="card"><p class="muted">Aucun médecin trouvé avec ces critères.</p></div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($doctors as $doc): ?>
            <?php
            $docId = $doc->getId();
            $spec = $doc->getSpecialty() ?: 'Médecine Générale';
            $fee = $doc->getConsultationFee();
            ?>
            <article class="card doctor-card">
                <div class="doctor-header">
                    <div>
                        <h3><?= $e($doc->getDisplayName()) ?></h3>
                        <div class="doctor-meta">
                            <span class="badge badge-info"><?= $e($spec) ?></span>
                            <span class="badge"><?= $e($doc->getGovernorate()) ?></span>
                            <span class="badge"><?= $e($doc->getCnamMode()) ?></span>
                        </div>
                        <p class="muted mt-16" style="margin-bottom:0;font-size:0.85rem;">Tél : <?= $e($doc->getPhone()) ?></p>
                    </div>
                    <div class="price-tag"><?= number_format($fee, 0) ?> TND</div>
                </div>

                <form method="POST" action="index.php?action=book_rdv" class="form-stack" data-validate="true" novalidate>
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
                                <option value="none">Sans CNAM (0%)</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Confirmer le rendez-vous</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
