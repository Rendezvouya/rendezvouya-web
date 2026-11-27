<?php
if (!function_exists('navActive')) {
    function navActive(string $page, string $currentPage): string
    {
        return $page === $currentPage ? 'active' : '';
    }
}

$isLogged = isset($_SESSION['user_id'], $_SESSION['role']);
$currentPage = (string) ($currentPage ?? 'home');
$displayName = htmlspecialchars((string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? '')), ENT_QUOTES, 'UTF-8');
$displayRole = htmlspecialchars((string) ($_SESSION['role'] ?? 'user'), ENT_QUOTES, 'UTF-8');
$cartCount = (int) ($cartCount ?? 0);

$homeAction = match ($displayRole) {
    'admin'     => 'admin_space',
    'doctor'    => 'doctor_space',
    'secretary' => 'secretary_space',
    'clinic'    => 'clinic_space',
    default     => 'directory',
};
?>
<header class="fo-navbar">
    <div class="container nav-inner">
        <a href="index.php?action=<?= $isLogged ? $homeAction : 'home' ?>" class="brand-logo">
            <span class="brand-icon"><img src="assets/img/brand-icon.png" alt="Rendezvouya"></span>
            <span>Rendezvouya</span>
        </a>

        <button type="button" id="nav-toggle" class="nav-toggle" aria-expanded="false" aria-controls="primary-nav-links">
            <i class="fa-solid fa-bars" aria-hidden="true"></i> Menu
        </button>

        <nav id="primary-nav-links" class="nav-links" aria-label="Navigation principale">
            <?php if ($isLogged): ?>
                <?php if ($displayRole === 'doctor'): ?>
                    <?php $docTab = (string) ($_GET['tab'] ?? 'agenda'); ?>
                    <a href="index.php?action=doctor_space&tab=agenda" class="nav-link <?= ($currentPage === 'doctor_space' && $docTab === 'agenda') ? 'active' : '' ?>">
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Mon Cabinet
                    </a>
                    <a href="index.php?action=doctor_space&tab=fiches" class="nav-link <?= ($currentPage === 'doctor_space' && $docTab === 'fiches') ? 'active' : '' ?>">
                        <i class="fa-solid fa-folder-medical" aria-hidden="true"></i> Fiches Patients
                    </a>
                    <a href="index.php?action=doctor_space&tab=secretary" class="nav-link <?= ($currentPage === 'doctor_space' && $docTab === 'secretary') ? 'active' : '' ?>">
                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Ma Secrétaire
                    </a>
                    <a href="index.php?action=directory" class="nav-link <?= navActive('directory', $currentPage) ?>" title="Utiliser Rendezvouya en tant que patient">
                        <i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Espace Patient
                    </a>
                    <a href="index.php?action=user_space" class="nav-link <?= navActive('user_space', $currentPage) ?>" title="Mes rendez-vous personnels en tant que patient">
                        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Mes RDV Perso
                    </a>
                    <a href="index.php?action=offers" class="nav-link <?= navActive('offers', $currentPage) ?>">
                        <i class="fa-solid fa-hospital" aria-hidden="true"></i> Offres
                    </a>
                <?php elseif ($displayRole === 'secretary'): ?>
                    <a href="index.php?action=secretary_space" class="nav-link <?= navActive('secretary_space', $currentPage) ?>" <?= $currentPage === 'secretary_space' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-clipboard-user" aria-hidden="true"></i> Espace Secrétaire
                    </a>
                    <a href="index.php?action=profile" class="nav-link <?= navActive('profile', $currentPage) ?>" <?= $currentPage === 'profile' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-user-pen" aria-hidden="true"></i> Mon Profil
                    </a>
                <?php elseif ($displayRole === 'clinic'): ?>
                    <a href="index.php?action=clinic_space" class="nav-link <?= navActive('clinic_space', $currentPage) ?>" <?= $currentPage === 'clinic_space' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-hospital-user" aria-hidden="true"></i> Espace Clinique
                    </a>
                    <a href="index.php?action=directory" class="nav-link <?= navActive('directory', $currentPage) ?>" <?= $currentPage === 'directory' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Annuaire Médecins
                    </a>
                    <a href="index.php?action=user_space" class="nav-link <?= navActive('user_space', $currentPage) ?>" <?= $currentPage === 'user_space' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-file-medical" aria-hidden="true"></i> Ma Fiche
                    </a>
                    <a href="index.php?action=store" class="nav-link <?= navActive('store', $currentPage) ?>" <?= $currentPage === 'store' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Parapharmacie
                        <?php if ($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="index.php?action=directory" class="nav-link <?= navActive('directory', $currentPage) ?>" <?= $currentPage === 'directory' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Médecins &amp; RDV
                    </a>
                    <a href="index.php?action=user_space" class="nav-link <?= navActive('user_space', $currentPage) ?>" <?= $currentPage === 'user_space' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Ma Fiche &amp; RDV
                    </a>
                    <a href="index.php?action=assistant" class="nav-link <?= navActive('assistant', $currentPage) ?>" <?= $currentPage === 'assistant' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-robot" aria-hidden="true"></i> Assistant IA
                    </a>
                    <a href="index.php?action=offers" class="nav-link <?= navActive('offers', $currentPage) ?>" <?= $currentPage === 'offers' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-hospital" aria-hidden="true"></i> Cliniques
                    </a>
                    <a href="index.php?action=store" class="nav-link <?= navActive('store', $currentPage) ?>" <?= $currentPage === 'store' ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Parapharmacie
                        <?php if ($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>

                <a href="index.php?action=profile" class="nav-link <?= navActive('profile', $currentPage) ?>" <?= $currentPage === 'profile' ? 'aria-current="page"' : '' ?>>
                    <i class="fa-solid fa-user-pen" aria-hidden="true"></i> Mon Profil
                </a>

                <?php if ($displayRole === 'admin'): ?>
                    <a href="index.php?action=admin_space" class="nav-link">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Back Office
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="index.php?action=home" class="nav-link <?= navActive('home', $currentPage) ?>" <?= $currentPage === 'home' ? 'aria-current="page"' : '' ?>>
                    Accueil
                </a>
                <a href="index.php?action=home#services" class="nav-link">
                    Nos Services
                </a>
                <a href="index.php?action=home#medecins" class="nav-link">
                    Médecins
                </a>
                <a href="index.php?action=home#comment-ca-marche" class="nav-link">
                    Comment ça marche
                </a>
            <?php endif; ?>
        </nav>

        <?php if ($isLogged): ?>
            <div class="nav-user-actions">
                <a href="index.php?action=profile" class="user-badge" title="Modifier mon profil">
                    <span class="user-name"><?= $displayName ?></span>
                    <span class="role-badge"><?= strtoupper($displayRole) ?></span>
                </a>
                <form method="POST" action="index.php?action=logout" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Déconnexion</button>
                </form>
            </div>
        <?php else: ?>
            <div class="nav-user-actions">
                <a href="index.php?action=login" class="btn btn-outline btn-sm <?= navActive('login', $currentPage) ?>">
                    Connexion
                </a>
                <a href="index.php?action=register" class="btn btn-primary btn-sm">
                    S'inscrire
                </a>
            </div>
        <?php endif; ?>
    </div>
</header>
