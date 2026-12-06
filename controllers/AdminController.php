<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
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

        $orderRows = $this->db->query('SELECT * FROM orders ORDER BY id DESC LIMIT 20')->fetchAll();
        $orders = array_map(static fn (array $r): OrderModel => OrderModel::fromArray($r), $orderRows);

        $categories = $this->db->query('SELECT * FROM product_categories ORDER BY id ASC')->fetchAll();

        $totalAppointments = (int) $this->db->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
        $totalOrders = (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();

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
            'users'        => $users,
            'appointments' => $appointments,
            'offers'       => $offers,
            'candidatures' => $candidatures,
            'products'     => $products,
            'orders'       => $orders,
            'categories'   => $categories,
        ];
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
}
