<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $secretary */
/** @var UserModel|null $employerDoctor */
/** @var AppointmentModel[] $appointments */
$appointments = $appointments ?? [];
$cabinetFiches = $cabinetFiches ?? [];
$patientsList = $patientsList ?? [];
$bloodGroups = $bloodGroups ?? [''];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Espace Secrétaire Médicale</h1>
        <p>
            <?= $e($secretary->getFullName()) ?>
            <?php if ($employerDoctor !== null): ?>
                &bull; Cabinet de <strong><?= $e($employerDoctor->getDisplayName()) ?></strong> (<?= $e($employerDoctor->getSpecialty()) ?>)
            <?php endif; ?>
        </p>
    </div>
    <span class="badge badge-info">SECRETAIRE DU CABINET</span>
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

<?php if ($employerDoctor === null): ?>
    <div class="alert alert-warning">Aucun médecin employeur n'est actuellement associé à votre compte.</div>
<?php else: ?>
    <!-- 1. AGENDA DU MEDECIN -->
    <?php
    $calendarAction = 'secretary_space';
    $calendarRole = 'doctor';
    require __DIR__ . '/includes/calendar.php';
    ?>

    <section class="card mb-24">
        <h2>Gestion des Rendez-vous du Cabinet (<?= count($appointments) ?>)</h2>
        <?php if (empty($appointments)): ?>
            <p class="muted">Aucun rendez-vous planifié pour ce cabinet.</p>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Rendez-vous du cabinet" class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Patient</th>
                            <th scope="col">Date &amp; Heure</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Action Secrétaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $rdv): ?>
                            <?php $st = $rdv->getStatus(); ?>
                            <tr>
                                <th scope="row"><?= $e($rdv->getPatientName()) ?></th>
                                <td data-label="Date"><?= $e($rdv->getAppointmentDate()) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                                <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                                <td data-label="Statut"><span class="badge"><?= $e($st) ?></span></td>
                                <td data-label="Action">
                                    <form method="POST" action="index.php?action=secretary_rdv_status" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="confirmed" <?= $st === 'confirmed' ? 'selected' : '' ?>>Confirmé</option>
                                            <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>En attente</option>
                                            <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Terminé</option>
                                            <option value="cancelled" <?= $st === 'cancelled' ? 'selected' : '' ?>>Annulé</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. FICHES PATIENTS DU CABINET (CREATION / MISE A JOUR ADMINISTRATIVE & CNAM) -->
    <div class="grid-2 mb-24">
        <section class="card">
            <h2>Créer / Mettre à jour une Fiche Patient</h2>
            <p class="muted" style="margin-top:0;font-size:0.86rem;">
                Rôle secrétaire : vérification CNAM à l'accueil, groupe sanguin, allergies, antécédents et notes administratives.
                <em>(Seul le médecin rédige le diagnostic et l'ordonnance.)</em>
            </p>
            <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

                <div class="form-group">
                    <label for="sec_pat">Patient *</label>
                    <select id="sec_pat" name="patient_id" required>
                        <option value="">— Sélectionner un patient —</option>
                        <?php foreach ($patientsList as $pat): ?>
                            <option value="<?= (int) $pat['id'] ?>">
                                <?= $e($pat['full_name']) ?> (<?= $e($pat['phone'] ?: $pat['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="sec_cnam">Situation CNAM (vérifiée à l'accueil)</label>
                        <input type="text" id="sec_cnam" name="cnam_status" placeholder="Ex: Carnet Jaune vérifié, APCI, Sans CNAM">
                    </div>
                    <div class="form-group">
                        <label for="sec_blood">Groupe sanguin</label>
                        <select id="sec_blood" name="blood_group">
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $e($bg) ?>"><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="sec_all">Allergies signalées</label>
                    <textarea id="sec_all" name="allergies" rows="2" placeholder="Ex: Pénicilline, aspirine..."></textarea>
                </div>

                <div class="form-group">
                    <label for="sec_chr">Antécédents / Maladies chroniques</label>
                    <textarea id="sec_chr" name="chronic_conditions" rows="2" placeholder="Ex: Diabète, hypertension, asthme..."></textarea>
                </div>

                <div class="form-group">
                    <label for="sec_notes">Notes d'accueil / Classement dossier</label>
                    <textarea id="sec_notes" name="admin_notes" rows="2" placeholder="Analyses déposées, bordereaux CNAM, remarques accueil..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer la fiche patient</button>
            </form>
        </section>

        <section class="card">
            <h2>Fiches du Cabinet (<?= count($cabinetFiches) ?>)</h2>
            <?php if (empty($cabinetFiches)): ?>
                <p class="muted">Aucune fiche patient créée dans ce cabinet pour le moment.</p>
            <?php else: ?>
                <div class="form-stack">
                    <?php foreach ($cabinetFiches as $f): ?>
                        <div class="history-item">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                                <strong><?= $e($f['patient_name']) ?></strong>
                                <div style="display:flex;align-items:center;gap:0.4rem;">
                                    <span class="badge badge-info"><?= $e($f['cnam_status']) ?></span>
                                    <form method="POST" action="index.php?action=secretary_delete_fiche" class="inline-form" data-confirm="Supprimer définitivement cette fiche patient et son historique ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="fiche_id" value="<?= (int) $f['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                            <small class="muted">
                                Tél : <?= $e($f['patient_phone'] ?: '—') ?> &bull;
                                Groupe : <strong><?= $e($f['blood_group'] ?: '—') ?></strong> &bull;
                                Allergies : <?= $e($f['allergies'] ?: 'Aucune') ?>
                            </small>
                            <?php if (!empty($f['admin_notes'])): ?>
                                <p style="margin:0.4rem 0 0;font-size:0.84rem;"><?= $e($f['admin_notes']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($f['entries'])): ?>
                                <div style="margin-top:0.5rem;padding-top:0.45rem;border-top:1px solid var(--border);font-size:0.82rem;">
                                    <strong>Ordonnances du médecin (lecture seule) :</strong>
                                    <?php foreach ($f['entries'] as $en): ?>
                                        <div style="margin-top:0.35rem;">
                                            <span class="badge"><?= $e($en['visit_date']) ?></span>
                                            <span class="muted"><?= $e($en['vitals']) ?></span><br>
                                            <em><?= $e($en['ordonnance']) ?></em>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
