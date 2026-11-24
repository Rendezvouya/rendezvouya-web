-- ============================================================================
-- Rendezvouya — ESPRIT 2A Technologies Web (PHP MVC)
-- Base de données MySQL / MariaDB (phpMyAdmin ready)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+01:00";

CREATE DATABASE IF NOT EXISTS `rendezvouya_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `rendezvouya_db`;

-- ----------------------------------------------------------------------------
-- 1. MODULE UTILISATEURS, ROLES & FICHE PATIENT (Workshop 1 + Module 1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'doctor', 'clinic', 'admin') NOT NULL DEFAULT 'user',
  `doctor_title` ENUM('', 'Dr.', 'Pr.') NOT NULL DEFAULT '',
  `full_name` VARCHAR(120) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `governorate` VARCHAR(60) NOT NULL DEFAULT 'Tunis',
  `specialty` VARCHAR(100) NOT NULL DEFAULT '',
  `cnam_mode` VARCHAR(50) NOT NULL DEFAULT 'Conventionné CNAM',
  `consultation_fee` DECIMAL(8,2) NOT NULL DEFAULT 60.00,
  `blood_group` VARCHAR(10) NOT NULL DEFAULT '',
  `allergies` TEXT NULL,
  `chronic_conditions` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_specialty` (`specialty`),
  KEY `idx_users_governorate` (`governorate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`user_id`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. MODULE RDV & PROFILS MED.TN (Module 2)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id` INT UNSIGNED NOT NULL,
  `doctor_id` INT UNSIGNED NOT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` VARCHAR(10) NOT NULL,
  `visit_reason` VARCHAR(150) NOT NULL,
  `cnam_card_type` ENUM('jaune', 'rouge', 'apci', 'none') NOT NULL DEFAULT 'jaune',
  `estimated_reimbursement` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `patient_pay_rest` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('confirmed', 'pending', 'cancelled', 'completed') NOT NULL DEFAULT 'confirmed',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rdv_patient` (`patient_id`),
  KEY `idx_rdv_doctor` (`doctor_id`),
  KEY `idx_rdv_date` (`appointment_date`),
  CONSTRAINT `fk_rdv_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rdv_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. MODULE CLINIQUE, OFFRES & CANDIDATURES (Module 3)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clinic_offers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clinic_name` VARCHAR(120) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `contract_type` VARCHAR(40) NOT NULL DEFAULT 'CDI',
  `salary_range` VARCHAR(80) NOT NULL DEFAULT '',
  `description` TEXT NOT NULL,
  `status` ENUM('open', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_offers_gov` (`governorate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `candidatures` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `offer_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `applicant_name` VARCHAR(120) NOT NULL,
  `applicant_email` VARCHAR(120) NOT NULL,
  `applicant_phone` VARCHAR(20) NOT NULL,
  `specialty` VARCHAR(100) NOT NULL,
  `experience_years` INT UNSIGNED NOT NULL DEFAULT 0,
  `motivation` TEXT NOT NULL,
  `status` ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cand_offer` (`offer_id`),
  KEY `idx_cand_user` (`user_id`),
  CONSTRAINT `fk_cand_offer` FOREIGN KEY (`offer_id`) REFERENCES `clinic_offers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cand_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4 & 5. MODULES PRODUIT / CATEGORIE & COMMANDE / PANIER / PAIEMENT
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `price_tnd` DECIMAL(8,2) NOT NULL,
  `stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `cnam_reimbursable` TINYINT(1) NOT NULL DEFAULT 0,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_sku` (`sku`),
  KEY `idx_prod_cat` (`category_id`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `governorate` VARCHAR(60) NOT NULL,
  `delivery_address` VARCHAR(255) NOT NULL,
  `payment_method` ENUM('card', 'edinar', 'cash_on_delivery') NOT NULL DEFAULT 'card',
  `card_holder` VARCHAR(120) NOT NULL DEFAULT '',
  `card_last4` VARCHAR(4) NOT NULL DEFAULT '',
  `total_tnd` DECIMAL(10,2) NOT NULL,
  `status` ENUM('paid', 'pending', 'shipped', 'cancelled') NOT NULL DEFAULT 'paid',
  `items_summary` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. MODULE CHAT IA + SECRETAIRE IA (Module 6)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_consultations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `age_group` ENUM('adult', 'child', 'senior') NOT NULL DEFAULT 'adult',
  `symptoms` TEXT NOT NULL,
  `recommended_specialty` VARCHAR(100) NOT NULL,
  `recommended_doctor` VARCHAR(120) NOT NULL DEFAULT '',
  `urgency_badge` VARCHAR(60) NOT NULL DEFAULT 'Consultation standard',
  `guidance_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_user` (`user_id`),
  CONSTRAINT `fk_ai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- DONNEES DE DEMONSTRATION (Mot de passe bcrypt pour tous les comptes demo : "password")
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `doctor_title`, `full_name`, `phone`, `governorate`, `specialty`, `cnam_mode`, `consultation_fee`, `blood_group`, `allergies`, `chronic_conditions`) VALUES
(1, 'admin_esprit', 'admin@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '', 'Administrateur Rendezvouya', '71000100', 'Tunis', '', 'Système Central', 0.00, 'O+', 'Aucune', 'Aucune'),
(2, 'patient_youssef', 'patient@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '', 'Youssef Ben Ali', '22345678', 'Tunis', '', 'Carnet Jaune CNAM', 0.00, 'A+', 'Pénicilline', 'Asthme léger'),
(3, 'clinique_carthage', 'clinique@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'clinic', '', 'Clinique Internationale Carthage', '71888999', 'Tunis', 'Clinique Pluridisciplinaire', 'Conventionné CNAM', 0.00, '', '', ''),
(4, 'dr_amira_khelifi', 'amira.khelifi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Amira Khelifi', '71234567', 'Tunis', 'Cardiologie', 'Conventionné CNAM', 90.00, 'O+', '', ''),
(5, 'dr_karim_trabelsi', 'karim.trabelsi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Karim Trabelsi', '74567890', 'Sfax', 'Dermatologie', 'Tiers Payant CNAM', 70.00, 'B+', '', ''),
(6, 'dr_salma_gharbi', 'salma.gharbi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Salma Gharbi', '73445566', 'Sousse', 'Pédiatrie', 'Conventionné CNAM', 65.00, 'A-', '', ''),
(7, 'dr_mehdi_bouazizi', 'mehdi.bouazizi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Mehdi Bouazizi', '71654321', 'Ariana', 'Ophtalmologie', 'Conventionné CNAM', 80.00, 'O+', '', ''),
(8, 'dr_ines_mansouri', 'ines.mansouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Ines Mansouri', '73901234', 'Monastir', 'ORL', 'Conventionné CNAM', 75.00, 'AB+', '', ''),
(9, 'dr_houssem_jaziri', 'houssem.jaziri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Houssem Jaziri', '71987654', 'Tunis', 'Médecine Générale', 'Conventionné CNAM', 50.00, 'A+', '', '');

INSERT INTO `user_history` (`user_id`, `action_type`, `description`) VALUES
(2, 'AUTH_REGISTER', 'Création du dossier patient Rendezvouya'),
(2, 'FICHE_UPDATE', 'Mise à jour du groupe sanguin (A+) et allergie Pénicilline'),
(2, 'RDV_BOOKED', 'Rendez-vous confirmé avec Dr. Amira Khelifi (Cardiologie)');

INSERT INTO `appointments` (`patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `visit_reason`, `cnam_card_type`, `estimated_reimbursement`, `patient_pay_rest`, `status`, `notes`) VALUES
(2, 4, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00', 'Bilan tension & ECG', 'jaune', 63.00, 27.00, 'confirmed', 'Apporter anciennes analyses'),
(2, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:30', 'Contrôle grain de beauté', 'jaune', 49.00, 21.00, 'pending', 'Consultation dermatologique');

INSERT INTO `clinic_offers` (`clinic_name`, `title`, `specialty`, `governorate`, `contract_type`, `salary_range`, `description`, `status`) VALUES
('Clinique Internationale Carthage', 'Médecin Urgentiste Senior', 'Médecine Générale', 'Tunis', 'CDI Temps Plein', '4 500 - 6 000 TND', 'Garde aux urgences médico-chirurgicales avec plateau technique complet et équipe réanimation.', 'open'),
('Polyclinique El Amen Sfax', 'Cardiologue Interventionnel', 'Cardiologie', 'Sfax', 'Contrat Libéral / Vacation', '6 500 - 9 000 TND', 'Activité de cathétérisme, échocardiographie et consultations externes conventionnées CNAM.', 'open'),
('Clinique Les Oliviers Sousse', 'Infirmier(ère) Bloc Opératoire', 'Soins Infirmiers', 'Sousse', 'CDI', '1 800 - 2 400 TND', 'Assistance au bloc opératoire pluridisciplinaire, stérilisation et suivi post-opératoire.', 'open');

INSERT INTO `candidatures` (`offer_id`, `user_id`, `applicant_name`, `applicant_email`, `applicant_phone`, `specialty`, `experience_years`, `motivation`, `status`) VALUES
(1, 9, 'Dr. Houssem Jaziri', 'houssem.jaziri@rendezvouya.tn', '71987654', 'Médecine Générale', 6, 'Expérience de 6 ans aux urgences hospitalières et maîtrise des protocoles de triage clinique.', 'pending');

INSERT INTO `product_categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Auto-Mesure & Diagnostic', 'auto-mesure', 'Tensiomètres, oxymètres et thermomètres certifiés'),
(2, 'Soins Respiratoires', 'respiratoire', 'Nébuliseurs, chambres d inhalation et masques'),
(3, 'Premiers Secours & Orthopédie', 'secours-orthopedie', 'Trousses d urgence, attelles et matériel de maintien');

INSERT INTO `products` (`category_id`, `name`, `sku`, `price_tnd`, `stock`, `cnam_reimbursable`, `description`) VALUES
(1, 'Tensiomètre Électronique Brassard Omron M2', 'RDV-TEN-01', 165.00, 18, 1, 'Mesure automatique précise avec détection des battements irréguliers.'),
(1, 'Oxymètre de Pouls Digital SpO2', 'RDV-OXY-02', 68.00, 35, 0, 'Mesure rapide du taux d oxygène sanguin et de la fréquence cardiaque.'),
(2, 'Nébuliseur Aérosol Familial Silencieux', 'RDV-NEB-03', 142.00, 12, 1, 'Livré avec masque adulte, masque enfant et embout buccal.'),
(3, 'Trousse Premiers Secours Complète 45 Pièces', 'RDV-SEC-04', 49.50, 40, 0, 'Bandages stériles, antiseptique, ciseaux médicaux et couverture de survie.');

INSERT INTO `orders` (`user_id`, `customer_name`, `customer_phone`, `governorate`, `delivery_address`, `payment_method`, `card_holder`, `card_last4`, `total_tnd`, `status`, `items_summary`) VALUES
(2, 'Youssef Ben Ali', '22345678', 'Tunis', '14 Avenue Habib Bourguiba, Tunis', 'card', 'YOUSSEF BEN ALI', '4242', 165.00, 'paid', '1x Tensiomètre Électronique Brassard Omron M2');

INSERT INTO `ai_consultations` (`user_id`, `age_group`, `symptoms`, `recommended_specialty`, `recommended_doctor`, `urgency_badge`, `guidance_text`) VALUES
(2, 'adult', 'Palpitations légères et fatigue à l effort', 'Cardiologie', 'Dr. Amira Khelifi', 'Bilan recommandé sous 48h', 'Une consultation en Cardiologie est recommandée pour réaliser un ECG et un bilan tensionnel.');

COMMIT;
