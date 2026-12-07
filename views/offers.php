<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ClinicOfferModel[] $offers */
/** @var CandidatureModel[] $candidatures */
$offers = $offers ?? [];
$candidatures = $candidatures ?? [];
$govs = $governorates ?? [];
$filterGov = $filterGov ?? '';
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Cliniques &amp; Offres d'Emploi</h1>
        <p>Consultez les offres médicales en Tunisie et déposez votre candidature.</p>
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

<div class="card mb-24">
    <form method="GET" action="index.php" class="inline-form" style="flex-wrap:wrap;gap:0.75rem;">
        <input type="hidden" name="action" value="offers">
        <label for="offer_gov" style="font-weight:600;font-size:0.9rem;">Gouvernorat :</label>
        <select id="offer_gov" name="governorate" style="width:auto;min-width:200px;">
            <option value="">Tous les gouvernorats</option>
            <?php foreach ($govs as $gov): ?>
                <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </form>
</div>

<div class="grid-2 mb-24">
    <?php if (empty($offers)): ?>
        <div class="card"><p class="muted">Aucune offre disponible pour ce filtre.</p></div>
    <?php else: ?>
        <?php foreach ($offers as $offer): ?>
            <?php $oid = $offer->getId(); ?>
            <article class="card">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.75rem;margin-bottom:0.5rem;">
                    <div>
                        <h3 style="margin-bottom:0.25rem;"><?= $e($offer->getTitle()) ?></h3>
                        <div class="muted" style="font-size:0.88rem;"><?= $e($offer->getClinicName()) ?> &bull; <?= $e($offer->getGovernorate()) ?></div>
                    </div>
                    <span class="badge badge-info"><?= $e($offer->getContractType()) ?></span>
                </div>
                <p style="font-size:0.9rem;"><?= $e($offer->getDescription()) ?></p>
                <p class="muted" style="font-size:0.85rem;margin-bottom:1rem;">
                    Spécialité : <strong><?= $e($offer->getSpecialty()) ?></strong>
                    <?php if ($offer->getSalaryRange() !== ''): ?>
                        &bull; Rémunération : <strong><?= $e($offer->getSalaryRange()) ?></strong>
                    <?php endif; ?>
                </p>

                <form method="POST" action="index.php?action=apply_offer" class="form-stack" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="offer_id" value="<?= $oid ?>">

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="cand_phone_<?= $oid ?>">Téléphone *</label>
                            <input type="tel" id="cand_phone_<?= $oid ?>" name="applicant_phone" placeholder="22345678" required data-validate-type="phone">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="cand_exp_<?= $oid ?>">Années d'expérience *</label>
                            <input type="number" id="cand_exp_<?= $oid ?>" name="experience_years" min="0" max="50" value="2" required>
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="cand_spec_<?= $oid ?>">Spécialité / Profil *</label>
                        <input type="text" id="cand_spec_<?= $oid ?>" name="specialty" value="<?= $e($offer->getSpecialty()) ?>" placeholder="Ex: Médecine Générale, Secrétariat Médical..." required data-validate-minlen="2">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="cand_mot_<?= $oid ?>">Motivation (min. 15 caractères) *</label>
                        <textarea id="cand_mot_<?= $oid ?>" name="motivation" rows="2" placeholder="Présentez brièvement votre parcours..." required data-validate-minlen="15"></textarea>
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Postuler à cette offre</button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<section class="card">
    <h2>Mes Candidatures</h2>
    <?php if (empty($candidatures)): ?>
        <p class="muted">Vous n'avez envoyé aucune candidature pour le moment.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Liste de mes candidatures" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Offre</th>
                        <th scope="col">Clinique</th>
                        <th scope="col">Expérience</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Date</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidatures as $cand): ?>
                        <tr>
                            <th scope="row"><?= $e($cand->getOfferTitle()) ?></th>
                            <td data-label="Clinique"><?= $e($cand->getClinicName()) ?></td>
                            <td data-label="Expérience"><?= $cand->getExperienceYears() ?> ans</td>
                            <td data-label="Statut"><span class="badge"><?= $e($cand->getStatus()) ?></span></td>
                            <td data-label="Date"><?= $e($cand->getCreatedAt()) ?></td>
                            <td data-label="Actions">
                                <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-start;">
                                    <?php if ($cand->getStatus() === 'pending'): ?>
                                        <details>
                                            <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                            <form method="POST" action="index.php?action=update_candidature" class="form-stack mt-16" style="min-width:230px;" data-validate="true" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                                <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                                <div class="form-group">
                                                    <label>Téléphone *</label>
                                                    <input type="tel" name="applicant_phone" value="<?= $e($cand->getApplicantPhone()) ?>" required data-validate-type="phone">
                                                    <small class="field-error"></small>
                                                </div>
                                                <div class="form-group">
                                                    <label>Expérience (ans) *</label>
                                                    <input type="number" name="experience_years" min="0" max="50" value="<?= $cand->getExperienceYears() ?>" required>
                                                </div>
                                                <div class="form-group">
                                                    <label>Motivation *</label>
                                                    <textarea name="motivation" rows="2" required data-validate-minlen="15"><?= $e($cand->getMotivation()) ?></textarea>
                                                    <small class="field-error"></small>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                    <form method="POST" action="index.php?action=delete_candidature" class="inline-form" data-confirm="Retirer cette candidature ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Retirer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
