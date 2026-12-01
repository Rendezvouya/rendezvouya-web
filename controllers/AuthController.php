<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/Controller.php';

/**
 * AuthController — Authentification, Sécurité Sessions/CSRF, RBAC & CRUD Complet Utilisateurs (Workshop 1 + Module 1)
 */
class AuthController extends Controller
{
    private PDO $db;

    public const ALLOWED_ROLES = ['user', 'doctor', 'secretary', 'clinic', 'admin'];
    public const REGISTER_ROLES = ['user', 'doctor', 'clinic'];
    public const ALLOWED_DOCTOR_TITLES = ['Dr.', 'Pr.'];
    public const ALLOWED_CNAM_MODES = ['Conventionné CNAM', 'Tiers Payant CNAM', 'Remboursement Direct', 'Non conventionné'];
    public const ALLOWED_BLOOD_GROUPS = ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    public const ALLOWED_GOVERNORATES = [
        'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan',
        'Bizerte', 'Béja', 'Jendouba', 'Kef', 'Siliana', 'Sousse',
        'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
        'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili',
    ];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * Tarif officiel réglementé par le Conseil National de l'Ordre des Médecins (CNOM Tunisie).
     * Le médecin ne fixe pas librement son tarif : il dépend de sa catégorie (C, CS, CNPSY, PSY).
     */
    public static function getRegulatedConsultationFee(string $specialty): array
    {
        $spec = mb_strtolower(trim($specialty), 'UTF-8');
        if ($spec === '' || str_contains($spec, 'général') || str_contains($spec, 'general')) {
            return [
                'fee'      => 50.0,
                'code'     => 'C',
                'range'    => '40 – 55 TND',
                'category' => 'Médecin Généraliste',
            ];
        }
        if (str_contains($spec, 'psychothér') || str_contains($spec, 'psychother')) {
            return [
                'fee'      => 120.0,
                'code'     => 'PSY',
                'range'    => '80 – 120 TND',
                'category' => 'Psychothérapeute',
            ];
        }
        if (str_contains($spec, 'psych') || str_contains($spec, 'neuro')) {
            return [
                'fee'      => 100.0,
                'code'     => 'CNPSY',
                'range'    => '60 – 120 TND',
                'category' => 'Psychiatre / Neurologue',
            ];
        }
        return [
            'fee'      => 80.0,
            'code'     => 'CS',
            'range'    => '55 – 80 TND',
            'category' => 'Médecin Spécialiste',
        ];
    }

    // ------------------------------------------------------------------------
    // CONTRÔLE D'ACCÈS & SÉCURITÉ CSRF (Workshop 1)
    // ------------------------------------------------------------------------

    public function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id'], $_SESSION['role']) && (int) $_SESSION['user_id'] > 0;
    }

    public function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    public function hasRole(string $role): bool
    {
        return $this->isAuthenticated() && ($_SESSION['role'] ?? '') === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return $this->isAuthenticated() && in_array($_SESSION['role'] ?? '', $roles, true);
    }

    public function requireRole(string $role): void
    {
        $this->requireAuth();
        if (!$this->hasRole($role)) {
            http_response_code(403);
            exit('Accès refusé (403) : vous ne disposez pas des permissions requises pour cet espace.');
        }
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($token) || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    /**
     * Vérification serveur Cloudflare Turnstile (Siteverify).
     * Fail-closed si TURNSTILE_SECRET est configuré.
     */
    public function verifyTurnstile(?string $token, string $expectedAction): bool
    {
        $secret = app_env('TURNSTILE_SECRET', '');
        if ($secret === '') {
            return true;
        }
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        $clientIp = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
        $payload = http_build_query([
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => $clientIp,
        ]);

        $raw = false;
        if (function_exists('curl_init')) {
            $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => $payload,
                    'timeout' => 8,
                ],
            ]);
            $raw = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
        }

        if (!is_string($raw) || $raw === '') {
            return false;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['success'])) {
            return false;
        }
        if ($expectedAction !== '' && isset($data['action']) && $data['action'] !== '' && $data['action'] !== $expectedAction) {
            return false;
        }
        return true;
    }

    // ------------------------------------------------------------------------
    // INSCRIPTION, CONNEXION & DÉCONNEXION
    // ------------------------------------------------------------------------

    private function stripDoctorPrefix(string $fullName): string
    {
        return trim((string) preg_replace('/^(Dr\.?|Pr\.?|Docteur|Professeur)\s+/iu', '', $fullName));
    }

    public function register(array $post): array
    {
        $errors = [];
        if (!$this->verifyTurnstile(is_string($post['cf-turnstile-response'] ?? null) ? $post['cf-turnstile-response'] : null, 'register')) {
            $errors[] = 'Vérification anti-bot Cloudflare Turnstile échouée. Veuillez réessayer.';
        }
        $username = trim((string) ($post['username'] ?? ''));
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $phone = trim((string) ($post['phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $role = trim((string) ($post['role'] ?? 'user'));
        $doctorTitle = trim((string) ($post['doctor_title'] ?? 'Dr.'));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $fee = (float) ($post['consultation_fee'] ?? 60.0);
        $password = (string) ($post['password'] ?? '');
        $confirm = (string) ($post['password_confirm'] ?? '');

        if (!in_array($role, self::REGISTER_ROLES, true)) {
            $errors[] = 'Type de compte non autorisé. Choisissez Patient, Médecin ou Clinique.';
            $role = 'user';
        }
        if ($role === 'doctor') {
            if (!in_array($doctorTitle, self::ALLOWED_DOCTOR_TITLES, true)) {
                $errors[] = 'Veuillez choisir un titre valide (Dr. ou Pr.).';
                $doctorTitle = 'Dr.';
            }
            $fullName = $this->stripDoctorPrefix($fullName);
            if ($specialty === '') {
                $errors[] = 'La spécialité est obligatoire pour un compte médecin.';
            }
            // Tarif automatiquement imposé selon la grille officielle CNOM Tunisie
            $fee = self::getRegulatedConsultationFee($specialty)['fee'];
        } else {
            $doctorTitle = '';
            $specialty = $role === 'clinic' ? ($specialty !== '' ? $specialty : 'Clinique Pluridisciplinaire') : '';
            $fee = 0.0;
        }

        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Le nom d\'utilisateur doit contenir entre 3 et 50 caractères (lettres, chiffres, _ ou -).';
        }
        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120) {
            $errors[] = 'Le nom complet est obligatoire (minimum 3 caractères).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        if ($phone !== '' && !preg_match('/^[0-9\s\+\-]{8,20}$/', $phone)) {
            $errors[] = 'Numéro de téléphone invalide (minimum 8 chiffres).';
        }
        if (!in_array($governorate, self::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (empty($errors) && $this->existsByEmailOrUsername($email, $username)) {
            $errors[] = 'Un compte utilise déjà cet email ou ce nom d\'utilisateur.';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
                'old'     => [
                    'username'         => $username,
                    'full_name'        => $fullName,
                    'email'            => $email,
                    'phone'            => $phone,
                    'governorate'      => $governorate,
                    'role'             => $role,
                    'doctor_title'     => $doctorTitle ?: 'Dr.',
                    'specialty'        => $specialty,
                    'consultation_fee' => $fee,
                ],
            ];
        }

        // SÉCURITÉ : Seuls 'user', 'doctor' et 'clinic' sont autorisés (jamais 'admin').
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, doctor_title, full_name, phone, governorate, specialty, consultation_fee)
             VALUES (:username, :email, :password, :role, :doctor_title, :full_name, :phone, :governorate, :specialty, :fee)'
        );
        $stmt->execute([
            ':username'     => $username,
            ':email'        => $email,
            ':password'     => $hashedPassword,
            ':role'         => $role,
            ':doctor_title' => $doctorTitle,
            ':full_name'    => $fullName,
            ':phone'        => preg_replace('/\s+/', '', $phone),
            ':governorate'  => $governorate,
            ':specialty'    => $specialty,
            ':fee'          => $fee,
        ]);

        $newId = (int) $this->db->lastInsertId();
        $roleLabel = match ($role) {
            'doctor' => 'Médecin (' . $doctorTitle . ')',
            'clinic' => 'Clinique',
            default  => 'Patient',
        };
        $this->logHistory($newId, 'AUTH_REGISTER', "Inscription réussie en tant que {$roleLabel} sur Rendezvouya");

        return ['success' => true, 'user_id' => $newId];
    }

    public function requestPasswordReset(array $post): array
    {
        $email = trim((string) ($post['email'] ?? ''));

        if (!$this->verifyTurnstile(is_string($post['cf-turnstile-response'] ?? null) ? $post['cf-turnstile-response'] : null, 'forgot_password')) {
            return [
                'success' => false,
                'errors'  => ['Vérification anti-bot Cloudflare Turnstile échouée. Veuillez réessayer.'],
                'old'     => ['email' => $email],
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'errors'  => ['Veuillez saisir une adresse email valide pour recevoir le lien de réinitialisation.'],
                'old'     => ['email' => $email],
            ];
        }

        $user = $this->findByEmail($email);
        if ($user !== null) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            $stmt = $this->db->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:uid, :hash, :exp)'
            );
            $stmt->execute([
                ':uid'  => $user->getId(),
                ':hash' => $tokenHash,
                ':exp'  => $expiresAt,
            ]);

            $resetUrl = app_base_url() . '/index.php?action=reset_password&token=' . urlencode($rawToken);
            $safeName = htmlspecialchars($user->getDisplayName(), ENT_QUOTES, 'UTF-8');
            $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
            $html = "
                <div style=\"font-family:Inter,Arial,sans-serif;max-width:540px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:10px;\">
                    <h2 style=\"color:#b91c1c;margin-top:0;\">Rendezvouya — Réinitialisation de mot de passe</h2>
                    <p>Bonjour <strong>{$safeName}</strong>,</p>
                    <p>Vous avez demandé à réinitialiser votre mot de passe. Cliquez sur le bouton ci-dessous (valable 1 heure) :</p>
                    <p style=\"margin:24px 0;\">
                        <a href=\"{$safeUrl}\" style=\"background:#b91c1c;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;font-weight:600;display:inline-block;\">
                            Réinitialiser mon mot de passe
                        </a>
                    </p>
                    <p style=\"font-size:12px;color:#64748b;\">Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email.</p>
                </div>";

            $mailRes = Mailer::sendHtml($email, 'Réinitialisation de votre mot de passe — Rendezvouya', $html);
            if (empty($mailRes['sent'])) {
                error_log('SMTP reset email failed: ' . ($mailRes['error'] ?? 'unknown'));
            }

            $this->logHistory(
                $user->getId(),
                'PASSWORD_RESET_REQUEST',
                'Demande de réinitialisation du mot de passe envoyée à ' . $email
            );
        }

        return [
            'success' => true,
            'email'   => $email,
            'message' => "Si un compte existe pour « {$email} », un email contenant le lien de réinitialisation (valable 1 heure) vient d'être envoyé.",
        ];
    }

    public function isValidResetToken(string $rawToken): bool
    {
        if (strlen($rawToken) < 32) {
            return false;
        }
        $stmt = $this->db->prepare(
            'SELECT id FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([':hash' => hash('sha256', $rawToken)]);
        return (bool) $stmt->fetch();
    }

    public function resetPasswordWithToken(string $rawToken, array $post): array
    {
        $password = (string) ($post['password'] ?? '');
        $confirm = (string) ($post['password_confirm'] ?? '');
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        $stmt = $this->db->prepare(
            'SELECT id, user_id FROM password_resets WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([':hash' => hash('sha256', $rawToken)]);
        $row = $stmt->fetch();

        if (!$row) {
            $errors[] = 'Lien de réinitialisation invalide ou expiré.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->db->prepare('UPDATE users SET password = :pw WHERE id = :uid')
            ->execute([':pw' => password_hash($password, PASSWORD_DEFAULT), ':uid' => (int) $row['user_id']]);

        $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')
            ->execute([':id' => (int) $row['id']]);

        $this->logHistory((int) $row['user_id'], 'PASSWORD_RESET_DONE', 'Mot de passe réinitialisé via lien email SMTP');
        return ['success' => true, 'message' => 'Votre mot de passe a été modifié. Vous pouvez vous connecter.'];
    }

    public function login(array $post): array
    {
        $email = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');

        if (!$this->verifyTurnstile(is_string($post['cf-turnstile-response'] ?? null) ? $post['cf-turnstile-response'] : null, 'login')) {
            return [
                'success' => false,
                'errors'  => ['Vérification anti-bot Cloudflare Turnstile échouée. Veuillez réessayer.'],
                'old'     => ['email' => $email],
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return [
                'success' => false,
                'errors'  => ['Veuillez saisir une adresse email valide et un mot de passe.'],
                'old'     => ['email' => $email],
            ];
        }

        $user = $this->findByEmail($email);
        if ($user === null || !password_verify($password, $user->getPassword())) {
            // SÉCURITÉ : Message volontairement générique pour éviter l'énumération d'emails.
            return [
                'success' => false,
                'errors'  => ['Email ou mot de passe incorrect.'],
                'old'     => ['email' => $email],
            ];
        }

        // Rehash automatique si l'algorithme par défaut évolue
        if (password_needs_rehash($user->getPassword(), PASSWORD_DEFAULT)) {
            $rehashStmt = $this->db->prepare('UPDATE users SET password = :pw WHERE id = :id');
            $rehashStmt->execute([':pw' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user->getId()]);
        }

        // SÉCURITÉ : Prévention du détournement / fixation de session
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['full_name'] = $user->getDisplayName();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']);

        $this->logHistory($user->getId(), 'AUTH_LOGIN', 'Connexion sécurisée (' . $user->getRole() . ')');

        return ['success' => true, 'role' => $user->getRole()];
    }

    public function logout(): void
    {
        if ($this->isAuthenticated()) {
            $this->logHistory((int) $_SESSION['user_id'], 'AUTH_LOGOUT', 'Déconnexion explicite');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }

    // ------------------------------------------------------------------------
    // REQUETES READ UTILISATEURS & STATISTIQUES
    // ------------------------------------------------------------------------

    public function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function existsByEmailOrUsername(string $email, string $username, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM users WHERE (email = :email OR username = :username) AND id != :exclude_id'
        );
        $stmt->execute([
            ':email'      => $email,
            ':username'   => $username,
            ':exclude_id' => $excludeId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return UserModel[]
     */
    public function getAllUsers(string $search = '', string $roleFilter = ''): array
    {
        $sql = 'SELECT * FROM users WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (username LIKE :q1 OR email LIKE :q2 OR full_name LIKE :q3 OR specialty LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        if ($roleFilter !== '' && in_array($roleFilter, self::ALLOWED_ROLES, true)) {
            $sql .= ' AND role = :role';
            $params[':role'] = $roleFilter;
        }

        $sql .= ' ORDER BY id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $users = [];
        foreach ($rows as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    public function countByRole(string $role): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
        $stmt->execute([':role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function countAllUsers(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM users');
        return (int) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------------
    // CRUD COMPLET ADMIN : CREATE / UPDATE / DELETE UTILISATEURS & ROLES
    // ------------------------------------------------------------------------

    public function createUserByAdmin(array $post): array
    {
        $errors = [];
        $username = trim((string) ($post['username'] ?? ''));
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $role = trim((string) ($post['role'] ?? 'user'));
        $doctorTitle = trim((string) ($post['doctor_title'] ?? 'Dr.'));
        $phone = trim((string) ($post['phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $cnamMode = trim((string) ($post['cnam_mode'] ?? 'Conventionné CNAM'));
        $fee = (float) ($post['consultation_fee'] ?? 60.0);

        if ($role === 'doctor') {
            if (!in_array($doctorTitle, self::ALLOWED_DOCTOR_TITLES, true)) {
                $doctorTitle = 'Dr.';
            }
            $fullName = $this->stripDoctorPrefix($fullName);
            $fee = self::getRegulatedConsultationFee($specialty)['fee'];
        } else {
            $doctorTitle = '';
            $fee = 0.0;
        }

        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Nom d\'utilisateur invalide (3-50 caractères alphanumériques, _ ou -).';
        }
        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Le nom complet est requis (min 3 caractères).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe initial doit contenir au moins 8 caractères.';
        }
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            $errors[] = 'Rôle utilisateur non autorisé.';
        }
        if ($role === 'doctor' && $specialty === '') {
            $errors[] = 'La spécialité est obligatoire pour un compte médecin.';
        }
        if (!in_array($governorate, self::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }
        if ($fee < 0 || $fee > 500) {
            $errors[] = 'Le tarif de consultation doit être compris entre 0 et 500 TND.';
        }

        if (empty($errors) && $this->existsByEmailOrUsername($email, $username)) {
            $errors[] = 'Email ou nom d\'utilisateur déjà utilisé.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, doctor_title, full_name, phone, governorate, specialty, cnam_mode, consultation_fee)
             VALUES (:username, :email, :password, :role, :doctor_title, :full_name, :phone, :governorate, :specialty, :cnam_mode, :fee)'
        );
        $stmt->execute([
            ':username'     => $username,
            ':email'        => $email,
            ':password'     => password_hash($password, PASSWORD_DEFAULT),
            ':role'         => $role,
            ':doctor_title' => $doctorTitle,
            ':full_name'    => $fullName,
            ':phone'        => $phone,
            ':governorate'  => $governorate,
            ':specialty'    => $specialty,
            ':cnam_mode'    => $cnamMode,
            ':fee'          => $fee,
        ]);

        return ['success' => true, 'message' => "Utilisateur « {$username} » créé avec le rôle {$role}."];
    }

    public function updateUserByAdmin(array $post): array
    {
        $id = (int) ($post['user_id'] ?? 0);
        $existing = $this->findById($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['Utilisateur introuvable.']];
        }

        $errors = [];
        $username = trim((string) ($post['username'] ?? $existing->getUsername()));
        $fullName = trim((string) ($post['full_name'] ?? $existing->getFullName()));
        $email = trim((string) ($post['email'] ?? $existing->getEmail()));
        $role = trim((string) ($post['role'] ?? $existing->getRole()));
        $doctorTitle = trim((string) ($post['doctor_title'] ?? $existing->getDoctorTitle()));
        $phone = trim((string) ($post['phone'] ?? ''));

        if ($role === 'doctor') {
            if (!in_array($doctorTitle, self::ALLOWED_DOCTOR_TITLES, true)) {
                $doctorTitle = 'Dr.';
            }
            $fullName = $this->stripDoctorPrefix($fullName);
            $fee = self::getRegulatedConsultationFee($specialty)['fee'];
        } else {
            $doctorTitle = '';
            $fee = 0.0;
        }
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $fee = $role === 'doctor' ? self::getRegulatedConsultationFee($specialty)['fee'] : 0.0;
        $newPassword = (string) ($post['new_password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Nom d\'utilisateur invalide.';
        }
        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Nom complet invalide.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        }
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            $errors[] = 'Rôle invalide.';
        }
        if ($existing->getRole() === 'admin' && $role !== 'admin' && $this->countByRole('admin') <= 1) {
            $errors[] = 'Impossible de rétrograder le dernier administrateur du système.';
        }
        if ($newPassword !== '' && strlen($newPassword) < 8) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if (empty($errors) && $this->existsByEmailOrUsername($email, $username, $id)) {
            $errors[] = 'Un autre compte utilise déjà cet email ou ce nom d\'utilisateur.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if (!in_array($governorate, self::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }

        $sql = 'UPDATE users
                SET username = :username,
                    full_name = :full_name,
                    email = :email,
                    role = :role,
                    doctor_title = :doctor_title,
                    phone = :phone,
                    governorate = :governorate,
                    specialty = :specialty,
                    consultation_fee = :fee';
        $params = [
            ':username'     => $username,
            ':full_name'    => $fullName,
            ':email'        => $email,
            ':role'         => $role,
            ':doctor_title' => $doctorTitle,
            ':phone'        => $phone,
            ':governorate'  => $governorate,
            ':specialty'    => $specialty,
            ':fee'          => $fee,
            ':id'           => $id,
        ];

        if ($newPassword !== '') {
            $sql .= ', password = :password';
            $params[':password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->logHistory($id, 'ADMIN_USER_UPDATE', "Profil mis à jour par l'administrateur (Rôle : {$role})");

        return ['success' => true, 'message' => "Utilisateur #{$id} (« {$username} ») mis à jour avec succès."];
    }

    public function deleteUserByAdmin(int $targetUserId, int $currentAdminId): array
    {
        if ($targetUserId <= 0) {
            return ['success' => false, 'errors' => ['Identifiant utilisateur invalide.']];
        }
        if ($targetUserId === $currentAdminId) {
            return ['success' => false, 'errors' => ['Sécurité : vous ne pouvez pas supprimer votre propre compte administrateur connecté.']];
        }

        $user = $this->findById($targetUserId);
        if ($user === null) {
            return ['success' => false, 'errors' => ['Utilisateur introuvable.']];
        }
        if ($user->getRole() === 'admin' && $this->countByRole('admin') <= 1) {
            return ['success' => false, 'errors' => ['Impossible de supprimer le dernier administrateur actif.']];
        }

        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $targetUserId]);

        return ['success' => true, 'message' => 'Utilisateur « ' . $user->getUsername() . ' » supprimé définitivement.'];
    }

    // ------------------------------------------------------------------------
    // MODULE 1 FRONT OFFICE : PROFIL UTILISATEUR, FICHE MEDICALE & HISTORIQUE
    // ------------------------------------------------------------------------

    public function updateUserProfile(int $userId, array $post, array $files = []): array
    {
        $existing = $this->findById($userId);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['Utilisateur introuvable.']];
        }

        $errors = [];
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $phone = trim((string) ($post['phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? $existing->getGovernorate()));
        $address = trim((string) ($post['address'] ?? $existing->getAddress()));
        $bio = trim((string) ($post['bio'] ?? $existing->getBio()));
        $latRaw = trim((string) ($post['latitude'] ?? ''));
        $lngRaw = trim((string) ($post['longitude'] ?? ''));
        $latitude = $latRaw !== '' && is_numeric($latRaw) ? (float) $latRaw : $existing->getLatitude();
        $longitude = $lngRaw !== '' && is_numeric($lngRaw) ? (float) $lngRaw : $existing->getLongitude();

        $doctorTitle = $existing->getRole() === 'doctor'
            ? trim((string) ($post['doctor_title'] ?? ($existing->getDoctorTitle() ?: 'Dr.')))
            : '';
        $specialty = $existing->getRole() === 'doctor'
            ? trim((string) ($post['specialty'] ?? $existing->getSpecialty()))
            : $existing->getSpecialty();
        $cnamMode = $existing->getRole() === 'doctor'
            ? trim((string) ($post['cnam_mode'] ?? $existing->getCnamMode()))
            : $existing->getCnamMode();
        // Tarif réglementé par l'État / CNOM (jamais saisi librement par le médecin)
        $fee = $existing->getRole() === 'doctor'
            ? self::getRegulatedConsultationFee($specialty)['fee']
            : 0.0;

        $currentPassword = (string) ($post['current_password'] ?? '');
        $newPassword = (string) ($post['new_password'] ?? '');
        $confirmPassword = (string) ($post['new_password_confirm'] ?? '');

        if ($existing->getRole() === 'doctor') {
            $fullName = $this->stripDoctorPrefix($fullName);
            if (!in_array($doctorTitle, self::ALLOWED_DOCTOR_TITLES, true)) {
                $errors[] = 'Titre invalide. Veuillez choisir Dr. ou Pr.';
            }
            if ($specialty === '') {
                $errors[] = 'La spécialité est obligatoire pour un médecin.';
            }
            if (!in_array($cnamMode, self::ALLOWED_CNAM_MODES, true)) {
                $cnamMode = 'Conventionné CNAM';
            }
        }

        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120) {
            $errors[] = 'Le nom complet doit comporter entre 3 et 120 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        $cleanPhone = preg_replace('/\s+/', '', $phone);
        if ($cleanPhone !== '' && !preg_match('/^[0-9]{8}$/', $cleanPhone)) {
            $errors[] = 'Le numéro de téléphone tunisien doit comporter exactement 8 chiffres.';
        }
        if (!in_array($governorate, self::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }
        if (empty($errors) && $this->existsByEmailOrUsername($email, $existing->getUsername(), $userId)) {
            $errors[] = 'Cette adresse email est déjà utilisée par un autre compte.';
        }

        if ($newPassword !== '' || $confirmPassword !== '') {
            if ($currentPassword === '' || !password_verify($currentPassword, $existing->getPassword())) {
                $errors[] = 'Le mot de passe actuel est incorrect.';
            }
            if (strlen($newPassword) < 8) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
            }
        }

        $avatarPath = $existing->getAvatarPath();
        if (empty($errors) && isset($files['avatar']) && is_array($files['avatar']) && ($files['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = $this->handleImageUpload($files['avatar'], 'avatars', $errors);
            if ($uploaded !== null) {
                $avatarPath = $uploaded;
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $sql = 'UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    phone = :phone,
                    governorate = :governorate,
                    address = :address,
                    latitude = :lat,
                    longitude = :lng,
                    bio = :bio,
                    avatar_path = :avatar,
                    doctor_title = :doctor_title,
                    specialty = :specialty,
                    cnam_mode = :cnam_mode,
                    consultation_fee = :fee';
        $params = [
            ':full_name'    => $fullName,
            ':email'        => $email,
            ':phone'        => $cleanPhone,
            ':governorate'  => $governorate,
            ':address'      => $address,
            ':lat'          => $latitude,
            ':lng'          => $longitude,
            ':bio'          => $bio,
            ':avatar'       => $avatarPath,
            ':doctor_title' => $doctorTitle,
            ':specialty'    => $specialty,
            ':cnam_mode'    => $cnamMode,
            ':fee'          => $fee,
            ':id'           => $userId,
        ];

        if ($newPassword !== '') {
            $sql .= ', password = :password';
            $params[':password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $displayName = ($existing->getRole() === 'doctor' && $doctorTitle !== '')
            ? ($doctorTitle . ' ' . $fullName)
            : $fullName;
        $_SESSION['full_name'] = $displayName;

        $this->logHistory($userId, 'PROFILE_UPDATE', 'Mise à jour du profil (' . $displayName . ')');

        return ['success' => true, 'message' => 'Votre profil a été mis à jour avec succès.'];
    }

    public function updatePatientFiche(int $userId, array $post): array
    {
        $errors = [];
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $phone = trim((string) ($post['phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $bloodGroup = trim((string) ($post['blood_group'] ?? ''));
        $allergies = trim((string) ($post['allergies'] ?? ''));
        $chronicConditions = trim((string) ($post['chronic_conditions'] ?? ''));

        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Le nom complet doit comporter au moins 3 caractères.';
        }
        if ($phone !== '' && !preg_match('/^[0-9]{8}$/', preg_replace('/\s+/', '', $phone))) {
            $errors[] = 'Le numéro de téléphone tunisien doit comporter exactement 8 chiffres.';
        }
        if (!in_array($bloodGroup, self::ALLOWED_BLOOD_GROUPS, true)) {
            $errors[] = 'Groupe sanguin invalide.';
        }
        if (!in_array($governorate, self::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE users
             SET full_name = :full_name,
                 phone = :phone,
                 governorate = :governorate,
                 blood_group = :blood_group,
                 allergies = :allergies,
                 chronic_conditions = :chronic
             WHERE id = :id'
        );
        $stmt->execute([
            ':full_name'   => $fullName,
            ':phone'       => preg_replace('/\s+/', '', $phone),
            ':governorate' => $governorate,
            ':blood_group' => $bloodGroup,
            ':allergies'   => $allergies,
            ':chronic'     => $chronicConditions,
            ':id'          => $userId,
        ]);

        $_SESSION['full_name'] = $fullName;
        $this->logHistory($userId, 'FICHE_UPDATE', 'Mise à jour de la fiche santé (Groupe: ' . ($bloodGroup ?: 'Non renseigné') . ')');

        return ['success' => true, 'message' => 'Votre fiche médicale et vos coordonnées ont été enregistrées.'];
    }

    public function getUserHistory(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT action_type, description, created_at
             FROM user_history
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT 15'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function logHistory(int $userId, string $actionType, string $description): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_history (user_id, action_type, description)
             VALUES (:user_id, :action_type, :description)'
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':action_type' => mb_substr($actionType, 0, 60),
            ':description' => mb_substr($description, 0, 255),
        ]);
    }

    // ------------------------------------------------------------------------
    // UPLOAD SECURISE D'IMAGES (PHOTO DE PROFIL & CERTIFICATS MEDECIN)
    // ------------------------------------------------------------------------

    private function handleImageUpload(array $file, string $subDir, array &$errors): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors[] = 'Erreur lors du téléversement du fichier image.';
            return null;
        }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $errors[] = 'L\'image ne doit pas dépasser 2 Mo.';
            return null;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            $errors[] = 'Format d\'image non supporté (JPG, PNG ou WEBP uniquement).';
            return null;
        }

        $targetDir = __DIR__ . '/../uploads/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $errors[] = 'Impossible de créer le dossier d\'uploads.';
            return null;
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $destPath = $targetDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            $errors[] = 'Impossible d\'enregistrer l\'image sur le serveur.';
            return null;
        }

        return 'uploads/' . $subDir . '/' . $filename;
    }

    public function getDoctorCertificates(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM doctor_certificates WHERE doctor_id = :did ORDER BY id DESC'
        );
        $stmt->execute([':did' => $doctorId]);
        return $stmt->fetchAll();
    }

    public function addDoctorCertificate(int $doctorId, array $post, array $files): array
    {
        $doctor = $this->findById($doctorId);
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            return ['success' => false, 'errors' => ['Accès réservé aux médecins.']];
        }

        $errors = [];
        $title = trim((string) ($post['cert_title'] ?? ''));
        $institution = trim((string) ($post['cert_institution'] ?? ''));
        $year = trim((string) ($post['cert_year'] ?? ''));

        if (mb_strlen($title) < 3) {
            $errors[] = 'L\'intitulé du diplôme ou certificat est requis (min 3 caractères).';
        }
        if (!isset($files['cert_image']) || !is_array($files['cert_image']) || ($files['cert_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Veuillez sélectionner une image (JPG, PNG ou WEBP) du certificat.';
        }

        $imagePath = null;
        if (empty($errors)) {
            $imagePath = $this->handleImageUpload($files['cert_image'], 'certificates', $errors);
        }

        if (!empty($errors) || $imagePath === null) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO doctor_certificates (doctor_id, title, institution, year_obtained, image_path)
             VALUES (:did, :title, :inst, :yr, :img)'
        );
        $stmt->execute([
            ':did'   => $doctorId,
            ':title' => mb_substr($title, 0, 150),
            ':inst'  => mb_substr($institution, 0, 150),
            ':yr'    => mb_substr($year, 0, 10),
            ':img'   => $imagePath,
        ]);

        $this->logHistory($doctorId, 'CERT_ADD', "Ajout du certificat : {$title}");
        return ['success' => true, 'message' => 'Certificat ajouté à votre profil professionnel.'];
    }

    public function deleteDoctorCertificate(int $doctorId, int $certId): array
    {
        $stmt = $this->db->prepare(
            'SELECT image_path FROM doctor_certificates WHERE id = :id AND doctor_id = :did'
        );
        $stmt->execute([':id' => $certId, ':did' => $doctorId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Certificat introuvable.']];
        }

        $del = $this->db->prepare('DELETE FROM doctor_certificates WHERE id = :id AND doctor_id = :did');
        $del->execute([':id' => $certId, ':did' => $doctorId]);

        $fullPath = __DIR__ . '/../' . (string) $row['image_path'];
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        return ['success' => true, 'message' => 'Certificat supprimé.'];
    }

    // ------------------------------------------------------------------------
    // GESTION DES SECRETAIRES ASSIGNÉES PAR UN MEDECIN
    // ------------------------------------------------------------------------

    /**
     * @return UserModel[]
     */
    public function getDoctorSecretaries(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE role = 'secretary' AND employer_doctor_id = :did ORDER BY id DESC"
        );
        $stmt->execute([':did' => $doctorId]);
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = UserModel::fromArray($row);
        }
        return $list;
    }

    public function assignSecretaryByDoctor(int $doctorId, array $post): array
    {
        $doctor = $this->findById($doctorId);
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            return ['success' => false, 'errors' => ['Accès réservé aux médecins.']];
        }

        $errors = [];
        $username = trim((string) ($post['username'] ?? ''));
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $email = trim((string) ($post['email'] ?? ''));
        $phone = preg_replace('/\s+/', '', trim((string) ($post['phone'] ?? '')));
        $password = (string) ($post['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Nom d\'utilisateur invalide (3-50 caractères alphanumériques, _ ou -).';
        }
        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Le nom complet de la secrétaire est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        if ($phone !== '' && !preg_match('/^[0-9]{8}$/', $phone)) {
            $errors[] = 'Numéro de téléphone invalide (8 chiffres).';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe initial doit contenir au moins 8 caractères.';
        }
        if (empty($errors) && $this->existsByEmailOrUsername($email, $username)) {
            $errors[] = 'Cet email ou nom d\'utilisateur est déjà utilisé.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO users (username, email, password, role, employer_doctor_id, full_name, phone, governorate, address)
             VALUES (:username, :email, :password, 'secretary', :did, :full_name, :phone, :gov, :addr)"
        );
        $stmt->execute([
            ':username'  => $username,
            ':email'     => $email,
            ':password'  => password_hash($password, PASSWORD_DEFAULT),
            ':did'       => $doctorId,
            ':full_name' => $fullName,
            ':phone'     => $phone,
            ':gov'       => $doctor->getGovernorate(),
            ':addr'      => $doctor->getAddress(),
        ]);

        $this->logHistory($doctorId, 'SECRETARY_ASSIGN', "Secrétaire assignée : {$fullName} ({$email})");
        return ['success' => true, 'message' => "Secrétaire {$fullName} assignée à votre cabinet."];
    }

    public function removeSecretaryByDoctor(int $doctorId, int $secretaryId): array
    {
        $stmt = $this->db->prepare(
            "DELETE FROM users WHERE id = :sid AND role = 'secretary' AND employer_doctor_id = :did"
        );
        $stmt->execute([':sid' => $secretaryId, ':did' => $doctorId]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Secrétaire introuvable dans votre cabinet.']];
        }
        $this->logHistory($doctorId, 'SECRETARY_REMOVE', "Retrait de la secrétaire #{$secretaryId}");
        return ['success' => true, 'message' => 'Accès de la secrétaire révoqué.'];
    }

    /**
     * Permet à un médecin de relier une secrétaire déjà inscrite par son adresse email.
     */
    public function linkExistingSecretaryByEmail(int $doctorId, string $email): array
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'errors' => ['Veuillez saisir une adresse email valide.']];
        }

        $target = $this->findByEmail($email);
        if ($target === null) {
            return ['success' => false, 'errors' => ['Aucun compte trouvé avec cet email. Créez-lui un compte ci-contre.']];
        }
        if ($target->getRole() !== 'secretary' && $target->getRole() !== 'user') {
            return ['success' => false, 'errors' => ['Ce compte appartient à un médecin, une clinique ou un administrateur et ne peut pas être assigné comme secrétaire.']];
        }
        if ($target->getRole() === 'secretary' && $target->getEmployerDoctorId() !== null && $target->getEmployerDoctorId() !== $doctorId) {
            return ['success' => false, 'errors' => ['Cette secrétaire est déjà rattachée à un autre cabinet.']];
        }

        $stmt = $this->db->prepare(
            "UPDATE users SET role = 'secretary', employer_doctor_id = :did WHERE id = :sid"
        );
        $stmt->execute([':did' => $doctorId, ':sid' => $target->getId()]);

        $this->logHistory($doctorId, 'SECRETARY_LINK', "Secrétaire rattachée : {$target->getFullName()} ({$email})");
        return ['success' => true, 'message' => "{$target->getFullName()} est maintenant rattachée à votre cabinet comme secrétaire."];
    }
}
