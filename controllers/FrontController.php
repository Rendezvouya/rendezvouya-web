<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ai_client.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/AuthController.php';

/**
 * FrontController — Orchestration des 6 Modules Front Office Rendezvouya :
 * 1. Espace Utilisateur (Fiche & Historique)
 * 2. Annuaire Med.tn "1-2-3 Ultra-Simple" + RDV Calendrier
 * 3. Cliniques / Offres / Candidatures
 * 4 & 5. Produits / Catégories / Panier / Paiement Carte & e-Dinar
 * 6. Chat IA Symptômes -> Médecin + Secrétaire IA
 */
class FrontController extends BaseController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // ------------------------------------------------------------------------
    // MODULE 2 : ANNUAIRE MEDECINS & PRISE DE RDV
    // ------------------------------------------------------------------------

    /**
     * Liste simple des spécialités médicales disponibles.
     */
    public function getMedSpecialtyCatalog(): array
    {
        return [
            'Médecine Générale'  => ['icon' => 'fa-stethoscope',      'simple_fr' => 'Bilan général et suivi familial.'],
            'Cardiologie'        => ['icon' => 'fa-heart-pulse',      'simple_fr' => 'Cœur, tension et essoufflement.'],
            'Dermatologie'       => ['icon' => 'fa-hand-dots',        'simple_fr' => 'Peau, allergies et démangeaisons.'],
            'Pédiatrie'          => ['icon' => 'fa-baby',             'simple_fr' => 'Santé des bébés et enfants.'],
            'Ophtalmologie'      => ['icon' => 'fa-eye',              'simple_fr' => 'Yeux, vision et lunettes.'],
            'ORL'                => ['icon' => 'fa-ear-listen',       'simple_fr' => 'Oreilles, nez, gorge et vertiges.'],
            'Gynécologie'        => ['icon' => 'fa-person-pregnant',  'simple_fr' => 'Suivi gynécologique et grossesse.'],
            'Orthopédie'         => ['icon' => 'fa-bone',             'simple_fr' => 'Os, articulations et traumatologie.'],
            'Gastro-entérologie' => ['icon' => 'fa-notes-medical',    'simple_fr' => 'Estomac, digestion et foie.'],
            'Endocrinologie'     => ['icon' => 'fa-droplet',          'simple_fr' => 'Diabète, thyroïde et hormones.'],
            'Psychiatrie'        => ['icon' => 'fa-brain',            'simple_fr' => 'Santé mentale, anxiété et sommeil.'],
            'Neurologie'         => ['icon' => 'fa-head-side-virus',  'simple_fr' => 'Migraines, nerfs et système nerveux.'],
            'Psychothérapie'     => ['icon' => 'fa-comments',         'simple_fr' => 'Thérapie comportementale et suivi psychologique.'],
        ];
    }

    /**
     * @return UserModel[]
     */
    public function getDoctors(
        string $specialty = '',
        string $governorate = '',
        string $search = '',
        ?float $userLat = 36.8065,
        ?float $userLng = 10.1815
    ): array {
        $sql = "SELECT * FROM users WHERE role = 'doctor'";
        $params = [];

        if ($specialty !== '') {
            $sql .= ' AND specialty = :specialty';
            $params[':specialty'] = $specialty;
        }
        if ($governorate !== '') {
            $sql .= ' AND governorate = :governorate';
            $params[':governorate'] = $governorate;
        }
        if ($search !== '') {
            $sql .= ' AND (full_name LIKE :s1 OR specialty LIKE :s2 OR governorate LIKE :s3 OR doctor_title LIKE :s4 OR address LIKE :s5)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
            $params[':s5'] = $like;
        }

        $sql .= ' ORDER BY full_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $doctors = [];
        foreach ($stmt->fetchAll() as $row) {
            $doctors[] = UserModel::fromArray($row);
        }

        // Tri du plus proche au plus loin selon la position de l'utilisateur (Haversine)
        if ($userLat !== null && $userLng !== null) {
            $dist = static function (?float $lat, ?float $lng) use ($userLat, $userLng): float {
                if ($lat === null || $lng === null) {
                    return 99999.0;
                }
                $dLat = deg2rad($lat - $userLat);
                $dLon = deg2rad($lng - $userLng);
                $a = sin($dLat / 2) ** 2 + cos(deg2rad($userLat)) * cos(deg2rad($lat)) * sin($dLon / 2) ** 2;
                return 6371.0 * 2.0 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
            };

            usort($doctors, static function (UserModel $a, UserModel $b) use ($dist): int {
                $da = $dist($a->getLatitude(), $a->getLongitude());
                $db = $dist($b->getLatitude(), $b->getLongitude());
                return $da <=> $db;
            });
        }

        return $doctors;
    }

    /**
     * Durée moyenne officielle d'une consultation selon la spécialité (en minutes).
     * Empêche tout chevauchement de rendez-vous.
     */
    public static function getSpecialtyDurationMinutes(string $specialty): int
    {
        $s = mb_strtolower(trim($specialty), 'UTF-8');
        if (str_contains($s, 'psychothér') || str_contains($s, 'psychother')) {
            return 60;
        }
        if (str_contains($s, 'psych') || str_contains($s, 'neuro')) {
            return 45;
        }
        if (
            str_contains($s, 'cardio') ||
            str_contains($s, 'gyn') ||
            str_contains($s, 'ortho') ||
            str_contains($s, 'gastro') ||
            str_contains($s, 'endocr')
        ) {
            return 30;
        }
        // Médecine Générale, Dermatologie, Pédiatrie, Ophtalmologie, ORL
        return 20;
    }

    private static function timeToMinutes(string $hhmm): int
    {
        if (!preg_match('/^(\d{2}):(\d{2})/', trim($hhmm), $m)) {
            return -1;
        }
        return ((int) $m[1]) * 60 + ((int) $m[2]);
    }

    /**
     * Vérifie tout chevauchement d'intervalle horaire [début, début + durée)
     * pour le médecin ET pour le patient (même chez un autre médecin).
     */
    public static function findAppointmentConflict(
        PDO $db,
        int $patientId,
        int $doctorId,
        string $date,
        string $time,
        int $durationMinutes,
        int $excludeAppointmentId = 0
    ): ?string {
        $newStart = self::timeToMinutes($time);
        if ($newStart < 0) {
            return 'Format d\'heure invalide.';
        }
        $newEnd = $newStart + max(1, $durationMinutes);

        $stmt = $db->prepare(
            "SELECT a.patient_id, a.doctor_id, a.appointment_time,
                    d.specialty AS doctor_specialty, d.full_name AS doctor_name, d.doctor_title
             FROM appointments a
             JOIN users d ON a.doctor_id = d.id
             WHERE a.appointment_date = :dt
               AND a.status != 'cancelled'
               AND a.id != :excl_id
               AND (a.doctor_id = :doc_id OR a.patient_id = :pat_id)"
        );
        $stmt->execute([
            ':dt'      => $date,
            ':excl_id' => $excludeAppointmentId,
            ':doc_id'  => $doctorId,
            ':pat_id'  => $patientId,
        ]);

        foreach ($stmt->fetchAll() as $row) {
            $exStart = self::timeToMinutes((string) ($row['appointment_time'] ?? ''));
            if ($exStart < 0) {
                continue;
            }
            $exDur = self::getSpecialtyDurationMinutes((string) ($row['doctor_specialty'] ?? ''));
            $exEnd = $exStart + $exDur;

            if ($newStart < $exEnd && $exStart < $newEnd) {
                $exEndH = str_pad((string) intdiv($exEnd, 60), 2, '0', STR_PAD_LEFT);
                $exEndM = str_pad((string) ($exEnd % 60), 2, '0', STR_PAD_LEFT);
                $exStartStr = substr((string) $row['appointment_time'], 0, 5);
                if ((int) $row['doctor_id'] === $doctorId) {
                    return "Ce créneau chevauche un rendez-vous déjà réservé chez ce médecin ({$exStartStr}–{$exEndH}:{$exEndM}).";
                }
                $docLabel = trim(((string) ($row['doctor_title'] ?: 'Dr.')) . ' ' . (string) ($row['doctor_name'] ?? ''));
                return "Vous avez déjà un rendez-vous qui chevauche cet horaire ({$exStartStr}–{$exEndH}:{$exEndM} avec {$docLabel}).";
            }
        }

        return null;
    }

    /**
     * Génère les créneaux horaires exacts (matin 08:30–12:30, après-midi 14:00–17:30)
     * espacés de la durée de la spécialité, avec état libre / occupé pour une date donnée
     * (tient compte des RDV du médecin et des RDV existants du patient chez d'autres médecins).
     */
    public function getDoctorScheduleSlots(int $doctorId, string $specialty, string $date, int $patientId = 0): array
    {
        $duration = self::getSpecialtyDurationMinutes($specialty);
        $busyIntervals = [];

        if ($doctorId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $sql = "SELECT a.appointment_time, d.specialty AS doctor_specialty
                    FROM appointments a
                    JOIN users d ON a.doctor_id = d.id
                    WHERE a.appointment_date = :d AND a.status <> 'cancelled'
                      AND (a.doctor_id = :did";
            $params = [':d' => $date, ':did' => $doctorId];
            if ($patientId > 0) {
                $sql .= ' OR a.patient_id = :pid';
                $params[':pid'] = $patientId;
            }
            $sql .= ')';

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $exStart = self::timeToMinutes((string) ($row['appointment_time'] ?? ''));
                if ($exStart >= 0) {
                    $exDur = self::getSpecialtyDurationMinutes((string) ($row['doctor_specialty'] ?? ''));
                    $busyIntervals[] = [$exStart, $exStart + $exDur];
                }
            }
        }

        $slots = [];
        $windows = [
            [8 * 60 + 30, 12 * 60 + 30],  // 08:30 -> 12:30
            [14 * 60,     17 * 60 + 30],  // 14:00 -> 17:30
        ];

        foreach ($windows as [$startMin, $endMin]) {
            for ($m = $startMin; $m + $duration <= $endMin; $m += $duration) {
                $slotEnd = $m + $duration;
                $isAvailable = true;
                foreach ($busyIntervals as [$bStart, $bEnd]) {
                    if ($m < $bEnd && $bStart < $slotEnd) {
                        $isAvailable = false;
                        break;
                    }
                }
                $h = str_pad((string) intdiv($m, 60), 2, '0', STR_PAD_LEFT);
                $min = str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT);
                $slots[] = [
                    'time'      => "{$h}:{$min}",
                    'available' => $isAvailable,
                ];
            }
        }

        return [
            'duration' => $duration,
            'date'     => $date,
            'slots'    => $slots,
        ];
    }

    public function bookAppointment(int $patientId, array $post): array
    {
        $errors = [];
        $doctorId = (int) ($post['doctor_id'] ?? 0);
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $reason = trim((string) ($post['visit_reason'] ?? ''));
        $notes = trim((string) ($post['notes'] ?? ''));

        $doctor = $this->auth->findById($doctorId);
        if ($doctor === null || $doctor->getRole() !== 'doctor') {
            $errors[] = 'Médecin sélectionné introuvable.';
        }
        if ($doctorId > 0 && $patientId === $doctorId) {
            $errors[] = 'Vous ne pouvez pas prendre rendez-vous avec vous-même.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
            $errors[] = 'La date du rendez-vous doit être aujourd\'hui ou une date future.';
        }

        if ($doctor !== null) {
            $schedule = $this->getDoctorScheduleSlots($doctorId, $doctor->getSpecialty(), $date);
            $allowedSlots = array_column($schedule['slots'], 'time');
            if (!in_array($time, $allowedSlots, true)) {
                $errors[] = 'Créneau horaire invalide pour la durée de consultation (' . $schedule['duration'] . ' min) de cette spécialité.';
            }
        }

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            $errors[] = 'Veuillez préciser le motif de la consultation (3 à 150 caractères).';
        }

        // Vérifie l'absence de chevauchement horaire pour le médecin et pour le patient (tous médecins confondus)
        if (empty($errors) && $doctor !== null) {
            $duration = self::getSpecialtyDurationMinutes($doctor->getSpecialty());
            $conflict = self::findAppointmentConflict($this->db, $patientId, $doctorId, $date, $time, $duration);
            if ($conflict !== null) {
                $errors[] = $conflict;
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, visit_reason, cnam_card_type, estimated_reimbursement, patient_pay_rest, status, notes)
             VALUES (:patient_id, :doctor_id, :dt, :tm, :reason, 'none', 0.00, :rest, 'confirmed', :notes)"
        );
        $stmt->execute([
            ':patient_id' => $patientId,
            ':doctor_id'  => $doctorId,
            ':dt'         => $date,
            ':tm'         => $time,
            ':reason'     => $reason,
            ':rest'       => $doctor->getConsultationFee(),
            ':notes'      => $notes,
        ]);

        $this->auth->logHistory(
            $patientId,
            'RDV_BOOKED',
            'RDV confirmé le ' . $date . ' à ' . $time . ' avec ' . $doctor->getDisplayName()
        );

        return ['success' => true, 'message' => 'Rendez-vous confirmé avec ' . $doctor->getDisplayName() . " le {$date} à {$time}."];
    }

    public function rescheduleAppointment(int $appointmentId, int $userId, array $post): array
    {
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $reason = trim((string) ($post['visit_reason'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
            return ['success' => false, 'errors' => ['La nouvelle date doit être aujourd\'hui ou future.']];
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            return ['success' => false, 'errors' => ['Motif invalide (3 à 150 caractères).']];
        }

        $find = $this->db->prepare('SELECT doctor_id, status FROM appointments WHERE id = :id AND patient_id = :uid LIMIT 1');
        $find->execute([':id' => $appointmentId, ':uid' => $userId]);
        $row = $find->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable ou non autorisé.']];
        }
        if (in_array((string) $row['status'], ['cancelled', 'completed'], true)) {
            return ['success' => false, 'errors' => ['Impossible de reprogrammer un rendez-vous annulé ou terminé.']];
        }

        $doctorId = (int) $row['doctor_id'];
        $doctor = $this->auth->findById($doctorId);
        $specialty = $doctor ? $doctor->getSpecialty() : '';
        $schedule = $this->getDoctorScheduleSlots($doctorId, $specialty, $date);
        $allowedSlots = array_column($schedule['slots'], 'time');
        if (!in_array($time, $allowedSlots, true)) {
            return ['success' => false, 'errors' => ['Créneau horaire invalide pour la durée de consultation (' . $schedule['duration'] . ' min) de cette spécialité.']];
        }

        // Règle métier : anti-double réservation & anti-chevauchement (médecin + patient tous médecins)
        $conflict = self::findAppointmentConflict($this->db, $userId, $doctorId, $date, $time, (int) $schedule['duration'], $appointmentId);
        if ($conflict !== null) {
            return ['success' => false, 'errors' => [$conflict]];
        }

        $stmt = $this->db->prepare(
            "UPDATE appointments
             SET appointment_date = :dt, appointment_time = :tm, visit_reason = :reason, status = 'confirmed'
             WHERE id = :id AND patient_id = :uid"
        );
        $stmt->execute([':dt' => $date, ':tm' => $time, ':reason' => $reason, ':id' => $appointmentId, ':uid' => $userId]);

        $this->auth->logHistory($userId, 'RDV_UPDATED', "Reprogrammation du RDV #{$appointmentId} au {$date} à {$time}");
        return ['success' => true, 'message' => "Rendez-vous #{$appointmentId} reprogrammé au {$date} à {$time}."];
    }

    public function cancelAppointment(int $appointmentId, int $userId): array
    {
        $stmt = $this->db->prepare(
            "UPDATE appointments SET status = 'cancelled' WHERE id = :id AND (patient_id = :uid OR doctor_id = :did)"
        );
        $stmt->execute([':id' => $appointmentId, ':uid' => $userId, ':did' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable ou non autorisé.']];
        }

        $this->auth->logHistory($userId, 'RDV_CANCELLED', "Annulation du rendez-vous #{$appointmentId}");
        return ['success' => true, 'message' => "Rendez-vous #{$appointmentId} annulé."];
    }

    public function deleteCancelledAppointment(int $appointmentId, int $userId): array
    {
        $stmt = $this->db->prepare(
            "DELETE FROM appointments WHERE id = :id AND patient_id = :uid AND status = 'cancelled'"
        );
        $stmt->execute([':id' => $appointmentId, ':uid' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Seuls vos rendez-vous annulés peuvent être supprimés.']];
        }

        $this->auth->logHistory($userId, 'RDV_DELETED', "Suppression du rendez-vous annulé #{$appointmentId}");
        return ['success' => true, 'message' => "Rendez-vous #{$appointmentId} supprimé de votre historique."];
    }

    /**
     * @return AppointmentModel[]
     */
    public function getUserAppointments(int $userId, string $role = 'user'): array
    {
        $sql = "SELECT a.*, p.full_name AS patient_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, d.specialty AS doctor_specialty, d.governorate AS doctor_governorate
                FROM appointments a
                JOIN users p ON a.patient_id = p.id
                JOIN users d ON a.doctor_id = d.id";

        if ($role === 'doctor') {
            $sql .= ' WHERE a.doctor_id = :uid';
        } else {
            $sql .= ' WHERE a.patient_id = :uid';
        }
        $sql .= ' ORDER BY a.appointment_date ASC, a.appointment_time ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = AppointmentModel::fromArray($row);
        }
        return $list;
    }

    // ------------------------------------------------------------------------
    // MODULE 3 : CLINIQUE / OFFRE / CANDIDATURE
    // ------------------------------------------------------------------------

    /**
     * @return ClinicOfferModel[]
     */
    public function getClinicOffers(string $governorate = ''): array
    {
        $sql = "SELECT * FROM clinic_offers WHERE status = 'open'";
        $params = [];

        if ($governorate !== '') {
            $sql .= ' AND governorate = :gov';
            $params[':gov'] = $governorate;
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $offers = [];
        foreach ($stmt->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }
        return $offers;
    }

    public function submitCandidature(int $userId, array $post): array
    {
        $errors = [];
        $applicant = $this->auth->findById($userId);
        $offerId = (int) ($post['offer_id'] ?? 0);
        $name = trim((string) ($post['applicant_name'] ?? ''));
        $email = trim((string) ($post['applicant_email'] ?? ''));
        $phone = trim((string) ($post['applicant_phone'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $exp = (int) ($post['experience_years'] ?? 0);
        $motivation = trim((string) ($post['motivation'] ?? ''));

        if ($applicant !== null) {
            if ($name === '') {
                $name = $applicant->getDisplayName();
            }
            if ($email === '') {
                $email = $applicant->getEmail();
            }
            if ($phone === '') {
                $phone = $applicant->getPhone();
            }
            if ($specialty === '') {
                $specialty = $applicant->getSpecialty();
            }
        }

        $checkOffer = $this->db->prepare("SELECT id, title, specialty FROM clinic_offers WHERE id = :id AND status = 'open'");
        $checkOffer->execute([':id' => $offerId]);
        $offer = $checkOffer->fetch();

        if ($specialty === '' && $offer) {
            $specialty = (string) ($offer['specialty'] ?? '');
        }

        if (!$offer) {
            $errors[] = 'L\'offre sélectionnée n\'existe plus ou est clôturée.';
        } else {
            // Règle métier : un candidat ne peut pas postuler deux fois à la même offre
            $dup = $this->db->prepare('SELECT COUNT(*) FROM candidatures WHERE offer_id = :oid AND user_id = :uid');
            $dup->execute([':oid' => $offerId, ':uid' => $userId]);
            if ((int) $dup->fetchColumn() > 0) {
                $errors[] = 'Vous avez déjà déposé une candidature pour cette offre.';
            }
        }
        if (mb_strlen($name) < 3) {
            $errors[] = 'Votre nom complet est requis (min 3 caractères).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', preg_replace('/\s+/', '', $phone))) {
            $errors[] = 'Téléphone invalide (8 chiffres requis).';
        }
        if (mb_strlen($specialty) < 2) {
            $errors[] = 'Veuillez indiquer votre spécialité / profil.';
        }
        if ($exp < 0 || $exp > 50) {
            $errors[] = 'Nombre d\'années d\'expérience invalide (0 à 50).';
        }
        if (mb_strlen($motivation) < 15) {
            $errors[] = 'Votre message de motivation doit contenir au moins 15 caractères.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO candidatures (offer_id, user_id, applicant_name, applicant_email, applicant_phone, specialty, experience_years, motivation, status)
             VALUES (:offer_id, :user_id, :name, :email, :phone, :spec, :exp, :motivation, 'pending')"
        );
        $stmt->execute([
            ':offer_id'   => $offerId,
            ':user_id'    => $userId,
            ':name'       => $name,
            ':email'      => $email,
            ':phone'      => preg_replace('/\s+/', '', $phone),
            ':spec'       => $specialty,
            ':exp'        => $exp,
            ':motivation' => $motivation,
        ]);

        $this->auth->logHistory($userId, 'CANDIDATURE_SENT', 'Candidature envoyée pour : ' . $offer['title']);
        return ['success' => true, 'message' => 'Votre candidature pour « ' . $offer['title'] . ' » a été transmise à la clinique.'];
    }

    /**
     * @return CandidatureModel[]
     */
    public function getUserCandidatures(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             WHERE c.user_id = :uid
             ORDER BY c.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = CandidatureModel::fromArray($row);
        }
        return $list;
    }

    public function updateUserCandidature(int $userId, array $post): array
    {
        $candId = (int) ($post['candidature_id'] ?? 0);
        $phone = preg_replace('/\s+/', '', trim((string) ($post['applicant_phone'] ?? '')));
        $exp = (int) ($post['experience_years'] ?? 0);
        $motivation = trim((string) ($post['motivation'] ?? ''));

        $errors = [];
        if ($candId <= 0) {
            $errors[] = 'Candidature invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', (string) $phone)) {
            $errors[] = 'Téléphone invalide (8 chiffres requis).';
        }
        if ($exp < 0 || $exp > 50) {
            $errors[] = 'Expérience invalide (0 à 50 ans).';
        }
        if (mb_strlen($motivation) < 15) {
            $errors[] = 'La motivation doit contenir au moins 15 caractères.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "UPDATE candidatures
             SET applicant_phone = :phone, experience_years = :exp, motivation = :mot
             WHERE id = :id AND user_id = :uid AND status = 'pending'"
        );
        $stmt->execute([
            ':phone' => $phone,
            ':exp'   => $exp,
            ':mot'   => $motivation,
            ':id'    => $candId,
            ':uid'   => $userId,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Seule une candidature en attente (pending) peut être modifiée.']];
        }

        $this->auth->logHistory($userId, 'CANDIDATURE_UPDATED', "Modification de la candidature #{$candId}");
        return ['success' => true, 'message' => "Candidature #{$candId} mise à jour."];
    }

    public function deleteUserCandidature(int $userId, int $candId): array
    {
        $stmt = $this->db->prepare('DELETE FROM candidatures WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $candId, ':uid' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Candidature introuvable ou non autorisée.']];
        }

        $this->auth->logHistory($userId, 'CANDIDATURE_DELETED', "Retrait de la candidature #{$candId}");
        return ['success' => true, 'message' => "Candidature #{$candId} retirée."];
    }

    // ------------------------------------------------------------------------
    // MODULES 4 & 5 : PRODUIT / CATEGORIE // PANIER / CARTE / PAIEMENT
    // ------------------------------------------------------------------------

    public function getCategories(): array
    {
        $stmt = $this->db->query('SELECT * FROM product_categories ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    /**
     * @return ProductModel[]
     */
    public function getProducts(int $categoryId = 0): array
    {
        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                JOIN product_categories c ON p.category_id = c.id';
        $params = [];

        if ($categoryId > 0) {
            $sql .= ' WHERE p.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }
        $sql .= ' ORDER BY p.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $products = [];
        foreach ($stmt->fetchAll() as $row) {
            $products[] = ProductModel::fromArray($row);
        }
        return $products;
    }

    public function addToCart(int $productId, int $qty): array
    {
        if ($productId <= 0 || $qty <= 0 || $qty > 20) {
            return ['success' => false, 'errors' => ['Quantité invalide (1 à 20).']];
        }

        $stmt = $this->db->prepare('SELECT id, name, price_tnd, stock FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            return ['success' => false, 'errors' => ['Produit introuvable.']];
        }
        if ((int) $product['stock'] < $qty) {
            return ['success' => false, 'errors' => ['Stock insuffisant pour « ' . $product['name'] . ' ».']];
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $nextQty = $currentQty + $qty;
        if ($nextQty > (int) $product['stock']) {
            return ['success' => false, 'errors' => ['Stock disponible dépassé (' . $product['stock'] . ' unités max).']];
        }

        $_SESSION['cart'][$productId] = $nextQty;
        return ['success' => true, 'message' => '« ' . $product['name'] . ' » ajouté au panier (' . $nextQty . ').'];
    }

    public function removeFromCart(int $productId): void
    {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
        }
    }

    public function getCartSummary(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        if (empty($cart) || !is_array($cart)) {
            return ['items' => [], 'total' => 0.0, 'count' => 0];
        }

        $items = [];
        $total = 0.0;
        $count = 0;

        $stmt = $this->db->prepare('SELECT id, name, price_tnd, stock FROM products WHERE id = :id');
        foreach ($cart as $pid => $qty) {
            $stmt->execute([':id' => (int) $pid]);
            $prod = $stmt->fetch();
            if ($prod && (int) $qty > 0) {
                $lineTotal = (float) $prod['price_tnd'] * (int) $qty;
                $items[] = [
                    'id'         => (int) $prod['id'],
                    'name'       => (string) $prod['name'],
                    'price_tnd'  => (float) $prod['price_tnd'],
                    'qty'        => (int) $qty,
                    'line_total' => $lineTotal,
                ];
                $total += $lineTotal;
                $count += (int) $qty;
            }
        }

        return ['items' => $items, 'total' => round($total, 2), 'count' => $count];
    }

    public function checkoutOrder(int $userId, array $post): array
    {
        $cart = $this->getCartSummary();
        if (empty($cart['items'])) {
            return ['success' => false, 'errors' => ['Votre panier est vide. Ajoutez un dispositif médical avant de commander.']];
        }

        $errors = [];
        $name = trim((string) ($post['customer_name'] ?? ''));
        $phone = preg_replace('/\s+/', '', (string) ($post['customer_phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $address = trim((string) ($post['delivery_address'] ?? ''));
        $paymentMethod = trim((string) ($post['payment_method'] ?? 'card'));
        $cardHolder = strtoupper(trim((string) ($post['card_holder'] ?? '')));
        $cardNumber = preg_replace('/\D+/', '', (string) ($post['card_number'] ?? ''));
        $cardExpiry = trim((string) ($post['card_expiry'] ?? ''));
        $cardCvv = trim((string) ($post['card_cvv'] ?? ''));

        if (mb_strlen($name) < 3) {
            $errors[] = 'Le nom du destinataire est requis (min 3 caractères).';
        }
        if (!preg_match('/^[0-9]{8}$/', $phone)) {
            $errors[] = 'Numéro de téléphone invalide (8 chiffres requis).';
        }
        if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }
        if (mb_strlen($address) < 8) {
            $errors[] = 'L\'adresse de livraison complète est requise (min 8 caractères).';
        }
        if (!in_array($paymentMethod, ['card', 'edinar', 'cash_on_delivery'], true)) {
            $errors[] = 'Mode de paiement invalide.';
        }

        $cardLast4 = '';
        if ($paymentMethod === 'card' || $paymentMethod === 'edinar') {
            if (mb_strlen($cardHolder) < 3) {
                $errors[] = 'Le nom du titulaire de la carte est obligatoire.';
            }
            if (strlen($cardNumber) < 12 || strlen($cardNumber) > 19) {
                $errors[] = 'Numéro de carte bancaire ou e-Dinar invalide (12 à 19 chiffres).';
            }
            if (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $cardExpiry)) {
                $errors[] = 'Date d\'expiration invalide (format MM/AA).';
            }
            if (!preg_match('/^[0-9]{3,4}$/', $cardCvv)) {
                $errors[] = 'Code CVV invalide (3 ou 4 chiffres).';
            }
            $cardLast4 = substr($cardNumber, -4);
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $summaryParts = [];
        foreach ($cart['items'] as $item) {
            $summaryParts[] = $item['qty'] . 'x ' . $item['name'];
        }
        $summaryText = implode(' | ', $summaryParts);
        $status = $paymentMethod === 'cash_on_delivery' ? 'pending' : 'paid';

        $this->db->beginTransaction();
        try {
            $stockStmt = $this->db->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty2');
            foreach ($cart['items'] as $item) {
                $stockStmt->execute([
                    ':qty'  => $item['qty'],
                    ':id'   => $item['id'],
                    ':qty2' => $item['qty'],
                ]);
                if ($stockStmt->rowCount() === 0) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $item['name'] . ' ». Commande annulée.');
                }
            }

            $orderStmt = $this->db->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_phone, governorate, delivery_address, payment_method, card_holder, card_last4, total_tnd, status, items_summary)
                 VALUES (:uid, :name, :phone, :gov, :addr, :pm, :holder, :last4, :total, :status, :summary)'
            );
            $orderStmt->execute([
                ':uid'     => $userId,
                ':name'    => $name,
                ':phone'   => $phone,
                ':gov'     => $governorate,
                ':addr'    => $address,
                ':pm'      => $paymentMethod,
                ':holder'  => $cardHolder,
                ':last4'   => $cardLast4,
                ':total'   => $cart['total'],
                ':status'  => $status,
                ':summary' => $summaryText,
            ]);

            $this->db->commit();
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => [$e->getMessage()]];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['Erreur lors de la validation de la commande.']];
        }

        $_SESSION['cart'] = [];
        $this->auth->logHistory($userId, 'ORDER_PLACED', 'Commande validée (' . number_format((float) $cart['total'], 2) . ' TND)');

        return [
            'success' => true,
            'message' => 'Commande confirmée (' . number_format((float) $cart['total'], 2) . ' TND) — Mode : ' . $paymentMethod . '.',
        ];
    }

    /**
     * @return OrderModel[]
     */
    public function getUserOrders(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, u.full_name AS account_name
             FROM orders o
             JOIN users u ON o.user_id = u.id
             WHERE o.user_id = :uid
             ORDER BY o.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $orders = [];
        foreach ($stmt->fetchAll() as $row) {
            $orders[] = OrderModel::fromArray($row);
        }
        return $orders;
    }

    public function updateUserOrder(int $userId, array $post): array
    {
        $orderId = (int) ($post['order_id'] ?? 0);
        $phone = preg_replace('/\s+/', '', trim((string) ($post['customer_phone'] ?? '')));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $address = trim((string) ($post['delivery_address'] ?? ''));

        $errors = [];
        if ($orderId <= 0) {
            $errors[] = 'Commande invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', (string) $phone)) {
            $errors[] = 'Téléphone invalide (8 chiffres requis).';
        }
        if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
            $governorate = 'Tunis';
        }
        if (mb_strlen($address) < 8) {
            $errors[] = 'Adresse de livraison requise (min 8 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "UPDATE orders
             SET customer_phone = :phone, governorate = :gov, delivery_address = :addr
             WHERE id = :id AND user_id = :uid AND status = 'pending'"
        );
        $stmt->execute([
            ':phone' => $phone,
            ':gov'   => $governorate,
            ':addr'  => $address,
            ':id'    => $orderId,
            ':uid'   => $userId,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Seule une commande en attente (pending) peut être modifiée.']];
        }

        $this->auth->logHistory($userId, 'ORDER_UPDATED', "Modification livraison commande #{$orderId}");
        return ['success' => true, 'message' => "Commande #{$orderId} mise à jour."];
    }

    public function deleteUserOrder(int $userId, int $orderId): array
    {
        $stmt = $this->db->prepare("DELETE FROM orders WHERE id = :id AND user_id = :uid AND status = 'pending'");
        $stmt->execute([':id' => $orderId, ':uid' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Seule une commande en attente (pending) peut être annulée/supprimée.']];
        }

        $this->auth->logHistory($userId, 'ORDER_DELETED', "Suppression commande #{$orderId}");
        return ['success' => true, 'message' => "Commande #{$orderId} annulée et supprimée."];
    }

    // ------------------------------------------------------------------------
    // MODULE 6 : CHAT IA ORIENTATION SYMPTOMES -> MEDECIN + SECRETAIRE IA
    // ------------------------------------------------------------------------

    public function analyzeSymptomsAndOrient(int $userId, array $post): array
    {
        $symptoms = trim((string) ($post['symptoms'] ?? ''));
        $ageGroup = trim((string) ($post['age_group'] ?? 'adult'));

        if (mb_strlen($symptoms) < 4) {
            return [
                'success' => false,
                'errors'  => ['Décrivez vos symptômes en quelques mots (exemple : douleur poitrine, éruption cutanée, fièvre enfant, vision floue).'],
            ];
        }

        if (!in_array($ageGroup, ['adult', 'child', 'senior'], true)) {
            $ageGroup = 'adult';
        }

        $lower = mb_strtolower($symptoms, 'UTF-8');

        // Détection de sécurité d'urgence vitale (SAMU 190 Tunisie) — toujours évaluée
        $regexEmergency = preg_match('/(douleur\s*thoracique|oppression|perte\s*de\s*connaissance|paralysie|avc|détresse\s*respiratoire|saignement\s*abondant|étouffement|chest\s*pain|sadr)/ui', $lower) === 1;

        // 1. Tentative d'analyse via Gemini API (si GEMINI_API_KEY est configurée)
        $allowedSpecialties = array_keys($this->getMedSpecialtyCatalog());
        $geminiResult = AiClient::triageSymptoms($symptoms, $ageGroup, $allowedSpecialties);

        if ($geminiResult !== null) {
            $aiSource = 'gemini';
            $specialty = $geminiResult['specialty'];
            $isEmergency = $geminiResult['is_emergency'] || $regexEmergency;
            $urgencyBadge = $isEmergency ? 'URGENCE — Appelez le SAMU 190' : $geminiResult['urgency_badge'];
            $guidance = $geminiResult['guidance'];
            if ($isEmergency && stripos($guidance, '190') === false) {
                $guidance = 'ALERTE URGENCE : Contactez immédiatement le SAMU 190 ou rendez-vous aux urgences les plus proches. ' . $guidance;
            }
        } else {
            // 2. Repli automatique sur le moteur de règles hors-ligne
            $aiSource = 'rules';
            $isEmergency = $regexEmergency;
            $specialty = 'Médecine Générale';
            $guidance = 'Votre profil de symptômes oriente vers un Médecin Généraliste (médecin de famille) pour un bilan complet de première ligne.';

            if (preg_match('/(cœur|coeur|poitrine|tension|palpitation|essoufflement|tachycardie|hypertension|cardio|9alb)/ui', $lower)) {
                $specialty = 'Cardiologie';
                $guidance = 'Vos symptômes évoquent un besoin d\'évaluation cardiovasculaire (ECG, mesure tensionnelle, échocardiographie). Consultez un Cardiologue rapidement.';
            } elseif ($ageGroup === 'child' || preg_match('/(bébé|bebe|enfant|nourrisson|vaccin|pédiatr|sgir|radhi3)/ui', $lower)) {
                $specialty = 'Pédiatrie';
                $guidance = 'Compte tenu de l\'âge pédiatrique, un Pédiatre est le spécialiste le plus adapté pour l\'examen clinique et le suivi du carnet de santé.';
            } elseif (preg_match('/(grossesse|enceinte|règles|regles|gynéco|gyneco|utérus|uterus|ovaire|accouchement)/ui', $lower)) {
                $specialty = 'Gynécologie';
                $guidance = 'Ces symptômes relèvent d\'un suivi en Gynécologie-Obstétrique pour un examen clinique ou une échographie adaptée.';
            } elseif (preg_match('/(peau|bouton|eczéma|eczema|démangeaison|allergie|tache|acné|psoriasis|chute\s*de\s*cheveux|jeld)/ui', $lower)) {
                $specialty = 'Dermatologie';
                $guidance = 'Les signes cutanés nécessitent l\'avis d\'un Dermatologue (dermatoscopie, bilan allergique et prescription topique adaptée).';
            } elseif (preg_match('/(œil|oeil|yeux|vision|vue|flou|lunette|myopie|larmoiement|3in)/ui', $lower)) {
                $specialty = 'Ophtalmologie';
                $guidance = 'Pour les troubles visuels ou oculaires, consultez un Ophtalmologue pour un examen de réfraction et contrôle du fond d\'œil.';
            } elseif (preg_match('/(oreille|otite|sinus|gorge|angine|nez|vertige|acouphène|audition|wedhn)/ui', $lower)) {
                $specialty = 'ORL';
                $guidance = 'Les douleurs d\'oreille, sinus, gorge ou vertiges relèvent d\'un médecin ORL (Oto-Rhino-Laryngologiste).';
            } elseif (preg_match('/(estomac|ventre|digestion|diarrhée|diarrhee|constipation|nausée|nausee|vomissement|reflux|brûlure|brulure|foie|intestin|kerch|ma3da)/ui', $lower)) {
                $specialty = 'Gastro-entérologie';
                $guidance = 'Les troubles digestifs ou abdominaux orientent vers un Gastro-entérologue pour un bilan digestif ciblé.';
            } elseif (preg_match('/(diabète|diabete|glycémie|glycemie|thyroïde|thyroide|hormone|insuline|sucre|sokor)/ui', $lower)) {
                $specialty = 'Endocrinologie';
                $guidance = 'Un bilan hormonal ou glycémique relève d\'un Endocrinologue-Diabétologue pour ajuster votre suivi.';
            } elseif (preg_match('/(fracture|entorse|genou|dos|lombaire|articulation|épaule|epaule|cheville|os\b|arthrose|sciatique|dhahr|rokba)/ui', $lower)) {
                $specialty = 'Orthopédie';
                $guidance = 'Les douleurs osseuses, articulaires ou traumatismes nécessitent l\'évaluation d\'un Chirurgien Orthopédiste.';
            } elseif (preg_match('/(migraine|céphalée|cephalee|maux\s*de\s*tête|épilepsie|epilepsie|tremblement|fourmillement|engourdissement|nerf|mémoire|memoire)/ui', $lower)) {
                $specialty = 'Neurologie';
                $guidance = 'Les migraines sévères ou troubles neurologiques nécessitent une consultation en Neurologie.';
            } elseif (preg_match('/(phobie|traumatisme|thérapie|therapie|couple|familial|gestion\s*du\s*stress)/ui', $lower)) {
                $specialty = 'Psychothérapie';
                $guidance = 'Un accompagnement en Psychothérapie (TCC ou thérapie de soutien) est recommandé pour vous aider sereinement.';
            } elseif (preg_match('/(anxiété|anxiete|angoisse|dépression|depression|insomnie|sommeil|burn[\s-]?out|tristesse|panique|stress)/ui', $lower)) {
                $specialty = 'Psychiatrie';
                $guidance = 'En cas d\'anxiété persistante, troubles du sommeil ou détresse psychologique, consultez un Psychiatre pour une prise en charge adaptée.';
            }

            $urgencyBadge = $isEmergency ? 'URGENCE — Appelez le SAMU 190' : 'Orientation : ' . $specialty;
            if ($isEmergency) {
                $guidance = 'ALERTE URGENCE : En cas de douleur thoracique intense, paralysie ou détresse respiratoire, contactez immédiatement le SAMU 190 ou rendez-vous aux urgences les plus proches. ' . $guidance;
            }
        }

        $matchingDoctors = $this->getDoctors($specialty);
        if (empty($matchingDoctors)) {
            $matchingDoctors = $this->getDoctors();
        }
        $recommendedDocName = !empty($matchingDoctors) ? $matchingDoctors[0]->getDisplayName() : 'Médecin de garde Rendezvouya';

        $stmt = $this->db->prepare(
            'INSERT INTO ai_consultations (user_id, age_group, symptoms, recommended_specialty, recommended_doctor, urgency_badge, guidance_text)
             VALUES (:uid, :age, :sym, :spec, :doc, :urg, :guide)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':age'   => $ageGroup,
            ':sym'   => $symptoms,
            ':spec'  => $specialty,
            ':doc'   => $recommendedDocName,
            ':urg'   => $urgencyBadge,
            ':guide' => $guidance,
        ]);

        $this->auth->logHistory($userId, 'AI_TRIAGE', "Orientation IA ({$aiSource}) : {$specialty} ({$recommendedDocName})");

        return [
            'success'               => true,
            'ai_source'             => $aiSource,
            'is_emergency'          => $isEmergency,
            'recommended_specialty' => $specialty,
            'recommended_doctor'    => $recommendedDocName,
            'urgency_badge'         => $urgencyBadge,
            'guidance'              => $guidance,
            'matching_doctors'      => $matchingDoctors,
        ];
    }

    public function getRecentAiConsultations(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ai_consultations WHERE user_id = :uid ORDER BY id DESC LIMIT 10'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------------
    // ESPACE MEDECIN : GESTION DE L'AGENDA & STATUT RDV
    // ------------------------------------------------------------------------

    public function updateDoctorAppointmentStatus(int $appointmentId, int $doctorId, string $status): array
    {
        $allowed = ['confirmed', 'pending', 'completed', 'cancelled'];
        if ($appointmentId <= 0 || !in_array($status, $allowed, true)) {
            return ['success' => false, 'errors' => ['Statut ou rendez-vous invalide.']];
        }

        $stmt = $this->db->prepare(
            'UPDATE appointments SET status = :status WHERE id = :id AND doctor_id = :did'
        );
        $stmt->execute([':status' => $status, ':id' => $appointmentId, ':did' => $doctorId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable ou non autorisé.']];
        }

        $this->auth->logHistory($doctorId, 'RDV_STATUS', "Mise à jour du RDV #{$appointmentId} en {$status}");
        return ['success' => true, 'message' => 'Statut du rendez-vous mis à jour.'];
    }

    // ------------------------------------------------------------------------
    // ESPACE CLINIQUE : MEDECINS, OFFRES & CANDIDATURES RECUES
    // ------------------------------------------------------------------------

    public function getClinicCandidatureDetail(UserModel $clinic, int $candidatureId): ?array
    {
        if ($candidatureId <= 0) {
            return null;
        }
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $stmt = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name, o.contract_type, o.governorate AS offer_governorate
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE c.id = :cid AND o.clinic_name = :cname
             LIMIT 1'
        );
        $stmt->execute([':cid' => $candidatureId, ':cname' => $clinicName]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $candidature = CandidatureModel::fromArray($row);
        $applicant = $this->auth->findById($candidature->getUserId());
        $certificates = [];
        if ($applicant !== null && $applicant->getRole() === 'doctor') {
            $certStmt = $this->db->prepare(
                'SELECT id, title, institution, year_obtained, image_path
                 FROM doctor_certificates WHERE doctor_id = :id ORDER BY year_obtained DESC, id DESC'
            );
            $certStmt->execute([':id' => $applicant->getId()]);
            $certificates = $certStmt->fetchAll();
        }

        return [
            'candidature'  => $candidature,
            'applicant'    => $applicant,
            'certificates' => $certificates,
            'offerMeta'    => [
                'contract_type' => (string) ($row['contract_type'] ?? ''),
                'governorate'   => (string) ($row['offer_governorate'] ?? ''),
            ],
        ];
    }

    public function getClinicDashboardData(UserModel $clinic): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();

        // Médecins rattachés à la clinique (même gouvernorat uniquement)
        $stmtDoc = $this->db->prepare(
            "SELECT * FROM users WHERE role = 'doctor' AND governorate = :gov ORDER BY full_name ASC"
        );
        $stmtDoc->execute([':gov' => $clinic->getGovernorate()]);
        $doctors = [];
        foreach ($stmtDoc->fetchAll() as $row) {
            $doctors[] = UserModel::fromArray($row);
        }

        // Offres de cette clinique (ou toutes si la clinique n'a pas encore publié)
        $stmtOff = $this->db->prepare(
            'SELECT * FROM clinic_offers WHERE clinic_name = :cname ORDER BY id DESC'
        );
        $stmtOff->execute([':cname' => $clinicName]);
        $offers = [];
        foreach ($stmtOff->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }

        // Candidatures reçues pour les offres de cette clinique (jointure candidatures + clinic_offers)
        $stmtCand = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE o.clinic_name = :cname
             ORDER BY c.id DESC'
        );
        $stmtCand->execute([':cname' => $clinicName]);
        $candidatures = [];
        foreach ($stmtCand->fetchAll() as $row) {
            $candidatures[] = CandidatureModel::fromArray($row);
        }

        return [
            'doctors'      => $doctors,
            'offers'       => $offers,
            'candidatures' => $candidatures,
        ];
    }

    public function createOfferByClinic(UserModel $clinic, array $post): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? $clinic->getGovernorate()));
        $contractType = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salaryRange = trim((string) ($post['salary_range'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($title) < 4) {
            $errors[] = 'Le titre du poste est obligatoire (minimum 4 caractères).';
        }
        if (mb_strlen($specialty) < 2) {
            $errors[] = 'La spécialité recherchée est obligatoire.';
        }
        if (mb_strlen($description) < 10) {
            $errors[] = 'La description du poste doit contenir au moins 10 caractères.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO clinic_offers (clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:cname, :title, :spec, :gov, :contract, :salary, :desc, :status)'
        );
        $stmt->execute([
            ':cname'    => $clinicName,
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contractType !== '' ? $contractType : 'CDI',
            ':salary'   => $salaryRange,
            ':desc'     => $description,
            ':status'   => 'open',
        ]);

        $this->auth->logHistory($clinic->getId(), 'OFFER_CREATE', "Offre publiée : {$title}");
        return ['success' => true, 'message' => 'Offre publiée avec succès.'];
    }

    public function updateCandidatureStatusByClinic(UserModel $clinic, int $candidatureId, string $status): array
    {
        $allowed = ['pending', 'accepted', 'rejected'];
        if ($candidatureId <= 0 || !in_array($status, $allowed, true)) {
            return ['success' => false, 'errors' => ['Statut ou candidature invalide.']];
        }

        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $stmt = $this->db->prepare(
            'UPDATE candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             SET c.status = :status
             WHERE c.id = :id AND o.clinic_name = :cname'
        );
        $stmt->execute([
            ':status' => $status,
            ':id'     => $candidatureId,
            ':cname'  => $clinicName,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Candidature introuvable pour votre clinique.']];
        }

        $this->auth->logHistory($clinic->getId(), 'CAND_STATUS', "Candidature #{$candidatureId} marquée {$status}");
        return ['success' => true, 'message' => 'Statut de la candidature mis à jour.'];
    }

    public function updateOfferByClinic(UserModel $clinic, array $post): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $offerId = (int) ($post['offer_id'] ?? 0);
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? $clinic->getGovernorate()));
        $contractType = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salaryRange = trim((string) ($post['salary_range'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $status = trim((string) ($post['status'] ?? 'open'));

        $errors = [];
        if ($offerId <= 0) {
            $errors[] = 'Offre invalide.';
        }
        if (mb_strlen($title) < 4) {
            $errors[] = 'Le titre du poste est obligatoire (minimum 4 caractères).';
        }
        if (mb_strlen($specialty) < 2) {
            $errors[] = 'La spécialité est obligatoire.';
        }
        if (mb_strlen($description) < 10) {
            $errors[] = 'La description doit contenir au moins 10 caractères.';
        }
        if (!in_array($status, ['open', 'closed'], true)) {
            $status = 'open';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE clinic_offers
             SET title = :title, specialty = :spec, governorate = :gov, contract_type = :contract,
                 salary_range = :salary, description = :desc, status = :status
             WHERE id = :id AND clinic_name = :cname'
        );
        $stmt->execute([
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contractType !== '' ? $contractType : 'CDI',
            ':salary'   => $salaryRange,
            ':desc'     => $description,
            ':status'   => $status,
            ':id'       => $offerId,
            ':cname'    => $clinicName,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Offre introuvable ou aucune modification effectuée.']];
        }

        $this->auth->logHistory($clinic->getId(), 'OFFER_UPDATE', "Offre #{$offerId} mise à jour : {$title}");
        return ['success' => true, 'message' => "Offre « {$title} » mise à jour."];
    }

    public function deleteOfferByClinic(UserModel $clinic, int $offerId): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $stmt = $this->db->prepare('DELETE FROM clinic_offers WHERE id = :id AND clinic_name = :cname');
        $stmt->execute([':id' => $offerId, ':cname' => $clinicName]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Offre introuvable pour votre clinique.']];
        }

        $this->auth->logHistory($clinic->getId(), 'OFFER_DELETE', "Offre #{$offerId} supprimée");
        return ['success' => true, 'message' => "Offre #{$offerId} supprimée."];
    }

    public function deleteCandidatureByClinic(UserModel $clinic, int $candidatureId): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $stmt = $this->db->prepare(
            'DELETE c FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE c.id = :id AND o.clinic_name = :cname'
        );
        $stmt->execute([':id' => $candidatureId, ':cname' => $clinicName]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Candidature introuvable pour votre clinique.']];
        }

        $this->auth->logHistory($clinic->getId(), 'CAND_DELETE', "Candidature #{$candidatureId} supprimée");
        return ['success' => true, 'message' => "Candidature #{$candidatureId} supprimée."];
    }

    // ------------------------------------------------------------------------
    // FICHES PATIENTS PRIVEES DU CABINET (MEDECIN + SECRETAIRE)
    // ------------------------------------------------------------------------

    /**
     * Retourne toutes les fiches patients du cabinet d'un médecin (filtrables par nom/tél/email) + leurs consultations.
     */
    public function getCabinetFiches(int $doctorId, string $search = ''): array
    {
        $sql = 'SELECT pf.*, u.full_name AS patient_name, u.email AS patient_email, u.phone AS patient_phone, u.governorate AS patient_gov
                FROM patient_fiches pf
                INNER JOIN users u ON u.id = pf.patient_id
                WHERE pf.doctor_id = :did';
        $params = [':did' => $doctorId];

        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE :s1 OR u.phone LIKE :s2 OR u.email LIKE :s3)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
        }

        $sql .= ' ORDER BY u.full_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $fiches = $stmt->fetchAll();

        $entryStmt = $this->db->prepare(
            'SELECT fe.*, u.full_name AS author_name
             FROM fiche_entries fe
             INNER JOIN users u ON u.id = fe.created_by
             WHERE fe.fiche_id = :fid
             ORDER BY fe.visit_date DESC, fe.id DESC'
        );

        foreach ($fiches as &$f) {
            $entryStmt->execute([':fid' => (int) $f['id']]);
            $f['entries'] = $entryStmt->fetchAll();
        }
        unset($f);

        return $fiches;
    }

    /**
     * Liste des patients du cabinet (ayant déjà pris RDV avec ce médecin ou tous les patients inscrits).
     */
    public function getSelectablePatientsForCabinet(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT u.id, u.full_name, u.email, u.phone
             FROM users u
             LEFT JOIN appointments a ON a.patient_id = u.id AND a.doctor_id = :did
             WHERE u.role = 'user'
             ORDER BY (a.id IS NOT NULL) DESC, u.full_name ASC"
        );
        $stmt->execute([':did' => $doctorId]);
        return $stmt->fetchAll();
    }

    /**
     * Création ou mise à jour de la fiche administrative/médicale par la Secrétaire ou le Médecin.
     */
    public function saveCabinetFiche(int $doctorId, int $actorUserId, array $post): array
    {
        $patientId = (int) ($post['patient_id'] ?? 0);

        $patient = $this->auth->findById($patientId);
        if ($patient === null || $patient->getRole() !== 'user') {
            return ['success' => false, 'errors' => ['Patient introuvable.']];
        }

        // Conserver les champs existants non présents dans le formulaire (ex: création rapide médecin)
        $existingStmt = $this->db->prepare('SELECT * FROM patient_fiches WHERE doctor_id = :did AND patient_id = :pid LIMIT 1');
        $existingStmt->execute([':did' => $doctorId, ':pid' => $patientId]);
        $existing = $existingStmt->fetch() ?: null;

        $cnamStatus = array_key_exists('cnam_status', $post)
            ? trim((string) $post['cnam_status'])
            : (string) ($existing['cnam_status'] ?? 'Non vérifié');
        $bloodGroup = array_key_exists('blood_group', $post)
            ? trim((string) $post['blood_group'])
            : (string) ($existing['blood_group'] ?? '');
        $allergies = array_key_exists('allergies', $post)
            ? trim((string) $post['allergies'])
            : (string) ($existing['allergies'] ?? '');
        $chronic = array_key_exists('chronic_conditions', $post)
            ? trim((string) $post['chronic_conditions'])
            : (string) ($existing['chronic_conditions'] ?? '');
        $adminNotes = array_key_exists('admin_notes', $post)
            ? trim((string) $post['admin_notes'])
            : (string) ($existing['admin_notes'] ?? '');

        if (!in_array($bloodGroup, AuthController::ALLOWED_BLOOD_GROUPS, true)) {
            $bloodGroup = '';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO patient_fiches (doctor_id, patient_id, cnam_status, blood_group, allergies, chronic_conditions, admin_notes, updated_by)
             VALUES (:did, :pid, :cnam, :bg, :all, :chr, :notes, :actor)
             ON DUPLICATE KEY UPDATE
               cnam_status = VALUES(cnam_status),
               blood_group = VALUES(blood_group),
               allergies = VALUES(allergies),
               chronic_conditions = VALUES(chronic_conditions),
               admin_notes = VALUES(admin_notes),
               updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            ':did'   => $doctorId,
            ':pid'   => $patientId,
            ':cnam'  => mb_substr($cnamStatus !== '' ? $cnamStatus : 'Non vérifié', 0, 60),
            ':bg'    => $bloodGroup,
            ':all'   => $allergies,
            ':chr'   => $chronic,
            ':notes' => $adminNotes,
            ':actor' => $actorUserId,
        ]);

        $this->auth->logHistory($actorUserId, 'CABINET_FICHE', 'Mise à jour fiche cabinet pour ' . $patient->getFullName());
        return ['success' => true, 'message' => 'Fiche patient enregistrée dans le cabinet.'];
    }

    /**
     * Ajout d'une consultation / ordonnance — STRICTEMENT réservé au Médecin.
     */
    public function addOrdonnanceEntry(int $doctorId, array $post): array
    {
        $ficheId = (int) ($post['fiche_id'] ?? 0);
        $visitDate = trim((string) ($post['visit_date'] ?? date('Y-m-d')));
        $vitals = trim((string) ($post['vitals'] ?? ''));
        $diagnosis = trim((string) ($post['diagnosis'] ?? ''));
        $ordonnance = trim((string) ($post['ordonnance'] ?? ''));

        $errors = [];
        if ($ficheId <= 0) {
            $errors[] = 'Fiche patient invalide.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            $visitDate = date('Y-m-d');
        }
        if (mb_strlen($diagnosis) < 3) {
            $errors[] = 'Le diagnostic / motif clinique est requis (min 3 caractères).';
        }
        if (mb_strlen($ordonnance) < 3) {
            $errors[] = 'Le contenu de l\'ordonnance est requis (min 3 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Vérifier que cette fiche appartient bien à ce médecin
        $check = $this->db->prepare('SELECT id FROM patient_fiches WHERE id = :fid AND doctor_id = :did');
        $check->execute([':fid' => $ficheId, ':did' => $doctorId]);
        if (!$check->fetch()) {
            return ['success' => false, 'errors' => ['Accès refusé : cette fiche n\'appartient pas à votre cabinet.']];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO fiche_entries (fiche_id, visit_date, vitals, diagnosis, ordonnance, created_by)
             VALUES (:fid, :vdate, :vitals, :diag, :ord, :did)'
        );
        $stmt->execute([
            ':fid'    => $ficheId,
            ':vdate'  => $visitDate,
            ':vitals' => mb_substr($vitals, 0, 150),
            ':diag'   => $diagnosis,
            ':ord'    => $ordonnance,
            ':did'    => $doctorId,
        ]);

        $this->auth->logHistory($doctorId, 'ORDONNANCE_ADD', "Ordonnance enregistrée sur la fiche #{$ficheId}");
        return ['success' => true, 'message' => 'Ordonnance et note médicale ajoutées à la fiche.'];
    }

    public function deleteCabinetFiche(int $doctorId, int $ficheId): array
    {
        $stmt = $this->db->prepare('DELETE FROM patient_fiches WHERE id = :fid AND doctor_id = :did');
        $stmt->execute([':fid' => $ficheId, ':did' => $doctorId]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Fiche introuvable dans votre cabinet.']];
        }
        $this->auth->logHistory($doctorId, 'CABINET_FICHE_DELETE', "Suppression fiche cabinet #{$ficheId}");
        return ['success' => true, 'message' => "Fiche patient #{$ficheId} supprimée."];
    }

    public function updateOrdonnanceEntry(int $doctorId, array $post): array
    {
        $entryId = (int) ($post['entry_id'] ?? 0);
        $visitDate = trim((string) ($post['visit_date'] ?? date('Y-m-d')));
        $vitals = trim((string) ($post['vitals'] ?? ''));
        $diagnosis = trim((string) ($post['diagnosis'] ?? ''));
        $ordonnance = trim((string) ($post['ordonnance'] ?? ''));

        $errors = [];
        if ($entryId <= 0) {
            $errors[] = 'Consultation invalide.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
            $visitDate = date('Y-m-d');
        }
        if (mb_strlen($diagnosis) < 3) {
            $errors[] = 'Le diagnostic est requis (min 3 caractères).';
        }
        if (mb_strlen($ordonnance) < 3) {
            $errors[] = 'Le contenu de l\'ordonnance est requis (min 3 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE fiche_entries fe
             INNER JOIN patient_fiches pf ON pf.id = fe.fiche_id
             SET fe.visit_date = :vdate, fe.vitals = :vitals, fe.diagnosis = :diag, fe.ordonnance = :ord
             WHERE fe.id = :eid AND pf.doctor_id = :did'
        );
        $stmt->execute([
            ':vdate'  => $visitDate,
            ':vitals' => mb_substr($vitals, 0, 150),
            ':diag'   => $diagnosis,
            ':ord'    => $ordonnance,
            ':eid'    => $entryId,
            ':did'    => $doctorId,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Ordonnance introuvable ou aucune modification effectuée.']];
        }

        $this->auth->logHistory($doctorId, 'ORDONNANCE_UPDATE', "Modification ordonnance #{$entryId}");
        return ['success' => true, 'message' => "Ordonnance #{$entryId} mise à jour."];
    }

    public function deleteOrdonnanceEntry(int $doctorId, int $entryId): array
    {
        $stmt = $this->db->prepare(
            'DELETE fe FROM fiche_entries fe
             INNER JOIN patient_fiches pf ON pf.id = fe.fiche_id
             WHERE fe.id = :eid AND pf.doctor_id = :did'
        );
        $stmt->execute([':eid' => $entryId, ':did' => $doctorId]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Ordonnance introuvable dans votre cabinet.']];
        }
        $this->auth->logHistory($doctorId, 'ORDONNANCE_DELETE', "Suppression ordonnance #{$entryId}");
        return ['success' => true, 'message' => "Ordonnance #{$entryId} supprimée."];
    }

    // ------------------------------------------------------------------------
    // RECRUTEMENT DE SECRETAIRE PAR UN MEDECIN (OFFRES & CANDIDATURES)
    // ------------------------------------------------------------------------

    public function getDoctorSecretaryRecruitment(UserModel $doctor): array
    {
        $cabinetLabel = 'Cabinet ' . $doctor->getDisplayName();

        $stmtOff = $this->db->prepare(
            'SELECT * FROM clinic_offers WHERE clinic_name = :cname ORDER BY id DESC'
        );
        $stmtOff->execute([':cname' => $cabinetLabel]);
        $offers = [];
        foreach ($stmtOff->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }

        $stmtCand = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE o.clinic_name = :cname
             ORDER BY c.id DESC'
        );
        $stmtCand->execute([':cname' => $cabinetLabel]);
        $candidatures = [];
        foreach ($stmtCand->fetchAll() as $row) {
            $candidatures[] = CandidatureModel::fromArray($row);
        }

        return ['offers' => $offers, 'candidatures' => $candidatures];
    }

    public function createSecretaryOfferByDoctor(UserModel $doctor, array $post): array
    {
        $cabinetLabel = 'Cabinet ' . $doctor->getDisplayName();
        $title = trim((string) ($post['title'] ?? 'Secrétaire Médicale'));
        $contract = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($title) < 4) {
            $errors[] = 'L\'intitulé du poste est requis (min 4 caractères).';
        }
        if (mb_strlen($desc) < 10) {
            $errors[] = 'La description du poste est requise (min 10 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO clinic_offers (clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:cname, :title, :spec, :gov, :contract, :salary, :desc, :status)'
        );
        $stmt->execute([
            ':cname'    => $cabinetLabel,
            ':title'    => $title,
            ':spec'     => 'Secrétariat Médical',
            ':gov'      => $doctor->getGovernorate(),
            ':contract' => $contract !== '' ? $contract : 'CDI',
            ':salary'   => $salary,
            ':desc'     => $desc,
            ':status'   => 'open',
        ]);

        $this->auth->logHistory($doctor->getId(), 'SEC_OFFER_CREATE', "Offre recrutement secrétaire publiée : {$title}");
        return ['success' => true, 'message' => 'Offre de recrutement publiée ! Les candidats peuvent désormais postuler depuis la page Offres.'];
    }

    public function hireSecretaryFromCandidature(UserModel $doctor, int $candidatureId): array
    {
        $cabinetLabel = 'Cabinet ' . $doctor->getDisplayName();
        $stmt = $this->db->prepare(
            'SELECT c.id, c.user_id, c.applicant_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE c.id = :cid AND o.clinic_name = :cname'
        );
        $stmt->execute([':cid' => $candidatureId, ':cname' => $cabinetLabel]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Candidature introuvable pour votre cabinet.']];
        }

        $this->db->prepare("UPDATE candidatures SET status = 'accepted' WHERE id = :cid")
            ->execute([':cid' => $candidatureId]);

        $this->db->prepare("UPDATE users SET role = 'secretary', employer_doctor_id = :did WHERE id = :uid AND role IN ('user', 'secretary')")
            ->execute([':did' => $doctor->getId(), ':uid' => (int) $row['user_id']]);

        $this->auth->logHistory($doctor->getId(), 'SEC_HIRED', 'Secrétaire recrutée : ' . (string) $row['applicant_name']);
        return ['success' => true, 'message' => (string) $row['applicant_name'] . ' a été recrutée et rattachée comme secrétaire de votre cabinet !'];
    }
}
