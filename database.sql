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
  `role` ENUM('user', 'doctor', 'secretary', 'clinic', 'admin') NOT NULL DEFAULT 'user',
  `employer_doctor_id` INT UNSIGNED NULL DEFAULT NULL,
  `doctor_title` ENUM('', 'Dr.', 'Pr.') NOT NULL DEFAULT '',
  `full_name` VARCHAR(120) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `governorate` VARCHAR(60) NOT NULL DEFAULT 'Tunis',
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `latitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `longitude` DECIMAL(10,7) NULL DEFAULT NULL,
  `specialty` VARCHAR(100) NOT NULL DEFAULT '',
  `cnam_mode` VARCHAR(50) NOT NULL DEFAULT 'Conventionné CNAM',
  `consultation_fee` DECIMAL(8,2) NOT NULL DEFAULT 45.00,
  `avatar_path` VARCHAR(255) NOT NULL DEFAULT '',
  `bio` TEXT NULL,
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

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token_hash`),
  KEY `idx_reset_user` (`user_id`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `doctor_certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `institution` VARCHAR(150) NOT NULL DEFAULT '',
  `year_obtained` VARCHAR(10) NOT NULL DEFAULT '',
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cert_doctor` (`doctor_id`),
  CONSTRAINT `fk_cert_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `patient_fiches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_id` INT UNSIGNED NOT NULL,
  `patient_id` INT UNSIGNED NOT NULL,
  `cnam_status` VARCHAR(60) NOT NULL DEFAULT 'Non vérifié',
  `blood_group` VARCHAR(10) NOT NULL DEFAULT '',
  `allergies` TEXT NULL,
  `chronic_conditions` TEXT NULL,
  `admin_notes` TEXT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fiche_doc_pat` (`doctor_id`, `patient_id`),
  KEY `idx_fiche_doctor` (`doctor_id`),
  KEY `idx_fiche_patient` (`patient_id`),
  CONSTRAINT `fk_fiche_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fiche_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fiche_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fiche_id` INT UNSIGNED NOT NULL,
  `visit_date` DATE NOT NULL,
  `vitals` VARCHAR(150) NOT NULL DEFAULT '',
  `diagnosis` TEXT NOT NULL,
  `ordonnance` TEXT NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_entry_fiche` (`fiche_id`),
  CONSTRAINT `fk_entry_fiche` FOREIGN KEY (`fiche_id`) REFERENCES `patient_fiches` (`id`) ON DELETE CASCADE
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
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `doctor_title`, `full_name`, `phone`, `governorate`, `address`, `latitude`, `longitude`, `specialty`, `cnam_mode`, `consultation_fee`, `avatar_path`, `bio`, `blood_group`, `allergies`, `chronic_conditions`) VALUES
(1, 'admin_esprit', 'admin@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '', 'Administrateur Rendezvouya', '71000100', 'Tunis', 'Siège Rendezvouya, Centre Urbain Nord, Tunis', 36.8465000, 10.1972000, '', 'Système Central', 0.00, '', NULL, 'O+', 'Aucune', 'Aucune'),
(2, 'patient_youssef', 'patient@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '', 'Youssef Ben Ali', '22345678', 'Tunis', '14 Avenue Habib Bourguiba, Tunis', 36.8002000, 10.1860000, '', 'Carnet Jaune CNAM', 0.00, '', NULL, 'A+', 'Pénicilline', 'Asthme léger'),
(3, 'clinique_carthage', 'clinique@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'clinic', '', 'Clinique Internationale Carthage', '71888999', 'Tunis', 'Centre Urbain Nord, Tunis', 36.8471000, 10.1981000, 'Clinique Pluridisciplinaire', 'Conventionné CNAM', 0.00, '', NULL, '', '', ''),
(4, 'dr_amira_khelifi', 'amira.khelifi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Amira Khelifi', '71234567', 'Tunis', 'Immeuble Médical Pasteur, Centre Urbain Nord, Tunis', 36.8465000, 10.1972000, 'Cardiologie', 'Conventionné CNAM', 80.00, '', 'Professeure en Cardiologie, diplômée de la Faculté de Médecine de Tunis. Spécialisée en échocardiographie, hypertension et suivi coronarien.', 'O+', '', ''),
(5, 'dr_karim_trabelsi', 'karim.trabelsi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Karim Trabelsi', '74567890', 'Sfax', 'Immeuble Dar Ettabib, Route de Tunis Km 2, Sfax', 34.7406000, 10.7603000, 'Dermatologie', 'Tiers Payant CNAM', 80.00, '', 'Dermatologue et vénérologue. Prise en charge des maladies de la peau, dermatoscopie numérique et allergologie cutanée.', 'B+', '', ''),
(6, 'dr_salma_gharbi', 'salma.gharbi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Salma Gharbi', '73445566', 'Sousse', 'Boulevard 14 Janvier, Khezama Ouest, Sousse', 35.8404000, 10.6186000, 'Pédiatrie', 'Conventionné CNAM', 80.00, '', 'Pédiatre conventionnée CNAM. Suivi du nourrisson, vaccinations, allergies respiratoires et nutrition infantile.', 'A-', '', ''),
(7, 'dr_mehdi_bouazizi', 'mehdi.bouazizi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Mehdi Bouazizi', '71654321', 'Tunis', 'Avenue du Roi Abdelaziz Al Saoud, El Manar 2, Tunis', 36.8364000, 10.1536000, 'Ophtalmologie', 'Conventionné CNAM', 80.00, '', 'Professeur en Ophtalmologie et chirurgie réfractive. Fond d\'œil, glaucome et chirurgie de la cataracte.', 'O+', '', ''),
(8, 'dr_ines_mansouri', 'ines.mansouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Ines Mansouri', '73901234', 'Monastir', 'Avenue de l\'Indépendance, Centre Ville, Monastir', 35.7643000, 10.8113000, 'ORL', 'Conventionné CNAM', 80.00, '', 'Spécialiste ORL et chirurgie cervico-faciale. Audiométrie, troubles de l\'équilibre et sinusites chroniques.', 'AB+', '', ''),
(9, 'dr_houssem_jaziri', 'houssem.jaziri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Houssem Jaziri', '71987654', 'Ariana', 'Avenue Othman Ibn Affane, El Menzah 6, Ariana', 36.8489000, 10.1658000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin de famille conventionné CNAM. Suivi global, maladies chroniques (diabète, HTA), bilans et certificats médicaux.', 'A+', '', ''),
(10, 'dr_yasmine_bensalem', 'yasmine.bensalem@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Yasmine Ben Salem', '71962110', 'Tunis', 'Rue de la Bourse, Les Berges du Lac 2, Tunis', 36.8398000, 10.2422000, 'Psychiatrie', 'Conventionné CNAM', 100.00, '', 'Psychiatre. Prise en charge de l\'anxiété, troubles du sommeil, burn-out et dépression.', 'O-', '', ''),
(11, 'dr_tarek_hammami', 'tarek.hammami@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Tarek Hammami', '71824500', 'Ariana', 'Avenue Hédi Nouira, Ennasr 2, Ariana', 36.8628000, 10.1620000, 'Neurologie', 'Conventionné CNAM', 100.00, '', 'Neurologue. Prise en charge des migraines, épilepsie, électromyogramme (EMG) et pathologies neuro-vasculaires.', 'B+', '', ''),
(12, 'dr_nadia_mansour', 'nadia.mansour@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Nadia Mansour', '71742300', 'Tunis', 'Avenue Habib Bourguiba, La Marsa, Tunis', 36.8784000, 10.3247000, 'Pédiatrie', 'Conventionné CNAM', 80.00, '', 'Pédiatre à La Marsa. Suivi néonatal, pédiatrie préventive et urgences pédiatriques.', 'A+', '', ''),
(13, 'dr_sami_benyoussef', 'sami.benyoussef@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Sami Ben Youssef', '72285400', 'Nabeul', 'Avenue Habib Thameur, Centre Ville, Nabeul', 36.4561000, 10.7376000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin généraliste à Nabeul. Consultations adultes et enfants, suivi tensionnel et diabétologie de première ligne.', 'O+', '', ''),
(14, 'dr_meriem_chouchane', 'meriem.chouchane@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Meriem Chouchane', '71861200', 'Tunis', 'Rue du Lac Léman, Les Berges du Lac 1, Tunis', 36.8325000, 10.2335000, 'Psychothérapie', 'Remboursement Direct', 120.00, '', 'Médecin psychothérapeute (TCC & thérapie familiale). Accompagnement stress chronique, phobies et traumatismes.', 'A+', '', ''),
(15, 'dr_walid_benayed', 'walid.benayed@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Walid Ben Ayed', '71753900', 'Tunis', 'Avenue Alain Savary, Cité El Khadra, Tunis', 36.8278000, 10.1869000, 'Orthopédie', 'Conventionné CNAM', 80.00, '', 'Chirurgien orthopédiste et traumatologue. Arthroscopie du genou, chirurgie du sport et prothèses articulaires.', 'O+', '', ''),
(16, 'dr_sonia_dridi', 'sonia.dridi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Sonia Dridi', '71235890', 'Tunis', 'Avenue Habib Bourguiba, Le Bardo, Tunis', 36.8092000, 10.1406000, 'Gynécologie', 'Conventionné CNAM', 80.00, '', 'Gynécologue-obstétricienne. Suivi de grossesse, échographie 3D/4D et dépistage préventif.', 'B+', '', ''),
(17, 'dr_anis_kallel', 'anis.kallel@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Anis Kallel', '71342100', 'Tunis', 'Avenue de la Liberté, Lafayette, Tunis', 36.8087000, 10.1797000, 'Gastro-entérologie', 'Conventionné CNAM', 80.00, '', 'Gastro-entérologue et hépatologue. Endoscopie digestive, reflux gastro-œsophagien et maladies inflammatoires.', 'O+', '', ''),
(18, 'dr_rym_belhaj', 'rym.belhaj@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Rym Belhaj', '71705400', 'Ariana', 'Avenue de l\'UMA, La Soukra, Ariana', 36.8796000, 10.2442000, 'Dermatologie', 'Tiers Payant CNAM', 80.00, '', 'Dermatologue à La Soukra. Acné, eczéma, dermatologie pédiatrique et laser médical.', 'A-', '', ''),
(19, 'dr_firas_mejri', 'firas.mejri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Firas Mejri', '71384500', 'Ben Arous', 'Avenue des Martyrs, El Mourouj 1, Ben Arous', 36.7336000, 10.2055000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin généraliste à El Mourouj. Médecine familiale, ECG au cabinet et suivi des personnes âgées.', 'O+', '', ''),
(20, 'dr_leila_saidi', 'leila.saidi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Leila Saidi', '71602300', 'Manouba', 'Avenue de la République, Manouba Centre', 36.8080000, 10.0972000, 'Endocrinologie', 'Conventionné CNAM', 80.00, '', 'Endocrinologue et diabétologue. Prise en charge du diabète type 1 & 2, thyroïde et troubles métaboliques.', 'A+', '', ''),
(21, 'dr_hichem_ferchichi', 'hichem.ferchichi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Hichem Ferchichi', '72432100', 'Bizerte', 'Avenue Taïeb Mhiri, Bizerte Centre', 37.2744000, 9.8739000, 'Cardiologie', 'Conventionné CNAM', 80.00, '', 'Cardiologue à Bizerte. Bilan cardiaque complet, Holter tensionnel et suivi post-infarctus.', 'B+', '', ''),
(22, 'dr_olfa_benmbarek', 'olfa.benmbarek@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Olfa Ben Mbarek', '73365400', 'Sousse', 'Avenue Yasser Arafat, Sahloul 2, Sousse', 35.8342000, 10.5945000, 'Psychiatrie', 'Conventionné CNAM', 100.00, '', 'Psychiatre à Sahloul, Sousse. Troubles anxio-dépressifs, psychiatrie de l\'adolescent et addictologie.', 'O+', '', ''),
(23, 'dr_zied_sellami', 'zied.sellami@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Pr.', 'Zied Sellami', '74245800', 'Sfax', 'Route de Gremda Km 1.5, Sfax El Jadida', 34.7482000, 10.7512000, 'Orthopédie', 'Conventionné CNAM', 80.00, '', 'Professeur en Orthopédie à Sfax. Chirurgie du rachis, traumatologie sportive et rééducation.', 'A+', '', ''),
(24, 'dr_asma_chatti', 'asma.chatti@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Asma Chatti', '73694200', 'Mahdia', 'Avenue Farhat Hached, Mahdia Centre', 35.5047000, 11.0622000, 'Gynécologie', 'Conventionné CNAM', 80.00, '', 'Gynécologue-obstétricienne à Mahdia. Suivi obstétrical, fertilité et chirurgie gynécologique.', 'O-', '', ''),
(25, 'dr_khalil_abidi', 'khalil.abidi@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Khalil Abidi', '77225100', 'Kairouan', 'Avenue de la République, Kairouan Centre', 35.6781000, 10.0963000, 'Médecine Générale', 'Conventionné CNAM', 50.00, '', 'Médecin de famille à Kairouan. Consultations générales, suivi pédiatrique et maladies chroniques.', 'A+', '', ''),
(26, 'dr_hela_bouzid', 'hela.bouzid@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Hela Bouzid', '75274100', 'Gabès', 'Avenue Habib Bourguiba, Gabès Centre', 33.8815000, 10.0982000, 'Ophtalmologie', 'Conventionné CNAM', 80.00, '', 'Ophtalmologue à Gabès. Examens de la vue, rétinopathie diabétique et lentilles de contact.', 'B-', '', ''),
(27, 'dr_mourad_gargouri', 'mourad.gargouri@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Dr.', 'Mourad Gargouri', '72263400', 'Nabeul', 'Avenue des Nations Unies, Hammamet', 36.4000000, 10.6167000, 'ORL', 'Conventionné CNAM', 80.00, '', 'Médecin ORL à Hammamet. Troubles auditifs, vertiges, allergies nasales et ORL pédiatrique.', 'O+', '', '');

INSERT INTO `user_history` (`user_id`, `action_type`, `description`) VALUES
(2, 'AUTH_REGISTER', 'Création du dossier patient Rendezvouya'),
(2, 'RDV_BOOKED', 'Rendez-vous confirmé avec Pr. Amira Khelifi (Cardiologie)');

-- Secrétaire de démonstration assignée à Pr. Amira Khelifi (ID 4) — mot de passe : "password"
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `employer_doctor_id`, `doctor_title`, `full_name`, `phone`, `governorate`, `address`, `specialty`, `cnam_mode`, `consultation_fee`) VALUES
(500, 'sec_amira', 'secretaire@rendezvouya.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretary', 4, '', 'Mariem Ben Othman', '71234568', 'Tunis', 'Cabinet Pr. Amira Khelifi, Centre Urbain Nord', '', '', 0.00);

-- Fiche patient privée du cabinet de Pr. Amira Khelifi pour Youssef Ben Ali (ID 2)
INSERT INTO `patient_fiches` (`id`, `doctor_id`, `patient_id`, `cnam_status`, `blood_group`, `allergies`, `chronic_conditions`, `admin_notes`, `updated_by`) VALUES
(1, 4, 2, 'Carnet Jaune CNAM (Filière privée) — vérifié', 'A+', 'Pénicilline', 'Asthme léger', 'Patient suivi régulièrement depuis 2025. Carte CNAM vérifiée à l\'accueil.', 4);

INSERT INTO `fiche_entries` (`fiche_id`, `visit_date`, `vitals`, `diagnosis`, `ordonnance`, `created_by`) VALUES
(1, CURDATE(), 'TA 12/8 • Pouls 74 bpm • Poids 74 kg', 'Bilan tensionnel normal, léger essoufflement à l\'effort lié à l\'asthme.', '1. Ventoline spray 100µg (si besoin)\n2. Bilan NFS + Glycémie à jeun à contrôler dans 3 mois.', 4);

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
