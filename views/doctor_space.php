<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
/** @var AppointmentModel[] $appointments */
/** @var UserModel[] $secretaries */
/** @var ClinicOfferModel[] $secretaryOffers */
/** @var CandidatureModel[] $secretaryCandidatures */
$appointments = $appointments ?? [];
$secretaries = $secretaries ?? [];
$cabinetFiches = $cabinetFiches ?? [];
$ficheSearch = (string) ($ficheSearch ?? '');
$selectedFicheId = (int) ($selectedFicheId ?? 0);
$secretaryOffers = $secretaryOffers ?? [];
$secretaryCandidatures = $secretaryCandidatures ?? [];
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

// Trouver la fiche sélectionnée (pour affichage maître-détail propre)
$selectedFiche = null;
foreach ($cabinetFiches as $f) {
    if ((int) $f['id'] === $selectedFicheId) {
        $selectedFiche = $f;
        break;
    }
}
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
    <a href="index.php?action=doctor_profile&id=<?= $doctor->getId() ?>" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-id-card" aria-hidden="true"></i> Mon profil public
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

<!-- SOUS-ONGLETS DU CABINET (UNIQUE NAVIGATION INTERNE) -->
<div class="cabinet-tabs mb-24" role="tablist">
    <a href="index.php?action=doctor_space&tab=agenda" class="btn <?= $doctorTab === 'agenda' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Mon Agenda (<?= $countTotal ?>)
    </a>
    <a href="index.php?action=doctor_space&tab=fiches" class="btn <?= $doctorTab === 'fiches' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-folder-medical" aria-hidden="true"></i> Fiches Patients (<?= count($cabinetFiches) ?>)
    </a>
    <a href="index.php?action=doctor_space&tab=secretary" class="btn <?= $doctorTab === 'secretary' ? 'btn-primary' : 'btn-outline' ?>">
        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Ma Secrétaire (<?= count($secretaries) ?>)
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
    <!-- VUE MAITRE-DETAIL : RECHERCHE & LISTE COMPACTE A GAUCHE, FICHE COMPLETE A DROITE -->
    <div class="fiche-master-detail mb-24">
        <aside class="card">
            <h2 style="margin-bottom:0.75rem;">Rechercher un patient</h2>
            <form method="GET" action="index.php" class="inline-form mb-16" style="width:100%;">
                <input type="hidden" name="action" value="doctor_space">
                <input type="hidden" name="tab" value="fiches">
                <input type="text" name="fq" value="<?= $e($ficheSearch) ?>" placeholder="Nom, tél ou email..." style="flex:1;">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
            </form>

            <?php if (empty($cabinetFiches)): ?>
                <p class="muted" style="font-size:0.88rem;">Aucune fiche trouvée.</p>
            <?php else: ?>
                <div class="fiche-name-list">
                    <?php foreach ($cabinetFiches as $f): ?>
                        <?php $isSel = ((int) $f['id'] === $selectedFicheId); ?>
                        <a href="index.php?action=doctor_space&tab=fiches&fiche_id=<?= (int) $f['id'] ?><?= $ficheSearch !== '' ? '&fq=' . urlencode($ficheSearch) : '' ?>"
                           class="fiche-list-item <?= $isSel ? 'is-selected' : '' ?>">
                            <div>
                                <strong><?= $e($f['patient_name']) ?></strong><br>
                                <small class="muted"><?= $e($f['patient_phone'] ?: $f['patient_email']) ?></small>
                            </div>
                            <i class="fa-solid fa-chevron-right" aria-hidden="true" style="font-size:0.75rem;"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid var(--border);margin:1rem 0;">
            <details>
                <summary style="cursor:pointer;font-weight:600;color:var(--primary);font-size:0.88rem;">+ Ouvrir une nouvelle fiche</summary>
                <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack mt-16" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <div class="form-group">
                        <label>Patient *</label>
                        <select name="patient_id" required>
                            <option value="">— Choisir un patient —</option>
                            <?php foreach ($patientsList as $pat): ?>
                                <option value="<?= (int) $pat['id'] ?>"><?= $e($pat['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Statut CNAM (vérifié)</label>
                        <input type="text" name="cnam_status" placeholder="Ex: Carnet Jaune vérifié">
                    </div>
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
                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                </form>
            </details>
        </aside>

        <section class="card">
            <?php if ($selectedFiche === null): ?>
                <div style="text-align:center;padding:2.5rem 1rem;" class="muted">
                    <i class="fa-solid fa-folder-open" style="font-size:2rem;margin-bottom:0.75rem;display:block;" aria-hidden="true"></i>
                    <strong>Sélectionnez un patient à gauche</strong>
                    <p style="margin:0.35rem 0 0;font-size:0.88rem;">Cliquez sur le nom d'un patient pour consulter sa fiche complète et rédiger une ordonnance.</p>
                </div>
            <?php else: ?>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem;padding-bottom:0.75rem;border-bottom:1px solid var(--border);">
                    <div>
                        <h2 style="margin:0 0 0.25rem;"><?= $e($selectedFiche['patient_name']) ?></h2>
                        <small class="muted">
                            <?= $e($selectedFiche['patient_phone'] ?: '—') ?> &bull;
                            <?= $e($selectedFiche['patient_email']) ?> &bull;
                            <?= $e($selectedFiche['patient_gov']) ?>
                        </small>
                    </div>
                    <span class="badge badge-info"><?= $e($selectedFiche['cnam_status']) ?></span>
                </div>

                <div style="display:flex;gap:0.5rem;align-items:flex-start;flex-wrap:wrap;margin-bottom:1rem;">
                    <details>
                        <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier la fiche</summary>
                        <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack mt-16" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                            <input type="hidden" name="patient_id" value="<?= (int) $selectedFiche['patient_id'] ?>">
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Statut CNAM</label>
                                    <input type="text" name="cnam_status" value="<?= $e($selectedFiche['cnam_status']) ?>">
                                </div>
                                <div class="form-group">
                                    <label>Groupe sanguin</label>
                                    <select name="blood_group">
                                        <?php foreach ($bloodGroups as $bg): ?>
                                            <option value="<?= $e($bg) ?>" <?= $selectedFiche['blood_group'] === $bg ? 'selected' : '' ?>><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Allergies</label>
                                    <input type="text" name="allergies" value="<?= $e($selectedFiche['allergies']) ?>">
                                </div>
                                <div class="form-group">
                                    <label>Antécédents</label>
                                    <input type="text" name="chronic_conditions" value="<?= $e($selectedFiche['chronic_conditions']) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Notes administratives</label>
                                <input type="text" name="admin_notes" value="<?= $e($selectedFiche['admin_notes']) ?>">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer la fiche</button>
                        </form>
                    </details>
                    <form method="POST" action="index.php?action=doctor_delete_fiche" class="inline-form" data-confirm="Supprimer définitivement cette fiche patient et ses ordonnances ?">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                        <input type="hidden" name="fiche_id" value="<?= (int) $selectedFiche['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer la fiche</button>
                    </form>
                </div>

                <div class="grid-3 mb-16" style="font-size:0.88rem;">
                    <div class="history-item"><strong>Groupe sanguin</strong><br><?= $e($selectedFiche['blood_group'] ?: 'Non renseigné') ?></div>
                    <div class="history-item"><strong>Allergies</strong><br><?= $e($selectedFiche['allergies'] ?: 'Aucune') ?></div>
                    <div class="history-item"><strong>Antécédents</strong><br><?= $e($selectedFiche['chronic_conditions'] ?: 'Aucun') ?></div>
                </div>

                <?php if (!empty($selectedFiche['admin_notes'])): ?>
                    <p class="muted" style="font-size:0.86rem;margin-bottom:1rem;"><strong>Notes d'accueil (Secrétaire) :</strong> <?= $e($selectedFiche['admin_notes']) ?></p>
                <?php endif; ?>

                <h3 style="margin-bottom:0.5rem;">Historique des consultations &amp; ordonnances</h3>
                <?php if (empty($selectedFiche['entries'])): ?>
                    <p class="muted" style="font-size:0.88rem;">Aucune ordonnance enregistrée pour ce patient.</p>
                <?php else: ?>
                    <div class="form-stack mb-24">
                        <?php foreach ($selectedFiche['entries'] as $en): ?>
                            <div class="history-item">
                                <div style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                                    <span class="badge badge-success"><?= $e($en['visit_date']) ?></span>
                                    <small class="muted"><?= $e($en['vitals']) ?></small>
                                </div>
                                <div style="margin-top:0.35rem;"><strong>Diagnostic :</strong> <?= $e($en['diagnosis']) ?></div>
                                <div style="margin-top:0.25rem;white-space:pre-line;"><strong>Ordonnance :</strong><br><?= $e($en['ordonnance']) ?></div>
                                <div style="display:flex;gap:0.5rem;align-items:flex-start;flex-wrap:wrap;margin-top:0.6rem;">
                                    <details>
                                        <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                        <form method="POST" action="index.php?action=doctor_update_ordonnance" class="form-stack mt-16" data-validate="true" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="entry_id" value="<?= (int) $en['id'] ?>">
                                            <div class="form-row-2">
                                                <div class="form-group">
                                                    <label>Date consultation</label>
                                                    <input type="date" name="visit_date" value="<?= $e($en['visit_date']) ?>" required>
                                                </div>
                                                <div class="form-group">
                                                    <label>Constantes</label>
                                                    <input type="text" name="vitals" value="<?= $e($en['vitals']) ?>">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>Diagnostic *</label>
                                                <input type="text" name="diagnosis" value="<?= $e($en['diagnosis']) ?>" required data-validate-minlen="3">
                                                <small class="field-error"></small>
                                            </div>
                                            <div class="form-group">
                                                <label>Ordonnance *</label>
                                                <textarea name="ordonnance" rows="2" required data-validate-minlen="3"><?= $e($en['ordonnance']) ?></textarea>
                                                <small class="field-error"></small>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="index.php?action=doctor_delete_ordonnance" class="inline-form" data-confirm="Supprimer cette ordonnance ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="entry_id" value="<?= (int) $en['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
                <h3>Rédiger une nouvelle ordonnance</h3>
                <form method="POST" action="index.php?action=doctor_add_ordonnance" class="form-stack" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="fiche_id" value="<?= (int) $selectedFiche['id'] ?>">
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
                        <textarea name="ordonnance" rows="3" placeholder="Médicaments, posologie, examens à faire..." required data-validate-minlen="3"></textarea>
                        <small class="field-error"></small>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Enregistrer l'ordonnance</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </div>

<?php elseif ($doctorTab === 'secretary'): ?>
    <div class="grid-2 mb-24">
        <!-- GAUCHE : SECRETAIRE ACTUELLE + RATTACHEMENT PAR EMAIL -->
        <section class="card">
            <h2><i class="fa-solid fa-user-tie" aria-hidden="true"></i> Ma Secrétaire Actuelle</h2>
            <?php if (empty($secretaries)): ?>
                <p class="muted">Aucune secrétaire rattachée à votre cabinet pour le moment.</p>
            <?php else: ?>
                <ul class="history-list mb-16">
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

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">

            <h3>Connecter une secrétaire déjà inscrite</h3>
            <p class="muted" style="margin-top:0;font-size:0.85rem;">
                Si vous avez déjà engagé votre secrétaire et qu'elle possède un compte Rendezvouya, saisissez son email pour la relier à votre cabinet.
            </p>
            <form method="POST" action="index.php?action=doctor_link_secretary" class="form-stack mb-16" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label for="link_sec_email">Email de la secrétaire *</label>
                    <input type="email" id="link_sec_email" name="secretary_email" placeholder="secretaire@email.tn" required data-validate-type="email">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Rattacher à mon cabinet</button>
            </form>

            <details>
                <summary style="cursor:pointer;font-size:0.86rem;font-weight:600;color:var(--text-muted);">Ou créer un compte directement pour ma secrétaire</summary>
                <form method="POST" action="index.php?action=doctor_assign_secretary" class="form-stack mt-16" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Nom d'utilisateur *</label>
                            <input type="text" name="username" placeholder="ex: sec_mariem" required data-validate-type="username">
                            <small class="field-error"></small>
                        </div>
                        <div class="form-group">
                            <label>Nom complet *</label>
                            <input type="text" name="full_name" placeholder="Mariem Ben Othman" required data-validate-minlen="3">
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
                            <label>Téléphone</label>
                            <input type="tel" name="phone" placeholder="71234568" data-validate-type="phone_optional">
                            <small class="field-error"></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Mot de passe initial (min. 8 car.) *</label>
                        <input type="password" name="password" required data-validate-minlen="8">
                        <small class="field-error"></small>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="align-self:flex-start;">Créer &amp; Assigner</button>
                </form>
            </details>
        </section>

        <!-- DROITE : RECRUTER UNE SECRETAIRE (OFFRE + CANDIDATURES) -->
        <section class="card">
            <h2><i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Recruter une Secrétaire Médicale</h2>
            <p class="muted" style="margin-top:0;font-size:0.85rem;">
                Publiez une offre de recrutement pour votre cabinet (visible dans la page <strong>Offres</strong>) et recrutez en 1 clic parmi les candidatures reçues.
            </p>
            <form method="POST" action="index.php?action=doctor_secretary_offer_create" class="form-stack mb-24" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label>Intitulé du poste *</label>
                    <input type="text" name="title" value="Secrétaire Médicale — <?= $e($doctor->getSpecialty()) ?>" required data-validate-minlen="4">
                    <small class="field-error"></small>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Contrat</label>
                        <input type="text" name="contract_type" value="CDI Temps Plein">
                    </div>
                    <div class="form-group">
                        <label>Salaire proposé</label>
                        <input type="text" name="salary_range" placeholder="Ex: 900 - 1 200 TND">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description du poste *</label>
                    <textarea name="description" rows="2" placeholder="Accueil patients, gestion agenda, vérification carnets CNAM..." required data-validate-minlen="10"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Publier l'offre de recrutement</button>
            </form>

            <h3>Candidatures reçues (<?= count($secretaryCandidatures) ?>)</h3>
            <?php if (empty($secretaryCandidatures)): ?>
                <p class="muted" style="font-size:0.86rem;">Aucune candidature reçue pour vos offres de secrétariat pour le moment.</p>
            <?php else: ?>
                <ul class="history-list">
                    <?php foreach ($secretaryCandidatures as $cand): ?>
                        <li class="history-item">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                                <strong><?= $e($cand->getApplicantName()) ?></strong>
                                <span class="badge"><?= $e($cand->getStatus()) ?></span>
                            </div>
                            <small class="muted"><?= $e($cand->getApplicantEmail()) ?> &bull; <?= $e($cand->getApplicantPhone()) ?> &bull; <?= $cand->getExperienceYears() ?> ans d'exp.</small>
                            <p style="margin:0.35rem 0 0.5rem;font-size:0.84rem;"><?= $e($cand->getMotivation()) ?></p>
                            <?php if ($cand->getStatus() !== 'accepted'): ?>
                                <form method="POST" action="index.php?action=doctor_hire_secretary">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Recruter &amp; Rattacher au cabinet</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
