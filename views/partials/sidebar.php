<?php
if (!function_exists('isActive')) {
    function isActive(string $tab, string $currentTab): string
    {
        return $tab === $currentTab ? 'active' : '';
    }
}

$activeTab = (string) ($activeTab ?? 'users');
$adminName = htmlspecialchars((string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'Admin')), ENT_QUOTES, 'UTF-8');
?>
<header class="admin-navbar">
    <div class="admin-navbar-inner">
        <a href="index.php?action=admin_space&tab=users" class="admin-brand">
            <img src="assets/img/brand-icon.png" alt="Rendezvouya">
            <span>Rendezvouya <small>Admin</small></span>
        </a>

        <nav class="admin-nav-links" aria-label="Navigation Back Office">
            <a href="index.php?action=admin_space&tab=users" class="admin-nav-link <?= isActive('users', $activeTab) ?>" <?= $activeTab === 'users' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-users-gear" aria-hidden="true"></i> Utilisateurs
            </a>
            <a href="index.php?action=admin_space&tab=rdv" class="admin-nav-link <?= isActive('rdv', $activeTab) ?>" <?= $activeTab === 'rdv' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Rendez-vous
            </a>
            <a href="index.php?action=admin_space&tab=clinics" class="admin-nav-link <?= isActive('clinics', $activeTab) ?>" <?= $activeTab === 'clinics' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-hospital" aria-hidden="true"></i> Offres &amp; Candidatures
            </a>
            <a href="index.php?action=admin_space&tab=store" class="admin-nav-link <?= isActive('store', $activeTab) ?>" <?= $activeTab === 'store' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Produits &amp; Commandes
            </a>
            <a href="index.php?action=admin_space&tab=fiches" class="admin-nav-link <?= isActive('fiches', $activeTab) ?>" <?= $activeTab === 'fiches' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-file-medical" aria-hidden="true"></i> Dossiers &amp; Ordonnances
            </a>
            <a href="index.php?action=directory" class="admin-nav-link admin-nav-site">
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Site
            </a>
        </nav>

        <div class="admin-navbar-actions">
            <span class="admin-user-chip"><?= $adminName ?></span>
            <form method="POST" action="index.php?action=logout" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Déconnexion</button>
            </form>
        </div>
    </div>
</header>
<div class="admin-main-col">
