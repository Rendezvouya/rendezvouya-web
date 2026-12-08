<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$stats = $stats ?? ['total_users' => 0, 'admins' => 0, 'doctors' => 0, 'patients' => 0, 'clinics' => 0, 'appointments' => 0, 'orders' => 0];
/** @var UserModel[] $users */
$users = $users ?? [];
/** @var AppointmentModel[] $appointments */
$appointments = $appointments ?? [];
/** @var ClinicOfferModel[] $offers */
$offers = $offers ?? [];
/** @var CandidatureModel[] $candidatures */
$candidatures = $candidatures ?? [];
/** @var ProductModel[] $products */
$products = $products ?? [];
/** @var OrderModel[] $orders */
$orders = $orders ?? [];
/** @var PatientFicheModel[] $fiches */
$fiches = $fiches ?? [];
/** @var FicheEntryModel[] $ficheEntries */
$ficheEntries = $ficheEntries ?? [];
$categories = $categories ?? [];
$bloodGroups = $bloodGroups ?? ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$govs = $governorates ?? ['Tunis', 'Sfax', 'Sousse', 'Monastir', 'Ariana'];
$activeTab = $activeTab ?? 'users';
$search = $search ?? '';
$roleFilter = $roleFilter ?? '';
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>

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

<!-- KPIs -->
<section class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Utilisateurs</span>
        <strong class="kpi-value"><?= (int) $stats['total_users'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Médecins</span>
        <strong class="kpi-value"><?= (int) $stats['doctors'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Patients &amp; Cliniques</span>
        <strong class="kpi-value"><?= (int) $stats['patients'] + (int) $stats['clinics'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Rendez-vous</span>
        <strong class="kpi-value"><?= (int) $stats['appointments'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Commandes</span>
        <strong class="kpi-value"><?= (int) $stats['orders'] ?></strong>
    </div>
</section>

<?php if ($activeTab === 'users'): ?>
    <!-- Formulaire Création Utilisateur -->
    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Ajouter un utilisateur</h2>
        </div>
        <form method="POST" action="index.php?action=admin_user_create" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label>Nom d'utilisateur *</label>
                <input type="text" name="username" placeholder="ex: amine_benali" required data-validate-type="username">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" id="create_full_name" name="full_name" placeholder="ex: Amine Ben Ali" required data-validate-minlen="3">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" placeholder="sami@rendezvouya.tn" required data-validate-type="email">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Mot de passe (8+ car.) *</label>
                <input type="password" name="password" required data-validate-minlen="8">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Rôle *</label>
                <select id="create_role" name="role">
                    <option value="user">Patient (user)</option>
                    <option value="doctor">Médecin (doctor)</option>
                    <option value="secretary">Secrétaire (secretary)</option>
                    <option value="clinic">Clinique (clinic)</option>
                    <option value="admin">Admin (admin)</option>
                </select>
            </div>
            <div class="form-group js-create-doctor-field is-hidden">
                <label>Titre (Médecin)</label>
                <select name="doctor_title" disabled>
                    <option value="Dr.">Dr. (Docteur)</option>
                    <option value="Pr.">Pr. (Professeur)</option>
                </select>
            </div>
            <div class="form-group js-create-doctor-field is-hidden">
                <label>Spécialité (Médecin)</label>
                <input type="text" name="specialty" placeholder="Cardiologie, Pédiatrie..." disabled>
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group js-create-doctor-field is-hidden">
                <label>Tarif (TND)</label>
                <input type="number" name="consultation_fee" step="0.5" min="0" value="50" disabled>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Créer l'utilisateur</button>
            </div>
        </form>
    </section>

    <!-- Panneau Modification Utilisateur (masqué par défaut) -->
    <section id="edit-user-panel" class="admin-card mb-20 is-hidden">
        <div class="admin-card-header">
            <h2>Modifier l'utilisateur <span id="edit-user-badge" class="badge badge-info"></span></h2>
            <button type="button" id="close-edit-panel" class="btn btn-outline btn-sm">Fermer</button>
        </div>
        <form method="POST" action="index.php?action=admin_user_update" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="user_id" id="edit_user_id">

            <div class="form-group">
                <label>Nom d'utilisateur *</label>
                <input type="text" id="edit_username" name="username" required data-validate-type="username">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" id="edit_full_name" name="full_name" required data-validate-minlen="3">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" id="edit_email" name="email" required data-validate-type="email">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Rôle *</label>
                <select id="edit_role" name="role">
                    <option value="user">Patient (user)</option>
                    <option value="doctor">Médecin (doctor)</option>
                    <option value="secretary">Secrétaire (secretary)</option>
                    <option value="clinic">Clinique (clinic)</option>
                    <option value="admin">Admin (admin)</option>
                </select>
            </div>
            <div class="form-group js-edit-doctor-field is-hidden">
                <label>Titre (Médecin)</label>
                <select id="edit_doctor_title" name="doctor_title">
                    <option value="Dr.">Dr. (Docteur)</option>
                    <option value="Pr.">Pr. (Professeur)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" id="edit_phone" name="phone">
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select id="edit_governorate" name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group js-edit-doctor-field is-hidden">
                <label>Spécialité</label>
                <input type="text" id="edit_specialty" name="specialty">
            </div>
            <div class="form-group js-edit-doctor-field is-hidden">
                <label>Tarif (TND)</label>
                <input type="number" id="edit_fee" name="consultation_fee" step="0.5" min="0">
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe (optionnel)</label>
                <input type="password" name="new_password" placeholder="Laisser vide si inchangé">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </section>

    <!-- Fiche Détaillée Utilisateur (Read CRUD) -->
    <?php if (!empty($selectedUserDetail)): ?>
        <?php
        /** @var UserModel $detailUser */
        $detailUser = $selectedUserDetail['user'];
        $detailCerts = $selectedUserDetail['certificates'] ?? [];
        $detailEmp = $selectedUserDetail['employerDoctor'] ?? null;
        $detailRdvs = $selectedUserDetail['patientAppointments'] ?? [];
        $detailCands = $selectedUserDetail['candidatures'] ?? [];
        $detailFiches = $selectedUserDetail['patientFiches'] ?? [];
        ?>
        <section class="admin-card mb-20" style="border-left: 4px solid var(--primary, #dc2626);">
            <div class="admin-card-header">
                <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                    <h2 style="margin:0;">Profil &amp; Dossier : <?= $e($detailUser->getDisplayName()) ?></h2>
                    <span class="badge badge-info"><?= strtoupper($e($detailUser->getRole())) ?></span>
                    <span class="muted">@<?= $e($detailUser->getUsername()) ?> &bull; #<?= $detailUser->getId() ?></span>
                </div>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <?php if ($detailUser->getRole() === 'doctor'): ?>
                        <a href="index.php?action=doctor_profile&id=<?= $detailUser->getId() ?>" target="_blank" class="btn btn-outline btn-sm">Voir profil public</a>
                    <?php endif; ?>
                    <a href="index.php?action=admin_space&tab=users<?= $search !== '' ? '&q=' . urlencode($search) : '' ?><?= $roleFilter !== '' ? '&role_filter=' . urlencode($roleFilter) : '' ?>" class="btn btn-outline btn-sm">Fermer</a>
                </div>
            </div>

            <div class="admin-form-grid" style="margin-bottom:1rem;">
                <div><strong>Email :</strong><br><?= $e($detailUser->getEmail()) ?></div>
                <div><strong>Téléphone :</strong><br><?= $e($detailUser->getPhone() ?: 'Non renseigné') ?></div>
                <div><strong>Gouvernorat :</strong><br><?= $e($detailUser->getGovernorate() ?: '—') ?></div>
                <div><strong>Membre depuis :</strong><br><?= $e($detailUser->getCreatedAt() ?: '—') ?></div>
                <?php if ($detailUser->getRole() === 'doctor'): ?>
                    <div><strong>Spécialité :</strong><br><?= $e($detailUser->getSpecialty() ?: 'Médecine Générale') ?></div>
                    <div><strong>Tarif CNOM :</strong><br><?= number_format($detailUser->getConsultationFee(), 0) ?> TND (<?= $e($detailUser->getCnamMode()) ?>)</div>
                    <div><strong>Adresse cabinet :</strong><br><?= $e($detailUser->getAddress() ?: 'Non renseignée') ?></div>
                    <div><strong>Activité cabinet :</strong><br><?= (int) ($selectedUserDetail['doctorRdvCount'] ?? 0) ?> RDV &bull; <?= (int) ($selectedUserDetail['doctorFicheCount'] ?? 0) ?> fiches patients</div>
                <?php elseif ($detailUser->getRole() === 'secretary'): ?>
                    <div>
                        <strong>Médecin employeur :</strong><br>
                        <?= $detailEmp ? $e(trim(($detailEmp['doctor_title'] ?: 'Dr.') . ' ' . $detailEmp['full_name']) . ' (' . $detailEmp['specialty'] . ')') : 'Non rattachée' ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($detailUser->getBio() !== ''): ?>
                <div style="margin-bottom:1rem;">
                    <strong>Bio / Présentation :</strong>
                    <p class="muted" style="margin:0.25rem 0 0;"><?= nl2br($e($detailUser->getBio())) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($detailUser->getRole() === 'doctor'): ?>
                <div style="margin-bottom:1rem;">
                    <strong>Diplômes &amp; Certificats (<?= count($detailCerts) ?>) :</strong>
                    <?php if (empty($detailCerts)): ?>
                        <p class="muted" style="margin:0.25rem 0 0;">Aucun diplôme enregistré.</p>
                    <?php else: ?>
                        <ul style="margin:0.4rem 0 0;padding-left:1.25rem;">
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
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($detailFiches)): ?>
                <div style="margin-bottom:1rem;">
                    <strong>Fiches Médicales (<?= count($detailFiches) ?>) :</strong>
                    <ul style="margin:0.4rem 0 0;padding-left:1.25rem;">
                        <?php foreach ($detailFiches as $f): ?>
                            <li>
                                Cabinet <strong><?= $e($f['doctor_name']) ?></strong> — CNAM : <?= $e($f['cnam_status'] ?: 'Non vérifié') ?>
                                <?= $f['blood_group'] ? ' &bull; Groupe : ' . $e($f['blood_group']) : '' ?>
                                <?= $f['allergies'] ? ' &bull; Allergies : ' . $e($f['allergies']) : '' ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($detailCands)): ?>
                <div style="margin-bottom:1rem;">
                    <strong>Candidatures / CV envoyés (<?= count($detailCands) ?>) :</strong>
                    <ul style="margin:0.4rem 0 0;padding-left:1.25rem;">
                        <?php foreach ($detailCands as $c): ?>
                            <li>
                                <strong><?= $e($c['offer_title']) ?></strong> (<?= $e($c['clinic_name']) ?> — <?= $e($c['governorate']) ?>)
                                &bull; <?= (int) $c['experience_years'] ?> ans d'exp.
                                &bull; <span class="badge badge-info"><?= $e($c['status']) ?></span>
                                <br><small class="muted">Motivation / CV : <?= $e($c['motivation']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div>
                <strong>Rendez-vous pris (<?= count($detailRdvs) ?>) :</strong>
                <?php if (empty($detailRdvs)): ?>
                    <p class="muted" style="margin:0.25rem 0 0;">Aucun rendez-vous enregistré.</p>
                <?php else: ?>
                    <ul style="margin:0.4rem 0 0;padding-left:1.25rem;">
                        <?php foreach ($detailRdvs as $r): ?>
                            <li>
                                <?= $e($r['appointment_date']) ?> à <?= $e($r['appointment_time']) ?> — <strong><?= $e($r['doctor_name']) ?></strong> (<?= $e($r['specialty']) ?>)
                                — <?= $e($r['visit_reason']) ?> <span class="badge badge-info"><?= $e($r['status']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Liste des Utilisateurs -->
    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
            <form method="GET" action="index.php" class="inline-form" style="flex-wrap:wrap;">
                <input type="hidden" name="action" value="admin_space">
                <input type="hidden" name="tab" value="users">
                <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Rechercher..." style="width:200px;">
                <select name="role_filter" style="width:auto;">
                    <option value="">Tous les rôles</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="doctor" <?= $roleFilter === 'doctor' ? 'selected' : '' ?>>Médecin</option>
                    <option value="secretary" <?= $roleFilter === 'secretary' ? 'selected' : '' ?>>Secrétaire</option>
                    <option value="clinic" <?= $roleFilter === 'clinic' ? 'selected' : '' ?>>Clinique</option>
                    <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>Patient</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Filtrer</button>
            </form>
        </div>

        <div tabindex="0" role="region" aria-label="Tableau des utilisateurs" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Email &amp; Tél</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">Spécialité / Ville</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td data-label="ID">#<?= $u->getId() ?></td>
                            <th scope="row">
                                <a href="index.php?action=admin_space&tab=users&view_user=<?= $u->getId() ?>" style="color:inherit;text-decoration:underline;"><?= $e($u->getDisplayName()) ?></a><br>
                                <small class="muted">@<?= $e($u->getUsername()) ?></small>
                            </th>
                            <td data-label="Contact"><?= $e($u->getEmail()) ?><br><small class="muted"><?= $e($u->getPhone() ?: '—') ?></small></td>
                            <td data-label="Rôle"><span class="badge badge-info"><?= strtoupper($e($u->getRole())) ?></span></td>
                            <td data-label="Détails">
                                <?= $e($u->getSpecialty() ?: '—') ?><br>
                                <small class="muted"><?= $e($u->getGovernorate()) ?></small>
                            </td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:nowrap;white-space:nowrap;">
                                    <a href="index.php?action=admin_space&tab=users&view_user=<?= $u->getId() ?>" class="btn btn-primary btn-sm">
                                        Voir
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm js-edit-user"
                                        data-id="<?= $u->getId() ?>"
                                        data-username="<?= $e($u->getUsername()) ?>"
                                        data-fullname="<?= $e($u->getFullName()) ?>"
                                        data-email="<?= $e($u->getEmail()) ?>"
                                        data-role="<?= $e($u->getRole()) ?>"
                                        data-doctortitle="<?= $e($u->getDoctorTitle() ?: 'Dr.') ?>"
                                        data-phone="<?= $e($u->getPhone()) ?>"
                                        data-governorate="<?= $e($u->getGovernorate()) ?>"
                                        data-specialty="<?= $e($u->getSpecialty()) ?>"
                                        data-fee="<?= $e((string) $u->getConsultationFee()) ?>"
                                    >
                                        Modifier
                                    </button>
                                    <?php if ($u->getId() !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                        <form method="POST" action="index.php?action=admin_user_delete" class="inline-form" data-confirm="Supprimer définitivement cet utilisateur ?">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="user_id" value="<?= $u->getId() ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'rdv'): ?>
    <?php
    $patientsList = $patientsList ?? [];
    $doctorsList = $doctorsList ?? [];
    ?>
    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Ajouter un rendez-vous</h2>
        </div>
        <form method="POST" action="index.php?action=admin_rdv_create" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label>Type de patient *</label>
                <select id="rdv_patient_type">
                    <option value="person">Patient normal</option>
                    <option value="doctor">Médecin (en tant que patient)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="rdv_patient_select">Patient *</label>
                <input type="search" id="rdv_patient_search" placeholder="Rechercher par nom..." autocomplete="off" style="margin-bottom:0.35rem;">
                <select id="rdv_patient_select" name="patient_id" required>
                    <option value="">— Choisir un patient —</option>
                    <?php foreach ($patientsList as $pat): ?>
                        <?php
                        $isDocPat = ($pat['role'] ?? '') === 'doctor';
                        $patLabel = (string) $pat['full_name'];
                        if ($isDocPat) {
                            $patLabel = trim(((string) ($pat['doctor_title'] ?: 'Dr.')) . ' ' . $patLabel);
                        } elseif (($pat['role'] ?? '') === 'secretary') {
                            $patLabel .= ' (Secrétaire)';
                        }
                        ?>
                        <option value="<?= (int) $pat['id'] ?>" data-ptype="<?= $isDocPat ? 'doctor' : 'person' ?>"><?= $e($patLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="rdv_doctor_select">Médecin *</label>
                <input type="search" id="rdv_doctor_search" placeholder="Rechercher un médecin / spécialité..." autocomplete="off" style="margin-bottom:0.35rem;">
                <select id="rdv_doctor_select" name="doctor_id" required>
                    <option value="">— Choisir un médecin —</option>
                    <?php foreach ($doctorsList as $doc): ?>
                        <option value="<?= (int) $doc['id'] ?>"><?= $e(trim(($doc['doctor_title'] ?? '') . ' ' . $doc['full_name'])) ?> (<?= $e($doc['specialty']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="rdv_date_input">Date *</label>
                <input type="date" id="rdv_date_input" name="appointment_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required data-validate-type="future_date">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="rdv_time_select">Heure (24h) * <span id="rdv_slot_duration" class="badge badge-info is-hidden"></span></label>
                <select id="rdv_time_select" name="appointment_time" required>
                    <option value="">— Choisir d'abord un médecin —</option>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Motif *</label>
                <input type="text" name="visit_reason" placeholder="Ex: Consultation générale" required data-validate-minlen="3">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="status">
                    <option value="confirmed">confirmed</option>
                    <option value="pending">pending</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Créer le RDV</button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Gestion des Rendez-vous</h2>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des rendez-vous" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient</th>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date &amp; Heure</th>
                        <th scope="col">Motif</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <th scope="row"><?= $e($rdv->getPatientName()) ?></th>
                            <td data-label="Médecin"><?= $e($rdv->getDoctorName()) ?><br><small class="muted"><?= $e($rdv->getDoctorSpecialty()) ?></small></td>
                            <td data-label="Date"><?= $e($rdv->getAppointmentDate()) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                            <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                            <td data-label="Statut"><span class="badge"><?= $e($rdv->getStatus()) ?></span></td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:wrap;">
                                    <form method="POST" action="index.php?action=admin_rdv_status" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="confirmed" <?= $rdv->getStatus() === 'confirmed' ? 'selected' : '' ?>>confirmed</option>
                                            <option value="pending" <?= $rdv->getStatus() === 'pending' ? 'selected' : '' ?>>pending</option>
                                            <option value="completed" <?= $rdv->getStatus() === 'completed' ? 'selected' : '' ?>>completed</option>
                                            <option value="cancelled" <?= $rdv->getStatus() === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">OK</button>
                                    </form>
                                    <form method="POST" action="index.php?action=admin_rdv_delete" class="inline-form" data-confirm="Supprimer ce rendez-vous ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'clinics'): ?>
    <?php $applicantsList = $applicantsList ?? []; ?>
    <div class="grid-2 mb-20">
        <section class="admin-card">
            <div class="admin-card-header">
                <h2>Publier une offre clinique</h2>
            </div>
            <form method="POST" action="index.php?action=admin_offer_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Nom de la clinique *</label>
                        <input type="text" name="clinic_name" required data-validate-minlen="3">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Intitulé du poste *</label>
                        <input type="text" name="title" required data-validate-minlen="4">
                        <small class="field-error"></small>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Spécialité *</label>
                        <input type="text" name="specialty" required data-validate-minlen="2">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Gouvernorat</label>
                        <select name="governorate">
                            <?php foreach ($govs as $gov): ?>
                                <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Contrat</label>
                        <input type="text" name="contract_type" value="CDI">
                    </div>
                    <div class="form-group">
                        <label>Salaire</label>
                        <input type="text" name="salary_range" placeholder="ex: 4 000 TND">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" rows="2" required data-validate-minlen="10"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Publier l'offre</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-header">
                <h2>Ajouter une candidature</h2>
            </div>
            <form method="POST" action="index.php?action=admin_candidature_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label>Offre clinique *</label>
                    <select name="offer_id" required>
                        <option value="">— Choisir une offre —</option>
                        <?php foreach ($offers as $off): ?>
                            <option value="<?= $off->getId() ?>"><?= $e($off->getTitle()) ?> (<?= $e($off->getClinicName()) ?> — <?= $e($off->getStatus()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Candidat *</label>
                    <select name="user_id" required>
                        <option value="">— Choisir un utilisateur —</option>
                        <?php foreach ($applicantsList as $app): ?>
                            <option value="<?= (int) $app['id'] ?>"><?= $e($app['full_name']) ?> (<?= $e($app['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error"></small>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Téléphone *</label>
                        <input type="tel" name="applicant_phone" placeholder="22345678" required data-validate-type="phone">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Expérience (ans) *</label>
                        <input type="number" name="experience_years" min="0" max="50" value="2" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Motivation (min. 15 car.) *</label>
                    <textarea name="motivation" rows="2" required data-validate-minlen="15"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer la candidature</button>
            </form>
        </section>
    </div>

    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Offres cliniques publiées (<?= count($offers) ?>)</h2>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des offres cliniques" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Poste &amp; Clinique</th>
                        <th scope="col">Spécialité &amp; Ville</th>
                        <th scope="col">Contrat / Salaire</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($offers as $off): ?>
                        <tr>
                            <th scope="row"><?= $e($off->getTitle()) ?><br><small class="muted"><?= $e($off->getClinicName()) ?></small></th>
                            <td data-label="Spécialité"><?= $e($off->getSpecialty()) ?><br><small class="muted"><?= $e($off->getGovernorate()) ?></small></td>
                            <td data-label="Contrat"><?= $e($off->getContractType()) ?><br><small class="muted"><?= $e($off->getSalaryRange() ?: '—') ?></small></td>
                            <td data-label="Statut"><span class="badge <?= $off->getStatus() === 'open' ? 'badge-success' : 'badge-danger' ?>"><?= $e($off->getStatus()) ?></span></td>
                            <td data-label="Actions">
                                <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-start;">
                                    <details>
                                        <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                        <form method="POST" action="index.php?action=admin_offer_update" class="form-stack mt-16" style="min-width:250px;" data-validate="true" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                            <div class="form-group">
                                                <label>Clinique *</label>
                                                <input type="text" name="clinic_name" value="<?= $e($off->getClinicName()) ?>" required data-validate-minlen="3">
                                                <small class="field-error"></small>
                                            </div>
                                            <div class="form-group">
                                                <label>Poste *</label>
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
                                                <label>Salaire</label>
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
                                    <form method="POST" action="index.php?action=admin_offer_delete" class="inline-form" data-confirm="Supprimer cette offre et ses candidatures ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Candidatures reçues (<?= count($candidatures) ?>)</h2>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des candidatures" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Candidat</th>
                        <th scope="col">Offre &amp; Clinique</th>
                        <th scope="col">Expérience</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Décision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidatures as $cand): ?>
                        <tr>
                            <th scope="row"><?= $e($cand->getApplicantName()) ?><br><small class="muted"><?= $e($cand->getApplicantEmail()) ?></small></th>
                            <td data-label="Offre"><?= $e($cand->getOfferTitle()) ?><br><small class="muted"><?= $e($cand->getClinicName()) ?></small></td>
                            <td data-label="Expérience"><?= $cand->getExperienceYears() ?> ans</td>
                            <td data-label="Statut"><span class="badge"><?= $e($cand->getStatus()) ?></span></td>
                            <td data-label="Décision">
                                <div class="inline-form" style="flex-wrap:wrap;gap:0.4rem;">
                                    <form method="POST" action="index.php?action=admin_candidature_status" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                        <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="pending" <?= $cand->getStatus() === 'pending' ? 'selected' : '' ?>>pending</option>
                                            <option value="accepted" <?= $cand->getStatus() === 'accepted' ? 'selected' : '' ?>>accepted</option>
                                            <option value="rejected" <?= $cand->getStatus() === 'rejected' ? 'selected' : '' ?>>rejected</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">Valider</button>
                                    </form>
                                    <form method="POST" action="index.php?action=admin_candidature_delete" class="inline-form" data-confirm="Supprimer cette candidature ?">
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
    </section>

<?php elseif ($activeTab === 'store'): ?>
    <div class="grid-2 mb-20">
        <section class="admin-card">
            <div class="admin-card-header"><h2>Nouvelle catégorie</h2></div>
            <form method="POST" action="index.php?action=admin_category_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label>Nom de la catégorie *</label>
                    <input type="text" name="name" required data-validate-minlen="3">
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description">
                </div>
                <button type="submit" class="btn btn-primary">Ajouter la catégorie</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-header"><h2>Nouveau produit</h2></div>
            <form method="POST" action="index.php?action=admin_product_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="name" required data-validate-minlen="3">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= $e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>SKU *</label>
                        <input type="text" name="sku" placeholder="STK-001" required data-validate-type="sku">
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Prix (TND) *</label>
                        <input type="number" name="price_tnd" step="0.5" min="1" required data-validate-type="positive_number">
                        <small class="field-error"></small>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Stock *</label>
                        <input type="number" name="stock" min="0" value="10" required>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <input type="text" name="description" required data-validate-minlen="5">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter le produit</button>
            </form>
        </section>
    </div>

    <section class="admin-card mb-20">
        <div class="admin-card-header"><h2>Catégories Produits (<?= count($categories) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des catégories" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Description</th>
                        <th scope="col">Produits</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <th scope="row"><?= $e($cat['name'] ?? '') ?></th>
                            <td data-label="Description"><?= $e($cat['description'] ?? '—') ?></td>
                            <td data-label="Produits"><span class="badge badge-info"><?= (int) ($cat['product_count'] ?? 0) ?></span></td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:wrap;gap:0.4rem;">
                                    <form method="POST" action="index.php?action=admin_category_update" class="inline-form" style="flex-wrap:wrap;gap:0.35rem;" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                        <input type="text" name="name" value="<?= $e($cat['name'] ?? '') ?>" style="width:160px;padding:0.3rem 0.45rem;font-size:0.82rem;" required data-validate-minlen="3">
                                        <input type="text" name="description" value="<?= $e($cat['description'] ?? '') ?>" placeholder="Description" style="width:180px;padding:0.3rem 0.45rem;font-size:0.82rem;">
                                        <button type="submit" class="btn btn-outline btn-sm">Modifier</button>
                                    </form>
                                    <form method="POST" action="index.php?action=admin_category_delete" class="inline-form" data-confirm="Supprimer cette catégorie et ses produits ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card mb-20">
        <div class="admin-card-header"><h2>Catalogue Produits (<?= count($products) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des produits" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Prix</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <th scope="row"><?= $e($prod->getName()) ?><br><small class="muted"><?= $e($prod->getSku()) ?></small></th>
                            <td data-label="Catégorie"><?= $e($prod->getCategoryName()) ?></td>
                            <td data-label="Prix"><?= number_format($prod->getPriceTnd(), 2) ?> TND</td>
                            <td data-label="Stock"><?= $prod->getStock() ?></td>
                            <td data-label="Action">
                                <div class="inline-form" style="flex-wrap:wrap;gap:0.4rem;">
                                    <form method="POST" action="index.php?action=admin_product_update" class="inline-form" style="flex-wrap:wrap;gap:0.35rem;" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                        <input type="number" name="price_tnd" value="<?= $e((string) $prod->getPriceTnd()) ?>" step="0.5" min="0.5" title="Prix (TND)" aria-label="Prix (TND)" style="width:82px;padding:0.3rem 0.45rem;font-size:0.82rem;" required data-validate-type="positive_number">
                                        <input type="number" name="stock" value="<?= $prod->getStock() ?>" min="0" title="Stock" aria-label="Stock" style="width:68px;padding:0.3rem 0.45rem;font-size:0.82rem;" required>
                                        <button type="submit" class="btn btn-outline btn-sm">Modifier</button>
                                    </form>
                                    <form method="POST" action="index.php?action=admin_product_delete" class="inline-form" data-confirm="Supprimer ce produit ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Commandes clients (<?= count($orders) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des commandes" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Articles</th>
                        <th scope="col">Total</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Mettre à jour</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <th scope="row"><?= $e($ord->getCustomerName()) ?><br><small class="muted"><?= $e($ord->getGovernorate()) ?></small></th>
                            <td data-label="Articles"><?= $e($ord->getItemsSummary()) ?></td>
                            <td data-label="Total"><strong><?= number_format($ord->getTotalTnd(), 2) ?> TND</strong></td>
                            <td data-label="Statut"><span class="badge"><?= $e($ord->getStatus()) ?></span></td>
                            <td data-label="Action">
                                <div class="inline-form" style="flex-wrap:wrap;gap:0.4rem;">
                                    <form method="POST" action="index.php?action=admin_order_status" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                        <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="paid" <?= $ord->getStatus() === 'paid' ? 'selected' : '' ?>>paid</option>
                                            <option value="pending" <?= $ord->getStatus() === 'pending' ? 'selected' : '' ?>>pending</option>
                                            <option value="shipped" <?= $ord->getStatus() === 'shipped' ? 'selected' : '' ?>>shipped</option>
                                            <option value="cancelled" <?= $ord->getStatus() === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">OK</button>
                                    </form>
                                    <form method="POST" action="index.php?action=admin_order_delete" class="inline-form" data-confirm="Supprimer cette commande ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'fiches'): ?>
    <?php
    $patientsList = $patientsList ?? [];
    $doctorsList = $doctorsList ?? [];
    ?>
    <div class="grid-2 mb-20">
        <section class="admin-card">
            <div class="admin-card-header"><h2>Nouvelle fiche patient</h2></div>
            <form method="POST" action="index.php?action=admin_fiche_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Médecin *</label>
                        <select name="doctor_id" required>
                            <option value="">— Choisir un médecin —</option>
                            <?php foreach ($doctorsList as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>"><?= $e(trim(($doc['doctor_title'] ?? '') . ' ' . $doc['full_name'])) ?> (<?= $e($doc['specialty']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Patient *</label>
                        <select name="patient_id" required>
                            <option value="">— Choisir un patient —</option>
                            <?php foreach ($patientsList as $pat): ?>
                                <option value="<?= (int) $pat['id'] ?>"><?= $e($pat['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Statut CNAM</label>
                        <input type="text" name="cnam_status" value="Non vérifié">
                    </div>
                    <div class="form-group">
                        <label>Groupe sanguin</label>
                        <select name="blood_group">
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $e($bg) ?>"><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Allergies</label>
                        <input type="text" name="allergies" placeholder="Ex: Pénicilline">
                    </div>
                    <div class="form-group">
                        <label>Antécédents</label>
                        <input type="text" name="chronic_conditions" placeholder="Ex: Asthme, Diabète">
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes administratives</label>
                    <input type="text" name="admin_notes" placeholder="Remarques dossier">
                </div>
                <button type="submit" class="btn btn-primary">Créer la fiche</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-header"><h2>Nouvelle ordonnance</h2></div>
            <form method="POST" action="index.php?action=admin_ordonnance_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label>Fiche patient *</label>
                    <select name="fiche_id" required>
                        <option value="">— Choisir une fiche —</option>
                        <?php foreach ($fiches as $f): ?>
                            <option value="<?= $f->getId() ?>">#<?= $f->getId() ?> — <?= $e($f->getPatientName()) ?> (<?= $e($f->getDoctorName()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error"></small>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Date visite *</label>
                        <input type="date" name="visit_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Constantes</label>
                        <input type="text" name="vitals" placeholder="Ex: TA 12/8, 70 kg">
                    </div>
                </div>
                <div class="form-group">
                    <label>Diagnostic *</label>
                    <input type="text" name="diagnosis" required data-validate-minlen="3">
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Ordonnance *</label>
                    <textarea name="ordonnance" rows="2" required data-validate-minlen="3"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter l'ordonnance</button>
            </form>
        </section>
    </div>

    <section class="admin-card mb-20">
        <div class="admin-card-header"><h2>Dossiers Patients (<?= count($fiches) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des fiches patients" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient &amp; Médecin</th>
                        <th scope="col">CNAM &amp; Sang</th>
                        <th scope="col">Allergies / Antécédents</th>
                        <th scope="col">Ordonnances</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fiches as $f): ?>
                        <tr>
                            <th scope="row"><?= $e($f->getPatientName()) ?><br><small class="muted"><?= $e($f->getDoctorName()) ?></small></th>
                            <td data-label="CNAM"><?= $e($f->getCnamStatus()) ?><br><small class="muted">Groupe : <?= $e($f->getBloodGroup() ?: '—') ?></small></td>
                            <td data-label="Allergies"><?= $e($f->getAllergies() ?: 'Aucune') ?><br><small class="muted"><?= $e($f->getChronicConditions() ?: '—') ?></small></td>
                            <td data-label="Ordonnances"><span class="badge badge-info"><?= $f->getEntryCount() ?></span></td>
                            <td data-label="Actions">
                                <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-start;">
                                    <details>
                                        <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                        <form method="POST" action="index.php?action=admin_fiche_update" class="form-stack mt-16" style="min-width:230px;" data-validate="true" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="fiche_id" value="<?= $f->getId() ?>">
                                            <div class="form-group">
                                                <label>CNAM</label>
                                                <input type="text" name="cnam_status" value="<?= $e($f->getCnamStatus()) ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Groupe sanguin</label>
                                                <select name="blood_group">
                                                    <?php foreach ($bloodGroups as $bg): ?>
                                                        <option value="<?= $e($bg) ?>" <?= $f->getBloodGroup() === $bg ? 'selected' : '' ?>><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>Allergies</label>
                                                <input type="text" name="allergies" value="<?= $e($f->getAllergies()) ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Antécédents</label>
                                                <input type="text" name="chronic_conditions" value="<?= $e($f->getChronicConditions()) ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Notes</label>
                                                <input type="text" name="admin_notes" value="<?= $e($f->getAdminNotes()) ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="index.php?action=admin_fiche_delete" class="inline-form" data-confirm="Supprimer cette fiche et ses ordonnances ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="fiche_id" value="<?= $f->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header"><h2>Ordonnances &amp; Consultations (<?= count($ficheEntries) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des ordonnances" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient &amp; Médecin</th>
                        <th scope="col">Date &amp; Constantes</th>
                        <th scope="col">Diagnostic</th>
                        <th scope="col">Ordonnance</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ficheEntries as $en): ?>
                        <tr>
                            <th scope="row"><?= $e($en->getPatientName()) ?><br><small class="muted"><?= $e($en->getDoctorName()) ?></small></th>
                            <td data-label="Date"><?= $e($en->getVisitDate()) ?><br><small class="muted"><?= $e($en->getVitals() ?: '—') ?></small></td>
                            <td data-label="Diagnostic"><?= $e($en->getDiagnosis()) ?></td>
                            <td data-label="Ordonnance"><?= $e($en->getOrdonnance()) ?></td>
                            <td data-label="Actions">
                                <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-start;">
                                    <details>
                                        <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier</summary>
                                        <form method="POST" action="index.php?action=admin_ordonnance_update" class="form-stack mt-16" style="min-width:230px;" data-validate="true" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="entry_id" value="<?= $en->getId() ?>">
                                            <div class="form-group">
                                                <label>Date *</label>
                                                <input type="date" name="visit_date" value="<?= $e($en->getVisitDate()) ?>" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Constantes</label>
                                                <input type="text" name="vitals" value="<?= $e($en->getVitals()) ?>">
                                            </div>
                                            <div class="form-group">
                                                <label>Diagnostic *</label>
                                                <input type="text" name="diagnosis" value="<?= $e($en->getDiagnosis()) ?>" required data-validate-minlen="3">
                                                <small class="field-error"></small>
                                            </div>
                                            <div class="form-group">
                                                <label>Ordonnance *</label>
                                                <textarea name="ordonnance" rows="2" required data-validate-minlen="3"><?= $e($en->getOrdonnance()) ?></textarea>
                                                <small class="field-error"></small>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="index.php?action=admin_ordonnance_delete" class="inline-form" data-confirm="Supprimer cette ordonnance ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="entry_id" value="<?= $en->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
