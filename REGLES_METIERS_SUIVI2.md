# Dossier de Préparation Coaching — Suivi 2 (ESPRIT 2A Technologies Web)

**Encadrante :** Mme IBN ELFEKIH Oumeima  
**Projet :** Rendezvouya — Plateforme Médicale Tunisienne (PHP 8+ MVC / POO / PDO MySQL)  
**Équipe GitHub :** `Rendezvouya/Esprit-PW-2A2-2026-rendezvouya` (`Mostfa2006-dev`, `amenallahouaja-sudo`, `MohammedFirasOuaja`, `el3ch`)

---

## 1. CRUD de Deux Entités Liées par Jointure (Front Office & Back Office)

Chaque binôme d'entités est relié par clé étrangère (`FOREIGN KEY ... ON DELETE CASCADE`) et interrogé via des requêtes `JOIN` préparées en PDO :

| Paire d'entités liées (Jointure SQL) | Front Office | Back Office (`requireRole('admin')`) |
| :--- | :--- | :--- |
| **`users` ↔ `appointments`** (`JOIN users p ... JOIN users d ...`) | **C** : Réserver un RDV (`book_rdv`) <br>**R** : Consulter annuaire Med.tn & mes RDV (`directory`, `user_space`) <br>**U** : Modifier / reprogrammer date & heure (`reschedule_rdv`) <br>**D** : Annuler un RDV (`cancel_rdv`) | **C / R / U / D** complet sur `users` & rôles (`admin_user_create`, `admin_user_update`, `admin_user_delete`) + **R / U / D** sur `appointments` (`admin_rdv_status`, `admin_rdv_delete`). |
| **`clinic_offers` ↔ `candidatures`** (`JOIN clinic_offers o ON c.offer_id = o.id`) | **C** : Déposer une candidature (`apply_offer`) <br>**R** : Filtrer les offres & suivre mes candidatures (`offers`) | **C** : Publier une offre clinique (`admin_offer_create`) <br>**R / U** : Superviser & accepter/refuser les candidatures (`admin_candidature_status`). |
| **`product_categories` ↔ `products`** (`JOIN product_categories c ON p.category_id = c.id`) | **R** : Parcourir catalogue filtré par catégorie (`store`) <br>**C / U / D** : Panier & commande (`cart_add`, `cart_remove`, `checkout`) | **C** : Ajouter catégorie (`admin_category_create`) & produit (`admin_product_create`) <br>**R / U / D** : Modifier prix/stock (`admin_product_update`) & supprimer produit (`admin_product_delete`). |

---

## 2. Règles Métiers (Simples & Avancées)

### A. Règles Métiers Simples (Implémentées & Validées PHP + JS)
1. **Intégrité des comptes & Rôles (`AuthController`)** :
   - Unicité stricte de `email` et `username` (`existsByEmailOrUsername()`).
   - Mot de passe >= 8 caractères + confirmation obligatoire + hachage `password_hash(..., PASSWORD_DEFAULT)`.
   - Rôle `'user'` imposé côté serveur lors de toute inscription publique (aucune auto-promotion `'admin'`).
   - Protection du dernier administrateur : impossible de supprimer son propre compte admin connecté ni de supprimer/rétrograder le dernier administrateur actif.
2. **Contraintes Calendrier RDV (`FrontController`)** :
   - Date de rendez-vous obligatoirement >= date du jour.
   - **Anti-double réservation** : blocage automatique si le médecin possède déjà un RDV non annulé sur le même couple `(appointment_date, appointment_time)` (vérifié à la création ET lors de la reprogrammation).
3. **Contraintes E-Commerce & Stock (`FrontController` / `AdminController`)** :
   - Vérification du stock avant ajout au panier et décrémentation atomique sous transaction PDO (`beginTransaction` / `commit` / `rollBack`) lors du paiement.
   - Validation stricte téléphone tunisien (8 chiffres), format carte bancaire/e-Dinar (12-19 chiffres, `MM/AA`, CVV 3-4 chiffres).
4. **Contraintes Recrutement Clinique (`FrontController`)** :
   - Candidature refusée si l'offre est clôturée, motivation < 15 caractères, ou années d'expérience hors `[0..50]`.

### B. Règles Métiers Avancées (Valeur Ajoutée Thématique Santé Tunisie)
1. **Simulateur Intelligent de Remboursement CNAM (Implémenté)** :
   - Calcul automatique selon les 4 régimes tunisiens (`Carnet Jaune 70%`, `Carnet Rouge 90%`, `APCI Maladie Chronique 100%`, `Sans CNAM 0%`) côté JS (aperçu instantané) et recalculé côté serveur PHP lors de la réservation pour persister `estimated_reimbursement` et `patient_pay_rest` sans faire confiance au client.
2. **Triage IA Symptômes → Spécialiste & Détection Urgence Vitale SAMU 190 (Implémenté)** :
   - Analyse des symptômes (français / darija) + tranche d'âge (`adult`, `child`, `senior`) pour orienter le patient vers le bon spécialiste (`Cardiologie`, `Pédiatrie`, `Dermatologie`, `Ophtalmologie`, `ORL`, `Médecine Générale`) et afficher immédiatement les médecins disponibles.
   - Déclenchement d'une **alerte critique SAMU 190** en présence de signes d'urgence vitale (`douleur thoracique`, `AVC`, `détresse respiratoire`, `paralysie`).
3. **Journal d'Audit & Traçabilité Médicale (`user_history` — Implémenté)** :
   - Enregistrement automatique de chaque événement clé (`AUTH_LOGIN`, `FICHE_UPDATE`, `RDV_BOOKED`, `RDV_UPDATED`, `RDV_CANCELLED`, `CANDIDATURE_SENT`, `ORDER_PLACED`, `AI_TRIAGE`).
4. **Propositions Avancées à Discuter en Coaching (Suivi 2 → Suivi 3)** :
   - **Liste d'attente intelligente (Waitlist)** : notification automatique au patient suivant dès qu'un créneau est annulé.
   - **Convocation RDV PDF avec QR Code** : téléchargement d'un justificatif de rendez-vous scannable à l'accueil de la clinique.
   - **Score de compatibilité Candidat / Offre Clinique** : classement automatique des candidatures selon la spécialité et l'expérience requise.
   - **Rappels automatiques 24h avant RDV** : réduction de l'absentéisme (no-show).

---

## 3. Exigences Techniques Obligatoires (Checklist Conformité)
- [x] **Architecture MVC 3 couches** : `models/` (entités pures), `controllers/` (logique + PDO), `views/` (`layout.php` Front Office & `layout_admin.php` Back Office).
- [x] **POO stricte** : `declare(strict_types=1)`, attributs privés typés, getters/setters, héritage `Controller`.
- [x] **PDO obligatoire** : Singleton `Database::getConnexion()` + requêtes préparées (`prepare` / `execute`) partout.
- [x] **Validation PHP + JS** : Double validation sur tous les formulaires + protection CSRF (`hash_equals`) + échappement XSS (`htmlspecialchars`).
- [x] **Traçabilité Git & GitHub Project Board** : Dépôt d'équipe `Rendezvouya/Esprit-PW-2A2-2026-rendezvouya` avec branches individuelles (`team/*`, `develop`, `main`) et Issues structurées pour le suivi Suivi 2.
