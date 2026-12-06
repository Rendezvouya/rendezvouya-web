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
$categories = $categories ?? [];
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

<!-- Onglets -->
<div class="admin-tabs">
    <a href="index.php?action=admin_space&tab=users" class="admin-tab <?= $activeTab === 'users' ? 'active' : '' ?>">Utilisateurs &amp; Rôles</a>
    <a href="index.php?action=admin_space&tab=rdv" class="admin-tab <?= $activeTab === 'rdv' ? 'active' : '' ?>">Rendez-vous (<?= count($appointments) ?>)</a>
    <a href="index.php?action=admin_space&tab=clinics" class="admin-tab <?= $activeTab === 'clinics' ? 'active' : '' ?>">Cliniques &amp; Offres (<?= count($candidatures) ?>)</a>
    <a href="index.php?action=admin_space&tab=store" class="admin-tab <?= $activeTab === 'store' ? 'active' : '' ?>">Produits &amp; Commandes (<?= count($orders) ?>)</a>
</div>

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
                <input type="text" name="username" placeholder="ex: dr_sami" required data-validate-type="username">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" name="full_name" placeholder="Dr. Sami Gharbi" required data-validate-minlen="3">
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
                <select name="role">
                    <option value="user">Patient (user)</option>
                    <option value="doctor">Médecin (doctor)</option>
                    <option value="secretary">Secrétaire (secretary)</option>
                    <option value="clinic">Clinique (clinic)</option>
                    <option value="admin">Admin (admin)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Titre (si Médecin)</label>
                <select name="doctor_title">
                    <option value="Dr.">Dr. (Docteur)</option>
                    <option value="Pr.">Pr. (Professeur)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Spécialité (si Médecin)</label>
                <input type="text" name="specialty" placeholder="Cardiologie, Pédiatrie...">
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tarif (TND)</label>
                <input type="number" name="consultation_fee" step="0.5" min="0" value="70">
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
            <div class="form-group">
                <label>Titre (si Médecin)</label>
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
            <div class="form-group">
                <label>Spécialité</label>
                <input type="text" id="edit_specialty" name="specialty">
            </div>
            <div class="form-group">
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
                                <?= $e($u->getDisplayName()) ?><br>
                                <small class="muted">@<?= $e($u->getUsername()) ?></small>
                            </th>
                            <td data-label="Contact"><?= $e($u->getEmail()) ?><br><small class="muted"><?= $e($u->getPhone() ?: '—') ?></small></td>
                            <td data-label="Rôle"><span class="badge badge-info"><?= strtoupper($e($u->getRole())) ?></span></td>
                            <td data-label="Détails">
                                <?= $e($u->getSpecialty() ?: '—') ?><br>
                                <small class="muted"><?= $e($u->getGovernorate()) ?></small>
                            </td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:wrap;">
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
    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Publier une offre clinique</h2>
        </div>
        <form method="POST" action="index.php?action=admin_offer_create" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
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
            <div class="form-group">
                <label>Contrat</label>
                <input type="text" name="contract_type" value="CDI">
            </div>
            <div class="form-group">
                <label>Salaire</label>
                <input type="text" name="salary_range" placeholder="ex: 4 000 TND">
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label>Description *</label>
                <textarea name="description" rows="2" required data-validate-minlen="10"></textarea>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Publier l'offre</button>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Candidatures reçues</h2>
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
                        <input type="text" name="sku" placeholder="STK-001" pattern="[Ss][Tt][Kk]-[A-Za-z0-9\-]{2,36}" title="Format attendu : STK-XXX (ex. STK-001)" required>
                        <small class="field-error"></small>
                    </div>
                    <div class="form-group">
                        <label>Prix (TND) *</label>
                        <input type="number" name="price_tnd" step="0.5" min="1" required>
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
                                    <form method="POST" action="index.php?action=admin_product_update" class="inline-form" style="flex-wrap:wrap;gap:0.35rem;">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                        <input type="number" name="price_tnd" value="<?= $e((string) $prod->getPriceTnd()) ?>" step="0.5" min="0.5" title="Prix (TND)" aria-label="Prix (TND)" style="width:82px;padding:0.3rem 0.45rem;font-size:0.82rem;" required>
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
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
