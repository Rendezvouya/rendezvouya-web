# Carte du Projet — Rendezvouya (Architecture MVC PHP / PDO)

> Ouvrir le schéma visuel interactif dans Obsidian : [[Carte_Architecture_MVC.canvas]]

## Vue d'ensemble (Flux d'une requête)

```mermaid
flowchart TD
    U["Navigateur (Patient / Médecin / Clinique / Admin)"] --> I["index.php\n(Front Controller + Sessions + CSRF)"]
    I --> C["controllers/\nAuthController, FrontController, AdminController"]
    C --> DB["config/database.php\n(Singleton PDO) -> database.sql"]
    C --> M["models/\n6 Entités POO pures"]
    C --> FO["Vues Front Office\nviews/layout.php + includes/"]
    C --> BO["Vues Back Office\nviews/layout_admin.php + partials/"]
    FO --> A["assets/\nstyle.css + validation.js"]
    BO --> A2["assets/\nadmin.css + validation.js"]
```

---

## Relations entre les fichiers (Simple à présenter en Suivi 2)

### 1. Point d'entrée & Sécurité
- **`index.php`** : Reçoit toutes les requêtes (`?action=...`), gère la session sécurisée (timeout 30 min), vérifie le jeton **CSRF** sur chaque `POST`, et redirige chaque rôle vers son espace dédié.

### 2. Base de données & PDO
- **`config/database.php`** : Classe `Database` (Pattern **Singleton**) qui fournit la connexion PDO unique en `utf8mb4` avec requêtes préparées natives.
- **`database.sql`** : Schéma MySQL des 9 tables reliées par des clés étrangères (jointures) + comptes de démonstration.

### 3. Contrôleurs (`controllers/`)
- **`BaseController.php`** : Classe abstraite mère contenant `render()`, `capture()` (`ob_start()` / `ob_get_clean()`) et `e()` (protection XSS).
- **`AuthController.php`** : Authentification (`password_hash` / `password_verify`), contrôle d'accès par rôle (`requireRole`), fiche médicale, historique (`user_history`) et CRUD Utilisateurs.
- **`FrontController.php`** : Logique métier des modules Front Office :
  - **RDV & Calendrier** (`directory.php`, `user_space.php`, `doctor_space.php`)
  - **Clinique, Offres & Candidatures** (`clinic_space.php`, `offers.php`)
  - **Produits, Catégories, Panier & Paiement** (`store.php`)
  - **Assistant Symptômes IA** (`assistant.php`)
- **`AdminController.php`** : Statistiques KPI et gestion Back Office (Utilisateurs, RDV, Offres/Candidatures, Produits/Commandes).

### 4. Modèles (`models/`)
Entités POO pures (attributs privés, getters/setters, `fromArray()`, aucune requête SQL) :
- `UserModel.php` • `AppointmentModel.php` • `ClinicOfferModel.php` • `CandidatureModel.php` • `ProductModel.php` • `OrderModel.php`

### 5. Vues & Assets (`views/` et `assets/`)
- **Front Office** : `views/layout.php` assemble `views/includes/` (`head.php`, `navbar.php`, `calendar.php`, `footer.php`, `scripts.php`) autour de chaque page métier.
- **Back Office** : `views/layout_admin.php` assemble `views/partials/` (barre horizontale sticky `sidebar.php`, `header.php`, `footer.php`) autour de `views/admin_space.php`.
- **Assets** : `assets/css/style.css`, `assets/css/admin.css` et `assets/js/validation.js` (double validation PHP + JS).
