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
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://unpkg.com 'unsafe-inline'; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; script-src 'self' https://unpkg.com https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; img-src 'self' data: https://*.tile.openstreetmap.org https://unpkg.com;");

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
        'admin'     => 'admin_space',
        'doctor'    => 'doctor_space',
        'secretary' => 'secretary_space',
        'clinic'    => 'clinic_space',
        default     => 'directory',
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
            'pageTitle'        => 'Connexion — Rendezvouya MVC',
            'currentPage'      => 'login',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'flashSuccess'     => $flashSuccess,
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
            'pageTitle'        => 'Mot de passe oublié — Rendezvouya MVC',
            'currentPage'      => 'login',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'resetMessage'     => $resetMessage,
        ], 'layout');
        break;

    case 'reset_password':
        $token = trim((string) ($_POST['token'] ?? ($_GET['token'] ?? '')));
        $errors = [];
        if ($method === 'POST') {
            $res = $auth->resetPasswordWithToken($token, $_POST);
            if (!empty($res['success'])) {
                $_SESSION['flash_success'] = (string) ($res['message'] ?? 'Mot de passe mis à jour.');
                header('Location: index.php?action=login');
                exit;
            }
            $errors = $res['errors'] ?? ['Impossible de réinitialiser le mot de passe.'];
        }
        $auth->render('reset_password', [
            'pageTitle'   => 'Nouveau mot de passe — Rendezvouya',
            'currentPage' => 'login',
            'csrfToken'   => $csrfToken,
            'cartCount'   => $cartCount,
            'token'       => $token,
            'tokenValid'  => $auth->isValidResetToken($token),
            'errors'      => $errors,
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
            'pageTitle'        => 'Inscription Sécurisée — Rendezvouya MVC',
            'currentPage'      => 'register',
            'csrfToken'        => $csrfToken,
            'cartCount'        => $cartCount,
            'turnstileSiteKey' => app_env('TURNSTILE_SITE_KEY', ''),
            'errors'           => $errors,
            'old'              => $old,
            'governorates'     => AuthController::ALLOWED_GOVERNORATES,
            'specialties'      => array_keys($front->getMedSpecialtyCatalog()),
            'doctorTitles'     => AuthController::ALLOWED_DOCTOR_TITLES,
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
            'certificates' => $user->getRole() === 'doctor' ? $auth->getDoctorCertificates($uid) : [],
            'tariffInfo'   => $user->getRole() === 'doctor' ? AuthController::getRegulatedConsultationFee($user->getSpecialty()) : null,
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
            $res = $auth->updateUserProfile((int) $_SESSION['user_id'], $_POST, $_FILES);
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'add_certificate':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->addDoctorCertificate((int) $_SESSION['user_id'], $_POST, $_FILES);
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'delete_certificate':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->deleteDoctorCertificate((int) $_SESSION['user_id'], (int) ($_POST['certificate_id'] ?? 0));
            $redirectWithFlash('index.php?action=profile', $res);
        }
        header('Location: index.php?action=profile');
        break;

    case 'doctor_slots':
        header('Content-Type: application/json; charset=UTF-8');
        $docId = (int) ($_GET['doctor_id'] ?? 0);
        $date = trim((string) ($_GET['date'] ?? date('Y-m-d', strtotime('+1 day'))));
        $doc = $auth->findById($docId);
        if ($doc === null || $doc->getRole() !== 'doctor') {
            echo json_encode(['error' => 'Médecin introuvable', 'slots' => []]);
            exit;
        }
        $slotPatientId = (($_SESSION['role'] ?? '') === 'admin' && isset($_GET['patient_id']))
            ? (int) $_GET['patient_id']
            : (int) ($_SESSION['user_id'] ?? 0);
        echo json_encode($front->getDoctorScheduleSlots($docId, $doc->getSpecialty(), $date, $slotPatientId));
        exit;

    case 'doctor_profile':
        $docId = (int) ($_GET['id'] ?? 0);
        $doctor = $auth->findById($docId);
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            header('Location: index.php?action=directory');
            exit;
        }
        $front->render('doctor_profile', [
            'pageTitle'    => $doctor->getDisplayName() . ' — Profil Médecin Rendezvouya',
            'currentPage'  => 'directory',
            'csrfToken'    => $csrfToken,
            'cartCount'    => $cartCount,
            'doctor'       => $doctor,
            'certificates' => $auth->getDoctorCertificates($doctor->getId()),
            'tariffInfo'   => AuthController::getRegulatedConsultationFee($doctor->getSpecialty()),
            'flashSuccess' => $flashSuccess,
            'errors'       => $flashErrors,
        ], 'layout');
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
            'appointments'  => $front->getUserAppointments($uid, 'user'),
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
        // Position GPS utilisateur (depuis ?lat=&lng= ou session, défaut Tunis)
        if (isset($_GET['lat'], $_GET['lng']) && is_numeric($_GET['lat']) && is_numeric($_GET['lng'])) {
            $gLat = (float) $_GET['lat'];
            $gLng = (float) $_GET['lng'];
            if ($gLat >= -90 && $gLat <= 90 && $gLng >= -180 && $gLng <= 180) {
                $_SESSION['user_lat'] = $gLat;
                $_SESSION['user_lng'] = $gLng;
            }
        }
        $hasGps = isset($_SESSION['user_lat'], $_SESSION['user_lng']);
        $userLat = $hasGps ? (float) $_SESSION['user_lat'] : 36.8065;
        $userLng = $hasGps ? (float) $_SESSION['user_lng'] : 10.1815;

        $userAppointments = $front->getUserAppointments($uid, (string) ($_SESSION['role'] ?? 'user'));
        $upcomingCount = 0;
        foreach ($userAppointments as $a) {
            if ($a->getStatus() !== 'cancelled' && $a->getAppointmentDate() >= date('Y-m-d')) {
                $upcomingCount++;
            }
        }

        $front->render('directory', [
            'pageTitle'     => 'Annuaire Médecins & RDV — Rendezvouya',
            'currentPage'   => 'directory',
            'csrfToken'     => $csrfToken,
            'cartCount'     => $cartCount,
            'doctors'       => $front->getDoctors($spec, $gov, $q, $userLat, $userLng),
            'catalog'       => $front->getMedSpecialtyCatalog(),
            'filterSpec'    => $spec,
            'filterGov'     => $gov,
            'filterQuery'   => $q,
            'userLat'       => $userLat,
            'userLng'       => $userLng,
            'hasGps'        => $hasGps,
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

    case 'delete_rdv':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->deleteCancelledAppointment((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['user_id']);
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

    case 'update_candidature':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->updateUserCandidature((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=offers', $res);
        }
        header('Location: index.php?action=offers');
        break;

    case 'delete_candidature':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->deleteUserCandidature((int) $_SESSION['user_id'], (int) ($_POST['candidature_id'] ?? 0));
            $redirectWithFlash('index.php?action=offers', $res);
        }
        header('Location: index.php?action=offers');
        break;

    // --- MODULES 4 & 5 : PARAPHARMACIE / PANIER / PAIEMENT ---
    case 'store':
        $auth->requireAuth();
        $catId = (int) ($_GET['category_id'] ?? ($_GET['category'] ?? 0));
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

    case 'order_update':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->updateUserOrder((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=store', $res);
        }
        header('Location: index.php?action=store');
        break;

    case 'order_delete':
        $auth->requireAuth();
        if ($method === 'POST') {
            $res = $front->deleteUserOrder((int) $_SESSION['user_id'], (int) ($_POST['order_id'] ?? 0));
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
        if (!in_array($tab, ['users', 'rdv', 'clinics', 'store', 'fiches'], true)) {
            $tab = 'users';
        }
        $search = trim((string) ($_GET['q'] ?? ''));
        $roleFilter = trim((string) ($_GET['role_filter'] ?? ''));
        $dashboard = $admin->getDashboardData($search, $roleFilter);
        $viewUserId = (int) ($_GET['view_user'] ?? 0);
        $selectedUserDetail = ($tab === 'users' && $viewUserId > 0) ? $admin->getUserFullDetail($viewUserId) : null;

        $admin->render('admin_space', [
            'pageTitle'          => 'Back Office Administration — Rendezvouya',
            'pageHeading'        => 'Gestion Utilisateurs, Rôles & Supervision Modules',
            'activeTab'          => $tab,
            'csrfToken'          => $csrfToken,
            'search'             => $search,
            'roleFilter'         => $roleFilter,
            'selectedUserDetail' => $selectedUserDetail,
            'governorates' => AuthController::ALLOWED_GOVERNORATES,
            'bloodGroups'  => AuthController::ALLOWED_BLOOD_GROUPS,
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

    case 'admin_rdv_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createAppointment($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=rdv', $res);
        }
        header('Location: index.php?action=admin_space&tab=rdv');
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

    case 'admin_category_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateCategory($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_category_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteCategory((int) ($_POST['category_id'] ?? 0));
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

    case 'admin_offer_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateClinicOffer($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_offer_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteClinicOffer((int) ($_POST['offer_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=clinics', $res);
        }
        header('Location: index.php?action=admin_space&tab=clinics');
        break;

    case 'admin_candidature_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createCandidature($_POST);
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

    case 'admin_candidature_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteCandidature((int) ($_POST['candidature_id'] ?? 0));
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

    case 'admin_order_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteOrder((int) ($_POST['order_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=store', $res);
        }
        header('Location: index.php?action=admin_space&tab=store');
        break;

    case 'admin_fiche_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createFiche($_POST, (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    case 'admin_fiche_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateFiche($_POST, (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    case 'admin_fiche_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteFiche((int) ($_POST['fiche_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    case 'admin_ordonnance_create':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->createOrdonnance($_POST, (int) $_SESSION['user_id']);
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    case 'admin_ordonnance_update':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->updateOrdonnance($_POST);
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    case 'admin_ordonnance_delete':
        $auth->requireRole('admin');
        if ($method === 'POST') {
            $res = $admin->deleteOrdonnance((int) ($_POST['entry_id'] ?? 0));
            $redirectWithFlash('index.php?action=admin_space&tab=fiches', $res);
        }
        header('Location: index.php?action=admin_space&tab=fiches');
        break;

    // --- ESPACE MEDECIN : AGENDA, SECRETAIRE & FICHES PATIENTS ---
    case 'doctor_space':
        $auth->requireRole('doctor');
        $uid = (int) $_SESSION['user_id'];
        $doctor = $auth->findById($uid);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m');
        $tab = (string) ($_GET['tab'] ?? 'agenda');
        if (!in_array($tab, ['agenda', 'fiches', 'secretary'], true)) {
            $tab = 'agenda';
        }
        $ficheSearch = trim((string) ($_GET['fq'] ?? ''));
        $selectedFicheId = (int) ($_GET['fiche_id'] ?? 0);
        $secRecruit = $front->getDoctorSecretaryRecruitment($doctor);

        $front->render('doctor_space', [
            'pageTitle'             => 'Mon Cabinet Médecin — Rendezvouya',
            'currentPage'           => 'doctor_space',
            'doctorTab'             => $tab,
            'csrfToken'             => $csrfToken,
            'cartCount'             => $cartCount,
            'doctor'                => $doctor,
            'appointments'          => $front->getUserAppointments($uid, 'doctor'),
            'secretaries'           => $auth->getDoctorSecretaries($uid),
            'cabinetFiches'         => $front->getCabinetFiches($uid, $ficheSearch),
            'ficheSearch'           => $ficheSearch,
            'selectedFicheId'       => $selectedFicheId,
            'secretaryOffers'       => $secRecruit['offers'],
            'secretaryCandidatures' => $secRecruit['candidatures'],
            'patientsList'          => $front->getSelectablePatientsForCabinet($uid),
            'bloodGroups'           => AuthController::ALLOWED_BLOOD_GROUPS,
            'calendarMonth'         => $month,
            'flashSuccess'          => $flashSuccess,
            'errors'                => $flashErrors,
        ], 'layout');
        break;

    case 'doctor_secretary_offer_create':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $doctor = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->createSecretaryOfferByDoctor($doctor, $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_hire_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $doctor = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->hireSecretaryFromCandidature($doctor, (int) ($_POST['candidature_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_rdv_status':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->updateDoctorAppointmentStatus(
                (int) ($_POST['appointment_id'] ?? 0),
                (int) $_SESSION['user_id'],
                (string) ($_POST['status'] ?? '')
            );
            $redirectWithFlash('index.php?action=doctor_space&tab=agenda', $res);
        }
        header('Location: index.php?action=doctor_space&tab=agenda');
        break;

    case 'doctor_assign_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->assignSecretaryByDoctor((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_link_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->linkExistingSecretaryByEmail((int) $_SESSION['user_id'], (string) ($_POST['secretary_email'] ?? ''));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'doctor_remove_secretary':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $auth->removeSecretaryByDoctor((int) $_SESSION['user_id'], (int) ($_POST['secretary_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=secretary', $res);
        }
        header('Location: index.php?action=doctor_space&tab=secretary');
        break;

    case 'cabinet_save_fiche':
        $auth->requireAuth();
        $role = (string) ($_SESSION['role'] ?? '');
        $uid = (int) $_SESSION['user_id'];
        if ($role === 'doctor') {
            if ($method === 'POST') {
                $res = $front->saveCabinetFiche($uid, $uid, $_POST);
                $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
            }
            header('Location: index.php?action=doctor_space&tab=fiches');
            break;
        } elseif ($role === 'secretary') {
            if ($method === 'POST') {
                $sec = $auth->findById($uid);
                $empDocId = $sec?->getEmployerDoctorId() ?? 0;
                if ($empDocId <= 0) {
                    $redirectWithFlash('index.php?action=secretary_space', ['success' => false, 'errors' => ['Aucun médecin employeur associé.']]);
                }
                $res = $front->saveCabinetFiche($empDocId, $uid, $_POST);
                $redirectWithFlash('index.php?action=secretary_space', $res);
            }
            header('Location: index.php?action=secretary_space');
            break;
        }
        http_response_code(403);
        exit('Accès refusé (403).');

    case 'doctor_add_ordonnance':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->addOrdonnanceEntry((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        }
        header('Location: index.php?action=doctor_space&tab=fiches');
        break;

    case 'doctor_delete_fiche':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->deleteCabinetFiche((int) $_SESSION['user_id'], (int) ($_POST['fiche_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        }
        header('Location: index.php?action=doctor_space&tab=fiches');
        break;

    case 'secretary_delete_fiche':
        $auth->requireRole('secretary');
        if ($method === 'POST') {
            $sec = $auth->findById((int) $_SESSION['user_id']);
            $empDocId = $sec?->getEmployerDoctorId() ?? 0;
            $res = $empDocId > 0
                ? $front->deleteCabinetFiche($empDocId, (int) ($_POST['fiche_id'] ?? 0))
                : ['success' => false, 'errors' => ['Aucun médecin employeur associé.']];
            $redirectWithFlash('index.php?action=secretary_space', $res);
        }
        header('Location: index.php?action=secretary_space');
        break;

    case 'doctor_update_ordonnance':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->updateOrdonnanceEntry((int) $_SESSION['user_id'], $_POST);
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        }
        header('Location: index.php?action=doctor_space&tab=fiches');
        break;

    case 'doctor_delete_ordonnance':
        $auth->requireRole('doctor');
        if ($method === 'POST') {
            $res = $front->deleteOrdonnanceEntry((int) $_SESSION['user_id'], (int) ($_POST['entry_id'] ?? 0));
            $redirectWithFlash('index.php?action=doctor_space&tab=fiches', $res);
        }
        header('Location: index.php?action=doctor_space&tab=fiches');
        break;

    // --- ESPACE SECRETAIRE : AGENDA DU MEDECIN & FICHES ADMINISTRATIVES ---
    case 'secretary_space':
        $auth->requireRole('secretary');
        $uid = (int) $_SESSION['user_id'];
        $secretary = $auth->findById($uid);
        $empDocId = $secretary?->getEmployerDoctorId() ?? 0;
        $employerDoctor = $empDocId > 0 ? $auth->findById($empDocId) : null;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? (string) $_GET['month'] : date('Y-m');
        $front->render('secretary_space', [
            'pageTitle'      => 'Espace Secrétaire Médicale — Rendezvouya',
            'currentPage'    => 'secretary_space',
            'csrfToken'      => $csrfToken,
            'cartCount'      => $cartCount,
            'secretary'      => $secretary,
            'employerDoctor' => $employerDoctor,
            'appointments'   => $empDocId > 0 ? $front->getUserAppointments($empDocId, 'doctor') : [],
            'cabinetFiches'  => $empDocId > 0 ? $front->getCabinetFiches($empDocId) : [],
            'patientsList'   => $empDocId > 0 ? $front->getSelectablePatientsForCabinet($empDocId) : [],
            'bloodGroups'    => AuthController::ALLOWED_BLOOD_GROUPS,
            'calendarMonth'  => $month,
            'flashSuccess'   => $flashSuccess,
            'errors'         => $flashErrors,
        ], 'layout');
        break;

    case 'secretary_rdv_status':
        $auth->requireRole('secretary');
        if ($method === 'POST') {
            $sec = $auth->findById((int) $_SESSION['user_id']);
            $empDocId = $sec?->getEmployerDoctorId() ?? 0;
            $res = $empDocId > 0
                ? $front->updateDoctorAppointmentStatus((int) ($_POST['appointment_id'] ?? 0), $empDocId, (string) ($_POST['status'] ?? ''))
                : ['success' => false, 'errors' => ['Aucun médecin associé à votre compte.']];
            $redirectWithFlash('index.php?action=secretary_space', $res);
        }
        header('Location: index.php?action=secretary_space');
        break;

    // --- ESPACE CLINIQUE : MEDECINS, OFFRES & CANDIDATURES ---
    case 'clinic_space':
        $auth->requireRole('clinic');
        $uid = (int) $_SESSION['user_id'];
        $clinic = $auth->findById($uid);
        $dash = $front->getClinicDashboardData($clinic);
        $viewCandId = (int) ($_GET['view_cand'] ?? 0);
        $selectedCandDetail = $viewCandId > 0 ? $front->getClinicCandidatureDetail($clinic, $viewCandId) : null;
        $front->render('clinic_space', [
            'pageTitle'          => 'Espace Clinique — Rendezvouya',
            'currentPage'        => 'clinic_space',
            'csrfToken'          => $csrfToken,
            'cartCount'          => $cartCount,
            'clinic'             => $clinic,
            'doctors'            => $dash['doctors'],
            'offers'             => $dash['offers'],
            'candidatures'       => $dash['candidatures'],
            'selectedCandDetail' => $selectedCandDetail,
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

    case 'clinic_offer_update':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->updateOfferByClinic($clinic, $_POST);
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    case 'clinic_offer_delete':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->deleteOfferByClinic($clinic, (int) ($_POST['offer_id'] ?? 0));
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

    case 'clinic_candidature_delete':
        $auth->requireRole('clinic');
        if ($method === 'POST') {
            $clinic = $auth->findById((int) $_SESSION['user_id']);
            $res = $front->deleteCandidatureByClinic($clinic, (int) ($_POST['candidature_id'] ?? 0));
            $redirectWithFlash('index.php?action=clinic_space', $res);
        }
        header('Location: index.php?action=clinic_space');
        break;

    default:
        header('Location: index.php?action=' . $defaultAction);
        break;
}
