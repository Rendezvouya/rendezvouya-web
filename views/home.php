<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel[] $doctors */
$doctors = $doctors ?? [];
$doctorCount = (int) ($doctorCount ?? count($doctors));
$catalog = $catalog ?? [];
$govs = $governorates ?? [];
$isLogged = (bool) ($isLogged ?? false);

$initialsFor = static function (string $fullName): string {
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini !== '' ? $ini : 'MD';
};
?>

<!-- HERO SECTION -->
<section class="hero-banner" aria-labelledby="hero-title">
    <div class="hero-content">
        <span class="hero-eyebrow">
            <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
            Plateforme Santé Tunisie &bull; RDV en ligne &amp; CNAM
        </span>

        <h1 id="hero-title">Prenez rendez-vous avec un médecin en Tunisie, en quelques clics.</h1>
        <p class="hero-lead">
            <strong>Rendezvouya</strong> connecte patients, médecins (Dr. &amp; Pr.) et cliniques :
            réservation instantanée par créneaux, tarifs CNOM réglementés, assistant symptômes IA et parapharmacie en ligne.
        </p>

        <form method="GET" action="index.php" class="hero-search" aria-label="Recherche rapide de médecin">
            <input type="hidden" name="action" value="<?= $isLogged ? 'directory' : 'register' ?>">
            <div class="hero-search-field">
                <label for="home_spec" class="visually-hidden">Spécialité</label>
                <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                <select id="home_spec" name="specialty">
                    <option value="">Toutes les spécialités</option>
                    <?php foreach (array_keys($catalog) as $specName): ?>
                        <option value="<?= $e($specName) ?>"><?= $e($specName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="hero-search-field">
                <label for="home_gov" class="visually-hidden">Gouvernorat</label>
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <select id="home_gov" name="governorate">
                    <option value="">Tous les gouvernorats</option>
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary hero-search-btn">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <?= $isLogged ? 'Trouver un médecin' : 'Commencer' ?>
            </button>
        </form>

        <div class="hero-actions">
            <?php if (!$isLogged): ?>
                <a href="index.php?action=register" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Créer un compte gratuit
                </a>
                <a href="index.php?action=login" class="btn btn-outline btn-lg">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Se connecter
                </a>
            <?php else: ?>
                <a href="index.php?action=directory" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Accéder à mon espace
                </a>
            <?php endif; ?>
        </div>

        <div class="hero-trust-strip">
            <div class="trust-stat">
                <strong><?= $doctorCount ?>+</strong>
                <span>Médecins &amp; Professeurs</span>
            </div>
            <div class="trust-stat">
                <strong>24</strong>
                <span>Gouvernorats couverts</span>
            </div>
            <div class="trust-stat">
                <strong>CNOM</strong>
                <span>Tarifs officiels réglementés</span>
            </div>
            <div class="trust-stat">
                <strong>IA 24/7</strong>
                <span>Orientation symptômes &amp; SAMU 190</span>
            </div>
        </div>
    </div>
</section>

<!-- SERVICES SECTION -->
<section id="services" class="landing-section" aria-labelledby="services-heading">
    <div class="section-heading">
        <span class="section-kicker">Tout-en-un</span>
        <h2 id="services-heading">Tout votre parcours de santé au même endroit</h2>
        <p>Que vous soyez patient, médecin ou clinique, Rendezvouya simplifie chaque étape.</p>
    </div>

    <div class="grid-4">
        <article class="card service-card">
            <div class="service-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
            <h3>Rendez-vous &amp; Agenda</h3>
            <p>Réservez un créneau disponible en ligne selon la spécialité du médecin et reprogrammez facilement depuis votre espace.</p>
        </article>

        <article class="card service-card">
            <div class="service-icon"><i class="fa-solid fa-robot" aria-hidden="true"></i></div>
            <h3>Assistant Symptômes IA</h3>
            <p>Décrivez vos symptômes pour être orienté vers la bonne spécialité, avec détection automatique des urgences SAMU 190.</p>
        </article>

        <article class="card service-card">
            <div class="service-icon"><i class="fa-solid fa-hospital" aria-hidden="true"></i></div>
            <h3>Cliniques &amp; Offres</h3>
            <p>Les cliniques publient leurs offres médicales et les praticiens postulent directement depuis leur espace dédié.</p>
        </article>

        <article class="card service-card">
            <div class="service-icon"><i class="fa-solid fa-kit-medical" aria-hidden="true"></i></div>
            <h3>Parapharmacie</h3>
            <p>Commandez tensiomètres, oxymètres, nébuliseurs et matériel médical certifié avec suivi de commande intégré.</p>
        </article>
    </div>
</section>

<!-- FEATURED DOCTORS PREVIEW -->
<?php if (!empty($doctors)): ?>
<section id="medecins" class="landing-section" aria-labelledby="doctors-heading">
    <div class="section-heading section-heading--split">
        <div>
            <span class="section-kicker">Annuaire vérifié</span>
            <h2 id="doctors-heading">Quelques praticiens disponibles sur Rendezvouya</h2>
            <p>Docteurs (Dr.) et Professeurs (Pr.) conventionnés dans plusieurs spécialités.</p>
        </div>
        <a href="index.php?action=<?= $isLogged ? 'directory' : 'login' ?>" class="btn btn-outline">
            Voir tout l'annuaire <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>

    <div class="grid-3">
        <?php foreach ($doctors as $doc): ?>
            <?php
            $isProf = $doc->getDoctorTitle() === 'Pr.';
            $initials = $initialsFor($doc->getFullName());
            ?>
            <article class="card doctor-preview-card">
                <header class="doc-preview-top">
                    <div class="doc-avatar <?= $isProf ? 'doc-avatar--prof' : '' ?>" aria-hidden="true"><?= $e($initials) ?></div>
                    <div class="doc-preview-info">
                        <h3><?= $e($doc->getDisplayName()) ?></h3>
                        <span class="badge badge-info"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span>
                    </div>
                </header>

                <div class="doc-preview-details">
                    <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></span>
                    <span><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> <?= $e($doc->getCnamMode()) ?></span>
                </div>

                <footer class="doc-preview-footer">
                    <strong class="price-tag"><?= number_format($doc->getConsultationFee(), 0) ?> TND</strong>
                    <a href="index.php?action=<?= $isLogged ? 'directory&q=' . urlencode($doc->getFullName()) : 'login' ?>" class="btn btn-primary btn-sm">
                        Prendre RDV
                    </a>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- HOW IT WORKS -->
<section id="comment-ca-marche" class="landing-section" aria-labelledby="steps-heading">
    <div class="section-heading">
        <span class="section-kicker">Simple &amp; rapide</span>
        <h2 id="steps-heading">Comment ça marche ?</h2>
        <p>En trois étapes claires, sans appel téléphonique ni attente.</p>
    </div>

    <div class="grid-3">
        <article class="card step-card">
            <span class="step-num">01</span>
            <h3>Choisissez votre profil</h3>
            <p>Créez votre compte en choisissant votre rôle : <strong>Patient</strong>, <strong>Médecin (Dr. / Pr.)</strong> ou <strong>Clinique</strong>.</p>
        </article>

        <article class="card step-card">
            <span class="step-num">02</span>
            <h3>Trouvez le bon spécialiste</h3>
            <p>Filtrez par spécialité ou gouvernorat, ou laissez notre Assistant IA analyser vos symptômes.</p>
        </article>

        <article class="card step-card">
            <span class="step-num">03</span>
            <h3>Confirmez &amp; suivez vos RDV</h3>
            <p>Choisissez votre créneau disponible et gérez ou reprogrammez vos rendez-vous depuis votre calendrier personnel.</p>
        </article>
    </div>
</section>

<!-- BOTTOM CTA -->
<?php if (!$isLogged): ?>
<section class="cta-banner" aria-labelledby="cta-title">
    <div>
        <h2 id="cta-title">Prêt à simplifier votre suivi médical ?</h2>
        <p>Rejoignez Rendezvouya gratuitement en tant que patient, médecin ou clinique.</p>
    </div>
    <div class="cta-banner-actions">
        <a href="index.php?action=register" class="btn btn-white btn-lg">Créer un compte</a>
        <a href="index.php?action=login" class="btn btn-ghost-white btn-lg">Connexion</a>
    </div>
</section>
<?php endif; ?>
