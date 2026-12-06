# Rendezvouya — Plateforme Médicale PHP MVC (ESPRIT 2A)

Application web de gestion médicale en Tunisie développée en **PHP 8.2+**, architecture **MVC 3 couches**, **POO** et **PDO (MySQL / MariaDB)**.

---

## 1. Modules implémentés

| Module | Front Office | Back Office |
| :--- | :--- | :--- |
| **1. Utilisateurs, Profils & Fiches** | Accueil (`home.php`), inscription, connexion, réinitialisation de mot de passe (`forgot_password.php` / `reset_password.php`), profil & diplômes médecin (`profile.php`), fiche médicale patient & historique (`user_space.php`). | CRUD complet Utilisateurs & Rôles (`user`, `doctor`, `secretary`, `clinic`, `admin`), recherche et filtre par rôle. |
| **2. Annuaire Médecins, RDV & Cabinet** | Annuaire filtré par spécialité, gouvernorat et distance GPS (`directory.php`), profil public médecin (`doctor_profile.php`), réservation par créneaux & simulation CNAM, calendrier patient (`user_space.php`), espace médecin (`doctor_space.php` : agenda, fiches patients, ordonnances, secrétaires) et espace secrétaire (`secretary_space.php`). | Liste des rendez-vous, mise à jour des statuts (`confirmed`, `pending`, `completed`, `cancelled`) et suppression. |
| **3. Cliniques, Offres & Candidatures** | Offres d'emploi publiques (`offers.php`), dépôt de candidature et espace clinique (`clinic_space.php` : publication d'offres, gestion des candidatures). | Publication d'offres et validation des candidatures. |
| **4. Parapharmacie, Panier & Paiement** | Catalogue filtré par catégorie, gestion de stock, panier en session, paiement (**Carte Bancaire**, **e-Dinar**, **Espèces à la livraison**) et historique des commandes (`store.php`). | CRUD Catégories & Produits, suivi et mise à jour des commandes. |
| **5. Assistant Symptômes IA** | Orientation des symptômes vers la spécialité adaptée, alerte urgence **SAMU 190**, recommandation de médecin et historique (`assistant.php`). | — |

---

## 2. Architecture du projet

```text
Esprit-PW-2A2-2026-rendezvouya/
├── index.php                     # Front Controller (?action=...), sessions, CSRF, en-têtes CSP & routage RBAC
├── database.sql                  # Schéma MySQL InnoDB (13 tables + données de base UTF-8)
├── database_doctors_seed.sql     # Seed des médecins tunisiens (24 gouvernorats)
├── .env.example                  # Exemple de configuration (MySQL, SMTP, Turnstile)
├── Dockerfile                    # Image PHP 8.2 + Apache (déploiement Docker / Railway)
├── docker-entrypoint.sh          # Initialisation auto-seed & démarrage Apache
├── config/
│   ├── database.php              # Singleton PDO (Database::getConnexion())
│   ├── env.php                   # Chargement des variables d'environnement (.env)
│   ├── mailer.php                # Envoi d'e-mails SMTP (réinitialisation mot de passe)
│   └── auto_seed.php             # Import SQL automatique au premier démarrage Docker
├── models/                       # Entités POO (attributs privés, getters/setters, fromArray)
│   ├── UserModel.php
│   ├── AppointmentModel.php
│   ├── ClinicOfferModel.php
│   ├── CandidatureModel.php
│   ├── ProductModel.php
│   └── OrderModel.php
├── controllers/                  # Logique métier, requêtes PDO préparées, validation PHP & RBAC
│   ├── BaseController.php        # Contrôleur de base (render, échappement XSS)
│   ├── AuthController.php        # Auth, Sessions, CSRF, Profil, Fiche, Historique & CRUD Utilisateurs
│   ├── FrontController.php       # Modules Front Office (Patient, Médecin, Secrétaire, Clinique)
│   └── AdminController.php       # Supervision Back Office (requireRole('admin'))
├── views/
│   ├── layout.php                # Layout Front Office + views/includes/ (head, navbar, calendar, footer, scripts)
│   ├── layout_admin.php          # Layout Back Office + views/partials/ (header, sidebar, footer, scripts)
│   ├── home.php                  # Page d'accueil publique
│   ├── login.php / register.php  # Connexion & Inscription
│   ├── forgot_password.php       # Demande de réinitialisation de mot de passe
│   ├── reset_password.php        # Définition du nouveau mot de passe
│   ├── profile.php               # Gestion du profil & diplômes médecin
│   ├── directory.php             # Annuaire médecins, carte & prise de RDV
│   ├── doctor_profile.php        # Profil public d'un médecin
│   ├── user_space.php            # Fiche patient, historique & calendrier RDV
│   ├── doctor_space.php          # Cabinet médecin (agenda, fiches patients, ordonnances, secrétaires)
│   ├── secretary_space.php       # Espace secrétaire médicale
│   ├── clinic_space.php          # Espace clinique (offres & candidatures)
│   ├── offers.php                # Offres cliniques publiques & candidatures
│   ├── store.php                 # Parapharmacie, panier & paiement
│   ├── assistant.php             # Assistant symptômes IA
│   └── admin_space.php           # Console Back Office (4 onglets CRUD)
└── assets/
    ├── css/style.css             # Styles Front Office & Calendrier
    ├── css/admin.css             # Styles Back Office
    └── js/
        ├── map.js                # Carte interactive des médecins (Leaflet / OSM)
        ├── slots.js              # Chargement dynamique des créneaux de RDV
        └── validation.js         # Validation client JS des formulaires
```

---

## 3. Sécurité & Validation

- **Authentification & Sessions** : Hachage `password_hash` / `password_verify`, `session_regenerate_id(true)`, cookies `HttpOnly` + `SameSite=Lax`, expiration après 30 min d'inactivité.
- **Protection CSRF, XSS & En-têtes** : Jeton CSRF vérifié via `hash_equals()` sur tous les `POST`, échappement `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, en-têtes `X-Frame-Options`, `X-Content-Type-Options` et `Content-Security-Policy`.
- **Contrôle d'accès (RBAC)** : `requireAuth()` et `requireRole()` pour `admin`, `doctor`, `secretary` et `clinic` (HTTP 403 en cas d'accès non autorisé).
- **Base de données (PDO)** : Requêtes préparées (`PDO::prepare()` + `execute()`) avec `ATTR_EMULATE_PREPARES => false`.
- **Validation** : Double validation côté client (JavaScript) et côté serveur (PHP), avec support optionnel de Cloudflare Turnstile.

---

## 4. Installation & Lancement

### Prérequis
- **PHP 8.2+** avec l'extension `pdo_mysql` (ex. via **XAMPP**)
- **MySQL / MariaDB** (port `3306`)

### 1. Importer la base de données
Démarrer **MySQL** (via XAMPP Control Panel), puis importer `database.sql` suivi de `database_doctors_seed.sql` :

```bash
mysql -u root --default-character-set=utf8mb4 < database.sql
mysql -u root --default-character-set=utf8mb4 < database_doctors_seed.sql
```

*(Ou via phpMyAdmin : `http://localhost/phpmyadmin` → onglet **Importer** → `database.sql`, puis `database_doctors_seed.sql` en UTF-8.)*

### 2. Configuration (optionnelle)
Par défaut, `config/database.php` utilise : `host=localhost`, `port=3306`, `dbname=rendezvouya_db`, `user=root`, mot de passe vide `''`.  
Pour personnaliser la base de données, l'envoi SMTP ou Cloudflare Turnstile, copier `.env.example` en `.env` et renseigner les variables.

### 3. Lancer l'application

- **Serveur PHP intégré (recommandé en dev)** — depuis le dossier `Esprit-PW-2A2-2026-rendezvouya` :
  ```bash
  php -S 127.0.0.1:8090
  ```
  Puis ouvrir : **`http://127.0.0.1:8090`**

- **Via Apache (XAMPP)** :
  Placer le dossier dans `C:\xampp\htdocs\Esprit-PW-2A2-2026-rendezvouya`, démarrer **Apache** dans XAMPP et ouvrir : **`http://localhost/Esprit-PW-2A2-2026-rendezvouya/`**

- **Via Docker** :
  ```bash
  docker build -t esprit-pw-2a2-2026-rendezvouya .
  docker run -p 8080:8080 --env-file .env esprit-pw-2a2-2026-rendezvouya
  ```
