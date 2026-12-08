<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/PatientFicheModel.php';
require_once __DIR__ . '/../models/FicheEntryModel.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/AuthController.php';

/**
 * AdminController — Back Office Rendezvouya (Workshop 1 + Workshop 2)
 * Protégé strictement par AuthController::requireRole('admin').
 * Supervise le CRUD complet Utilisateurs & Rôles ainsi que tous les modules métiers.
 */
class AdminController extends BaseController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    public function getDashboardData(string $search = '', string $roleFilter = ''): array
    {
        $this->auth->requireRole('admin');

        $users = $this->auth->getAllUsers($search, $roleFilter);

        $rdvRows = $this->db->query(
            "SELECT a.*, p.full_name AS patient_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, d.specialty AS doctor_specialty, d.governorate AS doctor_governorate
             FROM appointments a
             JOIN users p ON a.patient_id = p.id
             JOIN users d ON a.doctor_id = d.id
             ORDER BY a.id DESC LIMIT 20"
        )->fetchAll();
        $appointments = array_map(static fn (array $r): AppointmentModel => AppointmentModel::fromArray($r), $rdvRows);

        $offerRows = $this->db->query('SELECT * FROM clinic_offers ORDER BY id DESC LIMIT 20')->fetchAll();
        $offers = array_map(static fn (array $r): ClinicOfferModel => ClinicOfferModel::fromArray($r), $offerRows);

        $candRows = $this->db->query(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             ORDER BY c.id DESC LIMIT 20'
        )->fetchAll();
        $candidatures = array_map(static fn (array $r): CandidatureModel => CandidatureModel::fromArray($r), $candRows);

        $prodRows = $this->db->query(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN product_categories c ON p.category_id = c.id
             ORDER BY p.id DESC LIMIT 20'
        )->fetchAll();
        $products = array_map(static fn (array $r): ProductModel => ProductModel::fromArray($r), $prodRows);

        $orderRows = $this->db->query(
            'SELECT o.*, u.full_name AS account_name
             FROM orders o
             JOIN users u ON o.user_id = u.id
             ORDER BY o.id DESC LIMIT 20'
        )->fetchAll();
        $orders = array_map(static fn (array $r): OrderModel => OrderModel::fromArray($r), $orderRows);

        $categories = $this->db->query(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM product_categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id
             ORDER BY c.id ASC'
        )->fetchAll();

        $totalAppointments = (int) $this->db->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
        $totalOrders = (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();

        $patientsList = $this->db->query("SELECT id, full_name, role, doctor_title FROM users WHERE role IN ('user','secretary','doctor') ORDER BY FIELD(role,'user','secretary','doctor'), full_name ASC")->fetchAll();
        $doctorsList = $this->db->query("SELECT id, doctor_title, full_name, specialty FROM users WHERE role = 'doctor' ORDER BY full_name ASC")->fetchAll();
        $applicantsList = $this->db->query("SELECT id, full_name, role, email FROM users WHERE role IN ('user','doctor','secretary') ORDER BY full_name ASC")->fetchAll();

        $ficheRows = $this->db->query(
            "SELECT pf.*, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, p.full_name AS patient_name, COUNT(fe.id) AS entry_count
             FROM patient_fiches pf
             INNER JOIN users d ON d.id = pf.doctor_id
             INNER JOIN users p ON p.id = pf.patient_id
             LEFT JOIN fiche_entries fe ON fe.fiche_id = pf.id
             GROUP BY pf.id
             ORDER BY pf.id DESC LIMIT 20"
        )->fetchAll();
        $fiches = array_map(static fn (array $r): PatientFicheModel => PatientFicheModel::fromArray($r), $ficheRows);

        $entryRows = $this->db->query(
            "SELECT fe.*, p.full_name AS patient_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name
             FROM fiche_entries fe
             INNER JOIN patient_fiches pf ON pf.id = fe.fiche_id
             INNER JOIN users p ON p.id = pf.patient_id
             INNER JOIN users d ON d.id = pf.doctor_id
             ORDER BY fe.visit_date DESC, fe.id DESC LIMIT 20"
        )->fetchAll();
        $ficheEntries = array_map(static fn (array $r): FicheEntryModel => FicheEntryModel::fromArray($r), $entryRows);

        return [
            'stats' => [
                'total_users'   => $this->auth->countAllUsers(),
                'admins'        => $this->auth->countByRole('admin'),
                'doctors'       => $this->auth->countByRole('doctor'),
                'patients'      => $this->auth->countByRole('user'),
                'clinics'       => $this->auth->countByRole('clinic'),
                'appointments'  => $totalAppointments,
                'orders'        => $totalOrders,
            ],
            'users'          => $users,
            'appointments'   => $appointments,
            'offers'         => $offers,
            'candidatures'   => $candidatures,
            'products'       => $products,
            'orders'         => $orders,
            'categories'     => $categories,
            'fiches'         => $fiches,
            'ficheEntries'   => $ficheEntries,
            'patientsList'   => $patientsList,
            'doctorsList'    => $doctorsList,
            'applicantsList' => $applicantsList,
        ];
    }

    public function getUserFullDetail(int $userId): ?array
    {
        $this->auth->requireRole('admin');
        $user = $this->auth->findById($userId);
        if ($user === null) {
            return null;
        }

        $certificates = [];
        $doctorRdvCount = 0;
        $doctorFicheCount = 0;
        if ($user->getRole() === 'doctor') {
            $certStmt = $this->db->prepare(
                'SELECT id, title, institution, year_obtained, image_path
                 FROM doctor_certificates WHERE doctor_id = :id ORDER BY year_obtained DESC, id DESC'
            );
            $certStmt->execute([':id' => $userId]);
            $certificates = $certStmt->fetchAll();

            $c1 = $this->db->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = :id');
            $c1->execute([':id' => $userId]);
            $doctorRdvCount = (int) $c1->fetchColumn();

            $c2 = $this->db->prepare('SELECT COUNT(*) FROM patient_fiches WHERE doctor_id = :id');
            $c2->execute([':id' => $userId]);
            $doctorFicheCount = (int) $c2->fetchColumn();
        }

        $employerDoctor = null;
        if ($user->getRole() === 'secretary' && $user->getEmployerDoctorId() > 0) {
            $empStmt = $this->db->prepare(
                'SELECT id, doctor_title, full_name, specialty, email FROM users WHERE id = :id LIMIT 1'
            );
            $empStmt->execute([':id' => $user->getEmployerDoctorId()]);
            $employerDoctor = $empStmt->fetch() ?: null;
        }

        $rdvStmt = $this->db->prepare(
            "SELECT a.id, a.appointment_date, a.appointment_time, a.visit_reason, a.status,
                    TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, d.specialty
             FROM appointments a
             JOIN users d ON a.doctor_id = d.id
             WHERE a.patient_id = :id
             ORDER BY a.appointment_date DESC, a.appointment_time DESC
             LIMIT 10"
        );
        $rdvStmt->execute([':id' => $userId]);
        $patientAppointments = $rdvStmt->fetchAll();

        $candStmt = $this->db->prepare(
            'SELECT c.id, c.applicant_phone, c.experience_years, c.motivation, c.status, c.created_at,
                    o.title AS offer_title, o.clinic_name, o.governorate
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             WHERE c.user_id = :id
             ORDER BY c.created_at DESC
             LIMIT 10'
        );
        $candStmt->execute([':id' => $userId]);
        $candidatures = $candStmt->fetchAll();

        $ficheStmt = $this->db->prepare(
            "SELECT pf.id, pf.cnam_status, pf.blood_group, pf.allergies, pf.updated_at,
                    TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name
             FROM patient_fiches pf
             JOIN users d ON pf.doctor_id = d.id
             WHERE pf.patient_id = :id
             ORDER BY pf.updated_at DESC
             LIMIT 10"
        );
        $ficheStmt->execute([':id' => $userId]);
        $patientFiches = $ficheStmt->fetchAll();

        return [
            'user'                => $user,
            'certificates'        => $certificates,
            'doctorRdvCount'      => $doctorRdvCount,
            'doctorFicheCount'    => $doctorFicheCount,
            'employerDoctor'      => $employerDoctor,
            'patientAppointments' => $patientAppointments,
            'candidatures'        => $candidatures,
            'patientFiches'       => $patientFiches,
        ];
    }

    public function createAppointment(array $post): array
    {
        $this->auth->requireRole('admin');
        $patientId = (int) ($post['patient_id'] ?? 0);
        $doctorId = (int) ($post['doctor_id'] ?? 0);
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $reason = trim((string) ($post['visit_reason'] ?? ''));
        $status = trim((string) ($post['status'] ?? 'confirmed'));

        $patient = $this->auth->findById($patientId);
        $doctor = $this->auth->findById($doctorId);
        $errors = [];

        if ($patient === null) {
            $errors[] = 'Patient sélectionné invalide.';
        }
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            $errors[] = 'Médecin sélectionné invalide.';
        }
        if ($patientId > 0 && $patientId === $doctorId) {
            $errors[] = 'Un médecin ne peut pas prendre rendez-vous avec lui-même.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
            $errors[] = 'La date du rendez-vous doit être aujourd\'hui ou future.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            $errors[] = 'Heure invalide (format HH:MM).';
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            $errors[] = 'Motif invalide (3 à 150 caractères).';
        }
        if (!in_array($status, ['confirmed', 'pending'], true)) {
            $status = 'confirmed';
        }

        if ($doctor !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $front = new FrontController($this->db, $this->auth);
            $schedule = $front->getDoctorScheduleSlots($doctorId, $doctor->getSpecialty(), $date, $patientId);
            $allowedSlots = array_column($schedule['slots'], 'time');
            if (!in_array($time, $allowedSlots, true)) {
                $errors[] = 'Créneau horaire invalide pour la durée de consultation (' . $schedule['duration'] . ' min) de ce médecin.';
            }
        }
        if (empty($errors) && $doctor !== null) {
            $duration = FrontController::getSpecialtyDurationMinutes($doctor->getSpecialty());
            $conflict = FrontController::findAppointmentConflict($this->db, $patientId, $doctorId, $date, $time, $duration);
            if ($conflict !== null) {
                $errors[] = $conflict;
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, visit_reason, cnam_card_type, estimated_reimbursement, patient_pay_rest, status, notes)
             VALUES (:pid, :did, :dt, :tm, :reason, 'none', 0.00, :rest, :st, '')"
        );
        $stmt->execute([
            ':pid'    => $patientId,
            ':did'    => $doctorId,
            ':dt'     => $date,
            ':tm'     => $time,
            ':reason' => $reason,
            ':rest'   => $doctor->getConsultationFee(),
            ':st'     => $status,
        ]);

        return ['success' => true, 'message' => "Rendez-vous créé pour {$patient->getFullName()} le {$date} à {$time}."];
    }

    public function deleteAppointment(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM appointments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Rendez-vous #{$id} supprimé."];
    }

    public function createCategory(array $post): array
    {
        $this->auth->requireRole('admin');
        $name = trim((string) ($post['name'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        if (mb_strlen($name) < 3) {
            return ['success' => false, 'errors' => ['Le nom de la catégorie doit contenir au moins 3 caractères.']];
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $stmt = $this->db->prepare('INSERT INTO product_categories (name, slug, description) VALUES (:name, :slug, :desc)');
        try {
            $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['Une catégorie avec ce nom existe déjà.']];
        }
        return ['success' => true, 'message' => "Catégorie « {$name} » créée."];
    }

    public function updateCategory(array $post): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['category_id'] ?? 0);
        $name = trim((string) ($post['name'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        if ($id <= 0 || mb_strlen($name) < 3) {
            return ['success' => false, 'errors' => ['Nom de catégorie requis (min 3 caractères).']];
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $stmt = $this->db->prepare('UPDATE product_categories SET name = :name, slug = :slug, description = :desc WHERE id = :id');
        try {
            $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc, ':id' => $id]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['Une catégorie avec ce nom existe déjà.']];
        }
        return ['success' => true, 'message' => "Catégorie #{$id} « {$name} » mise à jour."];
    }

    public function deleteCategory(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM product_categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Catégorie #{$id} supprimée."];
    }

    public function updateProduct(array $post): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['product_id'] ?? 0);
        $price = (float) ($post['price_tnd'] ?? 0);
        $stock = (int) ($post['stock'] ?? 0);
        if ($id <= 0 || $price <= 0 || $stock < 0) {
            return ['success' => false, 'errors' => ['Prix (> 0) et stock (>= 0) invalides.']];
        }
        $stmt = $this->db->prepare('UPDATE products SET price_tnd = :price, stock = :stock WHERE id = :id');
        $stmt->execute([':price' => $price, ':stock' => $stock, ':id' => $id]);
        return ['success' => true, 'message' => "Produit #{$id} mis à jour ({$price} TND, stock : {$stock})."];
    }

    public function updateAppointmentStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['confirmed', 'pending', 'cancelled', 'completed'], true)) {
            return ['success' => false, 'errors' => ['Statut RDV invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE appointments SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Statut du rendez-vous #{$id} mis à jour ({$status})."];
    }

    public function createClinicOffer(array $post): array
    {
        $this->auth->requireRole('admin');
        $clinic = trim((string) ($post['clinic_name'] ?? ''));
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $contract = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($clinic) < 3) {
            $errors[] = 'Nom de clinique requis.';
        }
        if (mb_strlen($title) < 4) {
            $errors[] = 'Intitulé du poste requis.';
        }
        if (mb_strlen($specialty) < 2) {
            $errors[] = 'Spécialité requise.';
        }
        if (mb_strlen($desc) < 10) {
            $errors[] = 'Description requise (min 10 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO clinic_offers (clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:clinic, :title, :spec, :gov, :contract, :salary, :desc, 'open')"
        );
        $stmt->execute([
            ':clinic'   => $clinic,
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contract,
            ':salary'   => $salary,
            ':desc'     => $desc,
        ]);

        return ['success' => true, 'message' => "Offre « {$title} » publiée."];
    }

    public function updateClinicOffer(array $post): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['offer_id'] ?? 0);
        $clinic = trim((string) ($post['clinic_name'] ?? ''));
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $contract = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        $status = trim((string) ($post['status'] ?? 'open'));

        $errors = [];
        if ($id <= 0) {
            $errors[] = 'Offre invalide.';
        }
        if (mb_strlen($clinic) < 3) {
            $errors[] = 'Nom de clinique requis.';
        }
        if (mb_strlen($title) < 4) {
            $errors[] = 'Intitulé du poste requis.';
        }
        if (mb_strlen($specialty) < 2) {
            $errors[] = 'Spécialité requise.';
        }
        if (mb_strlen($desc) < 10) {
            $errors[] = 'Description requise (min 10 caractères).';
        }
        if (!in_array($status, ['open', 'closed'], true)) {
            $status = 'open';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE clinic_offers
             SET clinic_name = :clinic, title = :title, specialty = :spec, governorate = :gov,
                 contract_type = :contract, salary_range = :salary, description = :desc, status = :st
             WHERE id = :id'
        );
        $stmt->execute([
            ':clinic'   => $clinic,
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contract !== '' ? $contract : 'CDI',
            ':salary'   => $salary,
            ':desc'     => $desc,
            ':st'       => $status,
            ':id'       => $id,
        ]);

        return ['success' => true, 'message' => "Offre #{$id} « {$title} » mise à jour."];
    }

    public function deleteClinicOffer(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM clinic_offers WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Offre clinique #{$id} supprimée."];
    }

    public function createCandidature(array $post): array
    {
        $this->auth->requireRole('admin');
        $offerId = (int) ($post['offer_id'] ?? 0);
        $userId = (int) ($post['user_id'] ?? 0);
        $phone = preg_replace('/\s+/', '', trim((string) ($post['applicant_phone'] ?? '')));
        $exp = (int) ($post['experience_years'] ?? 0);
        $motivation = trim((string) ($post['motivation'] ?? ''));

        $applicant = $this->auth->findById($userId);
        $offerStmt = $this->db->prepare("SELECT id, title, specialty, status FROM clinic_offers WHERE id = :id LIMIT 1");
        $offerStmt->execute([':id' => $offerId]);
        $offer = $offerStmt->fetch();

        $errors = [];
        if (!$offer) {
            $errors[] = 'Offre clinique introuvable.';
        } elseif ($offer['status'] !== 'open') {
            $errors[] = 'Impossible de créer une candidature sur une offre clôturée.';
        }
        if ($applicant === null) {
            $errors[] = 'Candidat introuvable.';
        }
        if (!preg_match('/^[0-9]{8}$/', (string) $phone)) {
            $errors[] = 'Téléphone invalide (8 chiffres requis).';
        }
        if ($exp < 0 || $exp > 50) {
            $errors[] = 'Expérience invalide (0 à 50 ans).';
        }
        if (mb_strlen($motivation) < 15) {
            $errors[] = 'La motivation doit contenir au moins 15 caractères.';
        }
        if (empty($errors)) {
            $dup = $this->db->prepare('SELECT COUNT(*) FROM candidatures WHERE offer_id = :oid AND user_id = :uid');
            $dup->execute([':oid' => $offerId, ':uid' => $userId]);
            if ((int) $dup->fetchColumn() > 0) {
                $errors[] = 'Ce candidat a déjà postulé à cette offre.';
            }
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $spec = $applicant->getSpecialty() !== '' ? $applicant->getSpecialty() : (string) $offer['specialty'];
        $stmt = $this->db->prepare(
            "INSERT INTO candidatures (offer_id, user_id, applicant_name, applicant_email, applicant_phone, specialty, experience_years, motivation, status)
             VALUES (:oid, :uid, :name, :email, :phone, :spec, :exp, :mot, 'pending')"
        );
        $stmt->execute([
            ':oid'   => $offerId,
            ':uid'   => $userId,
            ':name'  => $applicant->getDisplayName(),
            ':email' => $applicant->getEmail(),
            ':phone' => $phone,
            ':spec'  => $spec !== '' ? $spec : 'Médecine Générale',
            ':exp'   => $exp,
            ':mot'   => $motivation,
        ]);

        return ['success' => true, 'message' => "Candidature enregistrée pour {$applicant->getDisplayName()}."];
    }

    public function updateCandidatureStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
            return ['success' => false, 'errors' => ['Statut candidature invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE candidatures SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Candidature #{$id} mise à jour ({$status})."];
    }

    public function deleteCandidature(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM candidatures WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Candidature #{$id} supprimée."];
    }

    public function createProduct(array $post): array
    {
        $this->auth->requireRole('admin');
        $catId = (int) ($post['category_id'] ?? 1);
        $name = trim((string) ($post['name'] ?? ''));
        $sku = strtoupper(trim((string) ($post['sku'] ?? '')));
        $price = (float) ($post['price_tnd'] ?? 0);
        $stock = (int) ($post['stock'] ?? 0);
        $cnam = isset($post['cnam_reimbursable']) ? 1 : 0;
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 3) {
            $errors[] = 'Nom du produit requis.';
        }
        if (!preg_match('/^STK-[A-Z0-9\-]{2,36}$/', $sku)) {
            $errors[] = 'Référence SKU invalide (format attendu : STK-XXX, lettres majuscules, chiffres, tirets).';
        }
        if ($price <= 0) {
            $errors[] = 'Le prix TND doit être positif.';
        }
        if ($stock < 0) {
            $errors[] = 'Le stock ne peut pas être négatif.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO products (category_id, name, sku, price_tnd, stock, cnam_reimbursable, description)
             VALUES (:cat, :name, :sku, :price, :stock, :cnam, :desc)'
        );
        try {
            $stmt->execute([
                ':cat'   => $catId,
                ':name'  => $name,
                ':sku'   => $sku,
                ':price' => $price,
                ':stock' => $stock,
                ':cnam'  => $cnam,
                ':desc'  => $desc,
            ]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['Ce SKU existe déjà ou la catégorie est invalide.']];
        }

        return ['success' => true, 'message' => "Produit médical « {$name} » ajouté au catalogue."];
    }

    public function deleteProduct(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Produit #{$id} supprimé."];
    }

    public function updateOrderStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['paid', 'pending', 'shipped', 'cancelled'], true)) {
            return ['success' => false, 'errors' => ['Statut commande invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE orders SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Commande #{$id} passée en statut « {$status} »."];
    }

    public function deleteOrder(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Commande #{$id} supprimée."];
    }

    // ------------------------------------------------------------------------
    // MODULE 4 : DOSSIERS PATIENTS (patient_fiches) & ORDONNANCES (fiche_entries)
    // ------------------------------------------------------------------------

    public function createFiche(array $post, int $adminId): array
    {
        $this->auth->requireRole('admin');
        $doctorId = (int) ($post['doctor_id'] ?? 0);
        $patientId = (int) ($post['patient_id'] ?? 0);
        $cnam = trim((string) ($post['cnam_status'] ?? 'Non vérifié'));
        $blood = trim((string) ($post['blood_group'] ?? ''));
        $allergies = trim((string) ($post['allergies'] ?? ''));
        $chronic = trim((string) ($post['chronic_conditions'] ?? ''));
        $notes = trim((string) ($post['admin_notes'] ?? ''));

        $doctor = $this->auth->findById($doctorId);
        $patient = $this->auth->findById($patientId);
        $errors = [];
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            $errors[] = 'Médecin sélectionné invalide.';
        }
        if ($patient === null || $patient->getRole() !== 'user') {
            $errors[] = 'Patient sélectionné invalide.';
        }
        if (!in_array($blood, AuthController::ALLOWED_BLOOD_GROUPS, true)) {
            $blood = '';
        }
        if (empty($errors)) {
            $dup = $this->db->prepare('SELECT COUNT(*) FROM patient_fiches WHERE doctor_id = :did AND patient_id = :pid');
            $dup->execute([':did' => $doctorId, ':pid' => $patientId]);
            if ((int) $dup->fetchColumn() > 0) {
                $errors[] = 'Une fiche existe déjà pour ce patient chez ce médecin.';
            }
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO patient_fiches (doctor_id, patient_id, cnam_status, blood_group, allergies, chronic_conditions, admin_notes, updated_by)
             VALUES (:did, :pid, :cnam, :bg, :all, :chr, :notes, :actor)'
        );
        $stmt->execute([
            ':did'   => $doctorId,
            ':pid'   => $patientId,
            ':cnam'  => mb_substr($cnam !== '' ? $cnam : 'Non vérifié', 0, 60),
            ':bg'    => $blood,
            ':all'   => $allergies,
            ':chr'   => $chronic,
            ':notes' => $notes,
            ':actor' => $adminId,
        ]);

        return ['success' => true, 'message' => "Fiche médicale créée pour {$patient->getFullName()}."];
    }

    public function updateFiche(array $post, int $adminId): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['fiche_id'] ?? 0);
        $cnam = trim((string) ($post['cnam_status'] ?? 'Non vérifié'));
        $blood = trim((string) ($post['blood_group'] ?? ''));
        $allergies = trim((string) ($post['allergies'] ?? ''));
        $chronic = trim((string) ($post['chronic_conditions'] ?? ''));
        $notes = trim((string) ($post['admin_notes'] ?? ''));

        if ($id <= 0) {
            return ['success' => false, 'errors' => ['Fiche invalide.']];
        }
        if (!in_array($blood, AuthController::ALLOWED_BLOOD_GROUPS, true)) {
            $blood = '';
        }

        $stmt = $this->db->prepare(
            'UPDATE patient_fiches
             SET cnam_status = :cnam, blood_group = :bg, allergies = :all, chronic_conditions = :chr, admin_notes = :notes, updated_by = :actor
             WHERE id = :id'
        );
        $stmt->execute([
            ':cnam'  => mb_substr($cnam !== '' ? $cnam : 'Non vérifié', 0, 60),
            ':bg'    => $blood,
            ':all'   => $allergies,
            ':chr'   => $chronic,
            ':notes' => $notes,
            ':actor' => $adminId,
            ':id'    => $id,
        ]);

        return ['success' => true, 'message' => "Fiche #{$id} mise à jour."];
    }

    public function deleteFiche(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM patient_fiches WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Fiche #{$id} (et ses ordonnances) supprimée."];
    }

    public function createOrdonnance(array $post, int $adminId): array
    {
        $this->auth->requireRole('admin');
        $ficheId = (int) ($post['fiche_id'] ?? 0);
        $visitDate = trim((string) ($post['visit_date'] ?? date('Y-m-d')));
        $vitals = trim((string) ($post['vitals'] ?? ''));
        $diagnosis = trim((string) ($post['diagnosis'] ?? ''));
        $ordonnance = trim((string) ($post['ordonnance'] ?? ''));

        $errors = [];
        $check = $this->db->prepare('SELECT id FROM patient_fiches WHERE id = :fid');
        $check->execute([':fid' => $ficheId]);
        if (!$check->fetch()) {
            $errors[] = 'Fiche patient introuvable.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            $visitDate = date('Y-m-d');
        }
        if (mb_strlen($diagnosis) < 3) {
            $errors[] = 'Le diagnostic est requis (min 3 caractères).';
        }
        if (mb_strlen($ordonnance) < 3) {
            $errors[] = 'Le contenu de l\'ordonnance est requis (min 3 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO fiche_entries (fiche_id, visit_date, vitals, diagnosis, ordonnance, created_by)
             VALUES (:fid, :vdate, :vitals, :diag, :ord, :actor)'
        );
        $stmt->execute([
            ':fid'    => $ficheId,
            ':vdate'  => $visitDate,
            ':vitals' => mb_substr($vitals, 0, 150),
            ':diag'   => $diagnosis,
            ':ord'    => $ordonnance,
            ':actor'  => $adminId,
        ]);

        return ['success' => true, 'message' => "Ordonnance ajoutée à la fiche #{$ficheId}."];
    }

    public function updateOrdonnance(array $post): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['entry_id'] ?? 0);
        $visitDate = trim((string) ($post['visit_date'] ?? date('Y-m-d')));
        $vitals = trim((string) ($post['vitals'] ?? ''));
        $diagnosis = trim((string) ($post['diagnosis'] ?? ''));
        $ordonnance = trim((string) ($post['ordonnance'] ?? ''));

        $errors = [];
        if ($id <= 0) {
            $errors[] = 'Ordonnance invalide.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            $visitDate = date('Y-m-d');
        }
        if (mb_strlen($diagnosis) < 3) {
            $errors[] = 'Le diagnostic est requis (min 3 caractères).';
        }
        if (mb_strlen($ordonnance) < 3) {
            $errors[] = 'L\'ordonnance est requise (min 3 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE fiche_entries SET visit_date = :vdate, vitals = :vitals, diagnosis = :diag, ordonnance = :ord WHERE id = :id'
        );
        $stmt->execute([
            ':vdate'  => $visitDate,
            ':vitals' => mb_substr($vitals, 0, 150),
            ':diag'   => $diagnosis,
            ':ord'    => $ordonnance,
            ':id'     => $id,
        ]);

        return ['success' => true, 'message' => "Ordonnance #{$id} mise à jour."];
    }

    public function deleteOrdonnance(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM fiche_entries WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Ordonnance #{$id} supprimée."];
    }
}
