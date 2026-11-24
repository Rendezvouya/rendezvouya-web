<?php

declare(strict_types=1);

/**
 * Rendezvouya — Front Controller MVC (Workshop 1 : Sessions & Sécurité PHP + Workshop 2)
 * Point d'entrée unique ?action=...
 */

// 1. DURCISSEMENT DES COOKIES DE SESSION AVANT session_start() (Workshop 1)
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

session_start();

// 2. EN-TETES HTTP DE SECURITE (Protection Clickjacking, Sniffing, XSS/CSP)
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com 'unsafe-inline'; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; script-src 'self'; img-src 'self' data:;");

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FrontController.php';
require_once __DIR__ . '/controllers/AdminController.php';

$auth = new AuthController();
$front = new FrontController($auth);
$admin = new AdminController($auth);

// 3. EXPIRATION AUTOMATIQUE APRES 30 MINUTES D'INACTIVITE (1800 secondes)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $sessionLifetime) {
    $auth->logout();
    header('Location: index.php?action=login&timeout=1');
    exit;
}

if ($auth->isAuthenticated()) {
    $_SESSION['last_activity'] = time();
}

$csrfToken = $auth->getCsrfToken();
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int) $qty;
    }
}

$homeForRole = static function (string $role): string {
    return match ($role) {
        'admin'  => 'admin_space',
        'doctor' => 'doctor_space',
        'clinic' => 'clinic_space',
        default  => 'directory',
    };
};

$defaultAction = $auth->isAuthenticated() ? $homeForRole((string) ($_SESSION['role'] ?? 'user')) : 'home';
$action = (string) ($_GET['action'] ?? $defaultAction);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// 4. VERIFICATION CSRF SYSTEMATIQUE SUR TOUTES LES REQUETES POST
if ($method === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!$auth->verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
        http_response_code(403);
        exit('Erreur de sécurité (403) : jeton CSRF invalide ou expiré. Rechargez la page et réessayez.');
    }
}

// Flash messages stockés temporairement en session après PRG (Post/Redirect/Get)
$flashSuccess = (string) ($_SESSION['flash_success'] ?? '');
$flashErrors = is_array($_SESSION['flash_errors'] ?? null) ? $_SESSION['flash_errors'] : [];
unset($_SESSION['flash_success'], $_SESSION['flash_errors']);

// Helper pour redirection Post/Redirect/Get avec flash
$redirectWithFlash = static function (string $targetUrl, array $result): void {
    if (!empty($result['success'])) {
        $_SESSION['flash_success'] = (string) ($result['message'] ?? 'Opération réussie.');
    } else {
        $_SESSION['flash_errors'] = is_array($result['errors'] ?? null) ? $result['errors'] : ['Une erreur est survenue.'];
    }
    header('Location: ' . $targetUrl);
    exit;
};

// 5. ROUTAGE DES ACTIONS FRONT OFFICE & BACK OFFICE
switch ($action) {
    case 'home':
        $allDoctors = $front->getDoctors();
        $front->render('home', [
            'pageTitle'    => 'Rendezvouya — Prenez rendez-vous médical en ligne en Tunisie',
            'currentPage'  => 'home',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'doctors'      => array_slice($allDoctors, 0, 6),
            'doctorCount'  => count($allDoctors),
            'catalog'      => $front->getMedSpecialtyCatalog(),
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'isLogged'     => $auth->isAuthenticated(),
        ], 'layout');
        break;

    case 'login':
        if ($auth->isAuthenticated()) {
            $dest = 'index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user'));
            header('Location: ' . $dest);
            exit;
        }
        $errors = [];
        $old = [];
        if ($method === 'POST') {
            $res = $auth->login($_POST);
            if (!empty($res['success'])) {
                $dest = 'index.php?action=' . $homeForRole((string) ($res['role'] ?? 'user'));
                header('Location: ' . $dest);
                exit;
            }
            $errors = $res['errors'] ?? ['Identifiants invalides.'];
            $old = $res['old'] ?? [];
        }
        $auth->render('login', [
            'pageTitle'    => 'Connexion — Rendezvouya MVC',
            'currentPage'  => 'login',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'errors'       => $errors,
            'old'          => $old,
            'flashSuccess' => $flashSuccess,
        ], 'layout');
        break;

    case 'forgot_password':
        if ($auth->isAuthenticated()) {
            $dest = 'index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user'));
            header('Location: ' . $dest);
            exit;
        }
        $errors = [];
        $old = ['email' => trim((string) ($_GET['email'] ?? ''))];
        $resetMessage = '';
        if ($method === 'POST') {
            $res = $auth->requestPasswordReset($_POST);
            if (!empty($res['success'])) {
                $resetMessage = (string) ($res['message'] ?? '');
                $old = ['email' => (string) ($res['email'] ?? '')];
            } else {
                $errors = $res['errors'] ?? [];
                $old = $res['old'] ?? [];
            }
        }
        $auth->render('forgot_password', [
            'pageTitle'    => 'Mot de passe oublié — Rendezvouya MVC',
            'currentPage'  => 'login',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'errors'       => $errors,
            'old'          => $old,
            'resetMessage' => $resetMessage,
        ], 'layout');
        break;

    case 'register':
        if ($auth->isAuthenticated()) {
            header('Location: index.php?action=' . $homeForRole((string) ($_SESSION['role'] ?? 'user')));
            exit;
        }
        $errors = [];
        $old = [];
        if ($method === 'POST') {
            $res = $auth->register($_POST);
            if (!empty($res['success'])) {
                header('Location: index.php?action=login&registered=1');
                exit;
            }
            $errors = $res['errors'] ?? [];
            $old = $res['old'] ?? [];
        }
        $auth->render('register', [
            'pageTitle'    => 'Inscription Sécurisée — Rendezvouya MVC',
            'currentPage'  => 'register',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'errors'       => $errors,
            'old'          => $old,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'specialties'  => array_keys($front->getMedSpecialtyCatalog()),
            'doctorTitles' => AuthController::ALLOWED_DOCTOR_TITLES,
        ], 'layout');
        break;

    case 'profile':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $user = $auth->findById($uid);
        if ($user === null) {
            $auth->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $front->render('profile', [
            'pageTitle'    => 'Mon Profil — Rendezvouya',
            'currentPage'  => 'profile',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'user'         => $user,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'specialties'  => array_keys($front->getMedSpecialtyCatalog()),
            'doctorTitles' => AuthController::ALLOWED_DOCTOR_TITLES,
            'cnamModes'    => AuthController::ALLOWED_CNAM_MODES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    case 'update_profile':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $auth->updateUserProfile((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'logout':
        if ($method === 'POST') {
            $auth->logout();
            header('Location: index.php?action=login&logout=1');
            exit;
        }
        header('Location: index.php?action=login');
        break;

    // --- MODULE 1 : FICHE MEDICALE & HISTORIQUE ---
    case 'user_space':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $user = $auth->findById($uid);
        if ($user === null) {
            $auth->logout();
            header('Location: index.php?action=login');
            exit;
        }
        $front->render('user_space', [
            'pageTitle'    => 'Ma Fiche Santé — Rendezvouya',
            'currentPage'  => 'user_space',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'user'         => $user,
            'history'      => $auth->getUserHistory($uid),
            'appointments'  => $front->getUserAppointments($uid, $user->getRole()),
            'calendarMonth' => preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m'),
            'orders'       => $front->getUserOrders($uid),
            'bloodGroups'  => AuthController::ALLOWED_BLOOD_GROUPS,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    case 'update_fiche':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $auth->updatePatientFiche((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=user_space', $res);
        }
        header('Location: index.php?action=user_space');
        break;

    // --- MODULE 2 : PROFILS MED.TN SIMPLIFIES & PRISE DE RDV ---
    case 'directory':
        $auth->requireAuth();
        $spec = trim((string) ($_GET['specialty'] ?? ''));
        $gov = trim((string) ($_GET['governorate'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));
        $uid = (int) $_SESSION['user_id'];
        $userAppointments = $front->getUserAppointments($uid, (string) ($_SESSION['role'] ?? 'user'));
        $upcomingCount = 0;
        foreach ($userAppointments as $a) {
            if ($a->getStatus() !== 'cancelled' && $a->getAppointmentDate() >= date('Y-m-d')) {
                $upcomingCount++;
            }
        }

        $front->render('directory', [
            'pageTitle'     => 'Annuaire Médecins Med.tn & RDV — Rendezvouya',
            'currentPage'   => 'directory',
            'csrfToken'     => $csrfToken,
            'cartCount'     => $cartCount,
            'doctors'       => $front->getDoctors($spec, $gov, $q),
            'catalog'       => $front->getMedSpecialtyCatalog(),
            'filterSpec'    => $spec,
            'filterGov'     => $gov,
            'filterQuery'   => $q,
            'governorates'  => AuthController::ALLOWED_GOVERNORATES,
            'upcomingCount' => $upcomingCount,
            'userName'      => (string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? '')),
            'userRole'      => (string) ($_SESSION['role'] ?? 'user'),
            'flashSuccess'  => $flashSuccess,
            'errors'        => $flashErrors,
        ], 'layout');
        break;

    case 'book_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->bookAppointment((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=' . (!empty($res['success']) ? 'user_space' : 'directory'), $res);
        }
        header('Location: index.php?action=directory');
        break;

    case 'reschedule_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->rescheduleAppointment((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=user_space', $res);
        }
        header('Location: index.php?action=user_space');
        break;

    case 'cancel_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->cancelAppointment((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=user_space', $res);
        }
        header('Location: index.php?action=user_space');
        break;

    // --- MODULE 3 : CLINIQUES / OFFRES / CANDIDATURES ---
    case 'offers':
        $auth->requireAuth();
        $gov = trim((string) ($_GET['governorate'] ?? ''));
        $front->render('offers', [
            'pageTitle'    => 'Offres Cliniques & Candidatures — Rendezvouya',
            'currentPage'  => 'offers',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'offers'       => $front->getClinicOffers($gov),
            'candidatures' => $front->getUserCandidatures((int) $_SESSION['user_id']),
            'filterGov'    => $gov,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    case 'apply_offer':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->submitCandidature((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=offers', $res);
        }
        header('Location: index.php?action=offers');
        break;

    // --- MODULES 4 & 5 : PARAPHARMACIE / PANIER / PAIEMENT ---
    case 'store':
        $auth->requireAuth();
        $catId = (int) ($_GET['category'] ?? 0);
        $front->render('store', [
            'pageTitle'        => 'Parapharmacie & Paiement — Rendezvouya',
            'currentPage'      => 'store',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'categories'       => $front->getCategories(),
            'products'         => $front->getProducts($catId),
            'selectedCategory' => $catId,
            'cart'             => $front->getCartSummary(),
            'orders'           => $front->getUserOrders((int) $_SESSION['user_id']),
            'governorates'     => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess'     => $flashSuccess,
            'errors'           => $flashErrors,
        ], 'layout');
        break;

    case 'cart_add':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->addToCart((int) ($_POST['product_id'] ?? 0), (int) ($_POST['qty'] ?? 1));
            $redirectWithFlash('index.php?action=store', $res);
        }
        header('Location: index.php?action=store');
        break;

    case 'cart_remove':
        $auth->requireAuth();
        if ($method === 'POST') {
            $front->removeFromCart((int) ($_POST['product_id'] ?? 0));
            $_SESSION['flash_success'] = 'Article retiré du panier.';
        }
        header('Location: index.php?action=store');
        break;

    case 'checkout':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->checkoutOrder((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=store', $res);
        }
        header('Location: index.php?action=store');
        break;

    // --- MODULE 6 : CHAT IA ORIENTATION SYMPTOMES + SECRETAIRE IA ---
    case 'assistant':
        $auth->requireAuth();
        $uid = (int) $_SESSION['user_id'];
        $aiResult = null;
        $errors = $flashErrors;
        if ($method === 'POST') {
            $res = $front->analyzeSymptomsAndOrient($uid, $_POST);
            if (!empty($res['success'])) {
                $aiResult = $res;
            } else {
                $errors = $res['errors'] ?? [];
            }
        }
        $front->render('assistant', [
            'pageTitle'           => 'Assistant Symptômes IA & Secrétaire — Rendezvouya',
            'currentPage'         => 'assistant',
            'csrfToken'           => $csrfToken,
            'cartCount'           => $cartCount,
            'aiResult'            => $aiResult,
            'recentConsultations' => $front->getRecentAiConsultations($uid),
            'errors'              => $errors,
        ], 'layout');
        break;

    // --- BACK OFFICE STRICTEMENT RESERVE AU ROLE 'admin' ---
    case 'admin_space':
        $auth->requireRole('admin');
        $tab = trim((string) ($_GET['tab'] ?? 'users'));
        if (!in_array($tab, ['users', 'rdv', 'clinics', 'store'], true)) {
            $tab = 'users';
        }
        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = trim((string) ($_GET['role_filter'] ?? ''));
        $dashboard = $admin->getDashboardData($search, $roleFilter);

        $admin->render('admin_space', [
            'pageTitle'    => 'Back Office Administration — Rendezvouya',
            'pageHeading'  => 'Gestion Utilisateurs, Rôles & Supervision Modules',
            'activeTab'    => $tab,
            'csrfToken'    => $csrfToken,
            'search'       => $search,
            'roleFilter'   => $roleFilter,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ] + $dashboard, 'layout_admin');
        break;

    case 'admin_user_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->createUserByAdmin($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_user_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->updateUserByAdmin($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_user_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $auth->deleteUserByAdmin((int) ($_POST['user_id'] ?? 0), (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=admin_space&tab=users', $res);
        }
        header('Location: index.php?action=admin_space&tab=users');
        break;

    case 'admin_rdv_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteAppointment((int) ($_POST['appointment_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_category_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createCategory($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_product_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateProduct($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_rdv_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateAppointmentStatus((int) ($_POST['appointment_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
        break;

    case 'admin_offer_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createClinicOffer($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_candidature_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCandidatureStatus((int) ($_POST['candidature_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_product_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createProduct($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_product_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteProduct((int) ($_POST['product_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_order_status':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateOrderStatus((int) ($_POST['order_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    // --- ESPACE MEDECIN : AGENDA & RENDEZ-VOUS PATIENTS ---
    case 'doctor_space':
        $auth->requireRole('doctor');
        $uid = (int) $_SESSION['user_id'];
        $doctor = $auth->findById($uid);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m');
        $front->render('doctor_space', [
            'pageTitle'     => 'Mon Agenda Médecin — Rendezvouya',
            'currentPage'   => 'doctor_space',
            'csrfToken'     => $csrfToken,
            'cartCount'     => $cartCount,
            'doctor'        => $doctor,
            'appointments'  => $front->getUserAppointments($uid, 'doctor'),
            'calendarMonth' => $month,
            'flashSuccess'  => $flashSuccess,
            'errors'        => $flashErrors,
        ], 'layout');
        break;

    case 'doctor_rdv_status':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->updateDoctorAppointmentStatus(
                (int) ($_POST['appointment_id'] ?? 0),
                (int) $_SESSION['user_id'],
                (string) ($_POST['status'] ?? '')
            );
            $redirectWithFlash('index.php?action=doctor_space', $res);
        }
        header('Location: index.php?action=doctor_space');
        break;

    // --- ESPACE CLINIQUE : MEDECINS, OFFRES & CANDIDATURES ---
    case 'clinic_space':
        $auth->requireRole('clinic');
        $uid = (int) $_SESSION['user_id'];
        $clinic = $auth->findById($uid);
        $dash = $front->getClinicDashboardData($clinic);
        $front->render('clinic_space', [
            'pageTitle'    => 'Espace Clinique — Rendezvouya',
            'currentPage'  => 'clinic_space',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'clinic'       => $clinic,
            'doctors'      => $dash['doctors'],
            'offers'       => $dash['offers'],
            'candidatures' => $dash['candidatures'],
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
        break;

    case 'clinic_offer_create':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->createOfferByClinic($clinic, $_POST);
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    case 'clinic_candidature_status':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->updateCandidatureStatusByClinic(
                $clinic,
                (int) ($_POST['candidature_id'] ?? 0),
                (string) ($_POST['status'] ?? '')
            );
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    default:
        header('Location: index.php?action=' . $defaultAction);
        break;
}
