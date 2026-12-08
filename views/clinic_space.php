<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $clinic */
/** @var UserModel[] $doctors */
/** @var ClinicOfferModel[] $offers */
/** @var CandidatureModel[] $candidatures */
$doctors = $doctors ?? [];
$offers = $offers ?? [];
$candidatures = $candidatures ?? [];
$govs = $governorates ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Espace Clinique — <?= $e($clinic->getFullName() ?: $clinic->getUsername()) ?></h1>
        <p>Gérez votre équipe de médecins, vos offres de recrutement et les candidatures reçues.</p>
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

<div class="grid-3 mb-24">
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">MÉDECINS DE LA CLINIQUE (<?= strtoupper($e($clinic->getGovernorate())) ?>)</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;"><?= count($doctors) ?></div>
    </div>
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">MES OFFRES PUBLIÉES</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;"><?= count($offers) ?></div>
    </div>
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">CANDIDATURES REÇUES</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;color:var(--primary);"><?= count($candidatures) ?></div>
    </div>
</div>

<!-- 1. CANDIDATURES DE MEDECINS SOUHAITANT REJOINDRE LA CLINIQUE -->
<?php if (!empty($selectedCandDetail)): ?>
    <?php
    /** @var CandidatureModel $detailCand */
    $detailCand = $selectedCandDetail['candidature'];
    /** @var UserModel|null $detailApp */
    $detailApp = $selectedCandDetail['applicant'] ?? null;
    $detailCerts = $selectedCandDetail['certificates'] ?? [];
    $offerMeta = $selectedCandDetail['offerMeta'] ?? [];
    ?>
    <section class="card mb-24" style="border-left:4px solid var(--primary);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.9rem;">
            <div>
                <h2 style="margin:0;">Dossier Candidat : <?= $e($detailCand->getApplicantName()) ?></h2>
                <small class="muted">
                    Poste : <strong><?= $e($detailCand->getOfferTitle()) ?></strong>
                    <?= !empty($offerMeta['contract_type']) ? ' (' . $e($offerMeta['contract_type']) . ')' : '' ?>
                    &bull; Statut : <span class="badge badge-info"><?= $e($detailCand->getStatus()) ?></span>
                </small>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <?php if ($detailApp !== null && $detailApp->getRole() === 'doctor'): ?>
                    <a href="index.php?action=doctor_profile&id=<?= $detailApp->getId() ?>" class="btn btn-outline btn-sm">Profil public</a>
                <?php endif; ?>
                <a href="index.php?action=clinic_space" class="btn btn-outline btn-sm">Fermer</a>
            </div>
        </div>

        <div class="grid-3 mb-16">
            <div><strong>Email :</strong><br><?= $e($detailCand->getApplicantEmail()) ?></div>
            <div><strong>Téléphone :</strong><br><?= $e($detailCand->getApplicantPhone()) ?></div>
            <div><strong>Expérience :</strong><br><?= $detailCand->getExperienceYears() ?> ans</div>
            <div><strong>Spécialité :</strong><br><?= $e($detailCand->getSpecialty() ?: ($detailApp ? $detailApp->getSpecialty() : '—')) ?></div>
            <div><strong>Gouvernorat :</strong><br><?= $e($detailApp ? $detailApp->getGovernorate() : ($offerMeta['governorate'] ?? '—')) ?></div>
            <div><strong>Rôle :</strong><br><?= $detailApp ? strtoupper($e($detailApp->getRole())) : 'CANDIDAT' ?></div>
        </div>

        <div style="margin-bottom:0.8rem;">
            <strong>Motivation / CV :</strong>
            <p class="muted" style="margin:0.25rem 0 0;"><?= nl2br($e($detailCand->getMotivation())) ?></p>
        </div>

        <?php if ($detailApp !== null && $detailApp->getBio() !== ''): ?>
            <div style="margin-bottom:0.8rem;">
                <strong>Bio du praticien :</strong>
                <p class="muted" style="margin:0.25rem 0 0;"><?= nl2br($e($detailApp->getBio())) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($detailCerts)): ?>
            <div>
                <strong>Diplômes &amp; Certificats (<?= count($detailCerts) ?>) :</strong>
                <ul style="margin:0.35rem 0 0;padding-left:1.25rem;">
                    <?php foreach ($detailCerts as $cert): ?>
                        <li>
                            <strong><?= $e($cert['title']) ?></strong>
                            <?= $cert['institution'] ? ' — ' . $e($cert['institution']) : '' ?>
                            <?= $cert['year_obtained'] ? ' (' . (int) $cert['year_obtained'] . ')' : '' ?>
                            <?php if (!empty($cert['image_path'])): ?>
                                — <a href="<?= $e($cert['image_path']) ?>" target="_blank">Voir justificatif</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card mb-24">
    <h2>Candidatures reçues (Médecins &amp; Praticiens)</h2>
    <?php if (empty($candidatures)): ?>
        <p class="muted">Aucune candidature reçue pour vos offres pour le moment.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Candidatures reçues" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Candidat</th>
                        <th scope="col">Poste demandé</th>
                        <th scope="col">Expérience &amp; Motivation</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Décision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidatures as $cand): ?>
                        <?php
                        $st = $cand->getStatus();
                        $badgeClass = match ($st) {
                            'accepted' => 'badge-success',
                            'rejected' => 'badge-danger',
                            default    => 'badge-warning',
                        };
                        ?>
                        <tr>
                            <th scope="row">
                                <a href="index.php?action=clinic_space&view_cand=<?= $cand->getId() ?>" style="color:inherit;text-decoration:underline;"><?= $e($cand->getApplicantName()) ?></a><br>
                                <small class="muted"><?= $e($cand->getApplicantEmail()) ?> &bull; <?= $e($cand->getApplicantPhone()) ?></small>
                            </th>
                            <td data-label="Poste"><?= $e($cand->getOfferTitle()) ?></td>
                            <td data-label="Motivation">
                                <strong><?= $cand->getExperienceYears() ?> ans</strong> — <?= $e($cand->getMotivation()) ?>
                            </td>
                            <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e($st) ?></span></td>
                            <td data-label="Décision">
                                <div class="inline-form" style="flex-wrap:nowrap;white-space:nowrap;gap:0.35rem;">
                                    <a href="index.php?action=clinic_space&view_cand=<?= $cand->getId() ?>" class="btn btn-outline btn-sm">Voir</a>
                                    <form method="POST" action="index.php?action=clinic_candidature_status" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                        <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>En attente</option>
                                            <option value="accepted" <?= $st === 'accepted' ? 'selected' : '' ?>>Accepter</option>
                                            <option value="rejected" <?= $st === 'rejected' ? 'selected' : '' ?>>Refuser</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Valider</button>
                                    </form>
                                    <form method="POST" action="index.php?action=clinic_candidature_delete" class="inline-form" data-confirm="Supprimer cette candidature ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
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

<!-- 2. MEDECINS DE LA CLINIQUE (MEME GOUVERNORAT) -->
<section class="card mb-24">
    <h2>Médecins de la clinique — <?= $e($clinic->getGovernorate()) ?></h2>
    <?php if (empty($doctors)): ?>
        <p class="muted">Aucun médecin enregistré dans le gouvernorat de <?= $e($clinic->getGovernorate()) ?>.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Liste des médecins" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Médecin</th>
                        <th scope="col">Spécialité</th>
                        <th scope="col">Gouvernorat</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Tarif</th>
                        <th scope="col">Profil</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $doc): ?>
                        <tr>
                            <th scope="row"><?= $e($doc->getDisplayName()) ?></th>
                            <td data-label="Spécialité"><span class="badge badge-info"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span></td>
                            <td data-label="Gouvernorat"><?= $e($doc->getGovernorate()) ?></td>
                            <td data-label="Contact"><?= $e($doc->getEmail()) ?><br><small class="muted"><?= $e($doc->getPhone()) ?></small></td>
                            <td data-label="Tarif"><strong><?= number_format($doc->getConsultationFee(), 0) ?> TND</strong></td>
                            <td data-label="Profil"><a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>" class="btn btn-outline btn-sm">Voir profil</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- 3. PUBLIER UNE OFFRE + MES OFFRES -->
<div class="grid-2">
    <section class="card">
        <h2>Publier une offre de recrutement</h2>
        <form method="POST" action="index.php?action=clinic_offer_create" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="co_title">Intitulé du poste *</label>
                <input type="text" id="co_title" name="title" placeholder="Ex: Cardiologue Senior" required data-validate-minlen="4">
                <small class="field-error" aria-live="polite"></small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="co_spec">Spécialité *</label>
                    <input type="text" id="co_spec" name="specialty" placeholder="Ex: Cardiologie" required data-validate-minlen="2">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="co_gov">Gouvernorat</label>
                    <select id="co_gov" name="governorate">
                        <?php foreach ($govs as $gov): ?>
                            <option value="<?= $e($gov) ?>" <?= $clinic->getGovernorate() === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="co_contract">Type de contrat</label>
                    <input type="text" id="co_contract" name="contract_type" value="CDI Temps Plein">
                </div>
                <div class="form-group">
                    <label for="co_salary">Rémunération</label>
                    <input type="text" id="co_salary" name="salary_range" placeholder="Ex: 4 500 - 6 000 TND">
                </div>
            </div>

            <div class="form-group">
                <label for="co_desc">Description du poste *</label>
                <textarea id="co_desc" name="description" rows="3" placeholder="Missions, gardes, plateau technique..." required data-validate-minlen="10"></textarea>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <button type="submit" class="btn btn-primary">Publier l'offre</button>
        </form>
    </section>

    <section class="card">
        <h2>Mes offres publiées</h2>
        <?php if (empty($offers)): ?>
            <p class="muted">Vous n'avez pas encore publié d'offre.</p>
        <?php else: ?>
            <div class="form-stack">
                <?php foreach ($offers as $off): ?>
                    <div class="history-item">
                        <div style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                            <strong><?= $e($off->getTitle()) ?></strong>
                            <div style="display:flex;gap:0.35rem;">
                                <span class="badge <?= $off->getStatus() === 'open' ? 'badge-success' : 'badge-danger' ?>"><?= $e($off->getStatus()) ?></span>
                                <span class="badge badge-info"><?= $e($off->getContractType()) ?></span>
                            </div>
                        </div>
                        <small class="muted"><?= $e($off->getSpecialty()) ?> &bull; <?= $e($off->getGovernorate()) ?></small>
                        <p style="margin:0.4rem 0 0.6rem;font-size:0.86rem;"><?= $e($off->getDescription()) ?></p>

                        <div style="display:flex;gap:0.5rem;align-items:flex-start;flex-wrap:wrap;">
                            <details>
                                <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                <form method="POST" action="index.php?action=clinic_offer_update" class="form-stack mt-16" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                    <div class="form-group">
                                        <label>Intitulé *</label>
                                        <input type="text" name="title" value="<?= $e($off->getTitle()) ?>" required data-validate-minlen="4">
                                        <small class="field-error"></small>
                                    </div>
                                    <div class="form-row-2">
                                        <div class="form-group">
                                            <label>Spécialité *</label>
                                            <input type="text" name="specialty" value="<?= $e($off->getSpecialty()) ?>" required data-validate-minlen="2">
                                            <small class="field-error"></small>
                                        </div>
                                        <div class="form-group">
                                            <label>Statut</label>
                                            <select name="status">
                                                <option value="open" <?= $off->getStatus() === 'open' ? 'selected' : '' ?>>open</option>
                                                <option value="closed" <?= $off->getStatus() === 'closed' ? 'selected' : '' ?>>closed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-row-2">
                                        <div class="form-group">
                                            <label>Gouvernorat</label>
                                            <select name="governorate">
                                                <?php foreach ($govs as $gov): ?>
                                                    <option value="<?= $e($gov) ?>" <?= $off->getGovernorate() === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Contrat</label>
                                            <input type="text" name="contract_type" value="<?= $e($off->getContractType()) ?>">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Rémunération</label>
                                        <input type="text" name="salary_range" value="<?= $e($off->getSalaryRange()) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Description *</label>
                                        <textarea name="description" rows="2" required data-validate-minlen="10"><?= $e($off->getDescription()) ?></textarea>
                                        <small class="field-error"></small>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                </form>
                            </details>

                            <form method="POST" action="index.php?action=clinic_offer_delete" class="inline-form" data-confirm="Supprimer cette offre et ses candidatures ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
