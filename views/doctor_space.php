<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
/** @var AppointmentModel[] $appointments */
/** @var UserModel[] $secretaries */
$appointments = $appointments ?? [];
$secretaries = $secretaries ?? [];
$cabinetFiches = $cabinetFiches ?? [];
$patientsList = $patientsList ?? [];
$bloodGroups = $bloodGroups ?? [''];
$doctorTab = (string) ($doctorTab ?? 'agenda');
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';

$countTotal = count($appointments);
$countConfirmed = 0;
$countPending = 0;
foreach ($appointments as $a) {
    if ($a->getStatus() === 'confirmed') $countConfirmed++;
    if ($a->getStatus() === 'pending') $countPending++;
}
$tariffInfo = AuthController::getRegulatedConsultationFee($doctor->getSpecialty());
$durationMin = FrontController::getSpecialtyDurationMinutes($doctor->getSpecialty());
?>
<div class="page-header">
    <div>
        <h1>Mon Cabinet Médical</h1>
        <p>
            <?= $e($doctor->getDisplayName()) ?> &bull;
            <strong><?= $e($doctor->getSpecialty() ?: 'Médecine Générale') ?></strong> &bull;
            Tarif CNOM <?= $e($tariffInfo['code']) ?> : <strong><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong> &bull;
            Durée séance : <strong><?= $durationMin ?> min</strong>
        </p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-repeat" aria-hidden="true"></i> Passer en Espace Patient
        </a>
        <a href="index.php?action=doctor_profile&id=<?= $doctor->getId() ?>" class="btn btn-outline btn-sm">Mon profil public</a>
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

<!-- ONGLETS PRINCIPAUX DU CABINET -->
<div class="cabinet-tabs mb-24" role="tablist">
    <a href="index.php?action=doctor_space&tab=agenda" class="btn <?= $doctorTab === 'agenda' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> 1. Mon Agenda (<?= $countTotal ?>)
    </a>
    <a href="index.php?action=doctor_space&tab=fiches" class="btn <?= $doctorTab === 'fiches' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-folder-medical" aria-hidden="true"></i> 2. Fiches Patients &amp; Ordonnances (<?= count($cabinetFiches) ?>)
    </a>
    <a href="index.php?action=doctor_space&tab=secretary" class="btn <?= $doctorTab === 'secretary' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> 3. Ma Secrétaire (<?= count($secretaries) ?>)
    </a>
</div>

<?php if ($doctorTab === 'agenda'): ?>
    <div class="grid-3 mb-24">
        <div class="card">
            <div class="muted" style="font-size:0.8rem;font-weight:600;">TOTAL RENDEZ-VOUS</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;"><?= $countTotal ?></div>
        </div>
        <div class="card">
            <div class="muted" style="font-size:0.8rem;font-weight:600;">CONFIRMÉS</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;color:var(--success);"><?= $countConfirmed ?></div>
        </div>
        <div class="card">
            <div class="muted" style="font-size:0.8rem;font-weight:600;">EN ATTENTE</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;color:var(--warning);"><?= $countPending ?></div>
        </div>
    </div>

    <?php
    $calendarAction = 'doctor_space';
    $calendarRole = 'doctor';
    require __DIR__ . '/includes/calendar.php';
    ?>

    <section class="card">
        <h2>Patients ayant réservé un rendez-vous</h2>
        <?php if (empty($appointments)): ?>
            <p class="muted">Aucun patient n'a encore réservé de créneau avec vous.</p>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Agenda des rendez-vous patients" class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Patient</th>
                            <th scope="col">Date &amp; Heure</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Mettre à jour</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $rdv): ?>
                            <?php
                            $st = $rdv->getStatus();
                            $badgeClass = match ($st) {
                                'confirmed' => 'badge-success',
                                'pending'   => 'badge-warning',
                                'cancelled' => 'badge-danger',
                                default     => 'badge-info',
                            };
                            ?>
                            <tr>
                                <th scope="row"><?= $e($rdv->getPatientName()) ?></th>
                                <td data-label="Date & Heure"><strong><?= $e($rdv->getAppointmentDate()) ?></strong> à <?= $e($rdv->getAppointmentTime()) ?></td>
                                <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                                <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e($st) ?></span></td>
                                <td data-label="Mettre à jour">
                                    <form method="POST" action="index.php?action=doctor_rdv_status" class="inline-form">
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

<?php elseif ($doctorTab === 'fiches'): ?>
    <section class="card mb-24">
        <h2>Fiches Patients Privées de mon Cabinet &amp; Ordonnances</h2>
        <p class="muted" style="margin-top:0;font-size:0.88rem;">
            Chaque fiche est strictement privée à votre cabinet (non visible par les patients ni par les autres médecins). Votre secrétaire tient les infos CNAM/accueil et vous rédigez les diagnostics &amp; ordonnances.
        </p>

        <?php if (empty($cabinetFiches)): ?>
            <p class="muted">Aucune fiche patient dans votre cabinet. Créez-en une ci-dessous.</p>
        <?php else: ?>
            <div class="grid-2 mb-24">
                <?php foreach ($cabinetFiches as $f): ?>
                    <article class="card" style="background:var(--surface-subtle);">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                            <div>
                                <h3 style="margin:0 0 0.2rem;"><?= $e($f['patient_name']) ?></h3>
                                <small class="muted"><?= $e($f['patient_phone'] ?: $f['patient_email']) ?> &bull; <?= $e($f['patient_gov']) ?></small>
                            </div>
                            <span class="badge badge-info"><?= $e($f['cnam_status']) ?></span>
                        </div>
                        <p style="font-size:0.85rem;margin:0.6rem 0;">
                            <strong>Groupe :</strong> <?= $e($f['blood_group'] ?: '—') ?> &bull;
                            <strong>Allergies :</strong> <?= $e($f['allergies'] ?: 'Aucune') ?><br>
                            <strong>Antécédents :</strong> <?= $e($f['chronic_conditions'] ?: 'Aucun') ?>
                        </p>

                        <?php if (!empty($f['entries'])): ?>
                            <div style="margin-bottom:0.85rem;">
                                <strong style="font-size:0.84rem;">Historique consultations &amp; ordonnances :</strong>
                                <?php foreach ($f['entries'] as $en): ?>
                                    <div class="history-item" style="background:var(--surface);margin-top:0.4rem;">
                                        <div style="display:flex;justify-content:space-between;gap:0.5rem;">
                                            <span class="badge badge-success"><?= $e($en['visit_date']) ?></span>
                                            <small class="muted"><?= $e($en['vitals']) ?></small>
                                        </div>
                                        <div style="margin-top:0.3rem;"><strong>Diagnostic :</strong> <?= $e($en['diagnosis']) ?></div>
                                        <div style="margin-top:0.2rem;white-space:pre-line;"><strong>Ordonnance :</strong><br><?= $e($en['ordonnance']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="index.php?action=doctor_add_ordonnance" class="form-stack" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                            <input type="hidden" name="fiche_id" value="<?= (int) $f['id'] ?>">
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Date consultation</label>
                                    <input type="date" name="visit_date" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Constantes (TA, poids...)</label>
                                    <input type="text" name="vitals" placeholder="Ex: TA 12/8, 72 kg">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Diagnostic / Observation clinique *</label>
                                <input type="text" name="diagnosis" placeholder="Ex: Rhinopharyngite aiguë..." required data-validate-minlen="3">
                                <small class="field-error"></small>
                            </div>
                            <div class="form-group">
                                <label>Ordonnance *</label>
                                <textarea name="ordonnance" rows="2" placeholder="Médicaments, posologie, examens..." required data-validate-minlen="3"></textarea>
                                <small class="field-error"></small>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer l'ordonnance</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Ouvrir / Mettre à jour une Fiche Patient</h2>
        <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Patient *</label>
                    <select name="patient_id" required>
                        <option value="">— Choisir un patient —</option>
                        <?php foreach ($patientsList as $pat): ?>
                            <option value="<?= (int) $pat['id'] ?>"><?= $e($pat['full_name']) ?> (<?= $e($pat['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut CNAM (vérifié au cabinet)</label>
                    <input type="text" name="cnam_status" placeholder="Ex: Carnet Jaune vérifié">
                </div>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label>Groupe sanguin</label>
                    <select name="blood_group">
                        <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= $e($bg) ?>"><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Allergies</label>
                    <input type="text" name="allergies" placeholder="Ex: Pénicilline...">
                </div>
            </div>
            <div class="form-group">
                <label>Antécédents / Maladies chroniques</label>
                <input type="text" name="chronic_conditions" placeholder="Ex: Asthme, diabète...">
            </div>
            <div>
                <button type="submit" class="btn btn-primary btn-sm">Enregistrer la fiche</button>
            </div>
        </form>
    </section>

<?php elseif ($doctorTab === 'secretary'): ?>
    <div class="grid-2 mb-24">
        <section class="card">
            <h2><i class="fa-solid fa-link" aria-hidden="true"></i> Connecter une Secrétaire Existante</h2>
            <p class="muted" style="margin-top:0;font-size:0.86rem;">
                Votre secrétaire a déjà un compte sur Rendezvouya ? Saisissez son email pour la rattacher immédiatement à votre cabinet.
            </p>
            <form method="POST" action="index.php?action=doctor_link_secretary" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label for="link_sec_email">Email de votre secrétaire *</label>
                    <input type="email" id="link_sec_email" name="secretary_email" placeholder="secretaire@email.tn" required data-validate-type="email">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Rattacher à mon cabinet</button>
            </form>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">

            <h3>Mes Secrétaires Actuelles (<?= count($secretaries) ?>)</h3>
            <?php if (empty($secretaries)): ?>
                <p class="muted">Aucune secrétaire rattachée pour le moment.</p>
            <?php else: ?>
                <ul class="history-list">
                    <?php foreach ($secretaries as $sec): ?>
                        <li class="history-item" style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                            <div>
                                <strong><?= $e($sec->getFullName()) ?></strong><br>
                                <small class="muted"><?= $e($sec->getEmail()) ?> &bull; <?= $e($sec->getPhone() ?: '—') ?></small>
                            </div>
                            <form method="POST" action="index.php?action=doctor_remove_secretary" data-confirm="Révoquer l'accès de cette secrétaire ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="secretary_id" value="<?= $sec->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Révoquer</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Créer un Compte Secrétaire</h2>
            <p class="muted" style="margin-top:0;font-size:0.86rem;">
                Ou créez directement un nouveau compte pour votre secrétaire : elle pourra gérer votre agenda et vos fiches administratives/CNAM.
            </p>
            <form method="POST" action="index.php?action=doctor_assign_secretary" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Nom d'utilisateur *</label>
                        <input type="text" name="username" placeholder="ex: sec_mariem" required data-validate-type="username">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Nom complet *</label>
                        <input type="text" name="full_name" placeholder="Ex: Mariem Ben Othman" required data-validate-minlen="3">
                        <small class="field-error"></small>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" placeholder="sec@cabinet.tn" required data-validate-type="email">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Téléphone (8 chiffres)</label>
                        <input type="tel" name="phone" placeholder="71234568" data-validate-type="phone_optional">
                        <small class="field-error"></small>
                    </div>
                </div>
                <div class="form-group">
                    <label>Mot de passe initial (min. 8 car.) *</label>
                    <input type="password" name="password" required data-validate-minlen="8">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Créer &amp; Assigner</button>
            </form>
        </section>
    </div>
<?php endif; ?>
