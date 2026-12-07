<?php

declare(strict_types=1);

/**
 * PatientFicheModel — Entité pure MVC pour Dossier Patient Cabinet (Module 4)
 */
class PatientFicheModel
{
    private int $id = 0;
    private int $doctorId = 0;
    private int $patientId = 0;
    private string $doctorName = '';
    private string $patientName = '';
    private string $cnamStatus = 'Non vérifié';
    private string $bloodGroup = '';
    private string $allergies = '';
    private string $chronicConditions = '';
    private string $adminNotes = '';
    private int $entryCount = 0;
    private string $updatedAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getDoctorId(): int { return $this->doctorId; }
    public function setDoctorId(int $doctorId): void { $this->doctorId = $doctorId; }

    public function getPatientId(): int { return $this->patientId; }
    public function setPatientId(int $patientId): void { $this->patientId = $patientId; }

    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $doctorName): void { $this->doctorName = $doctorName; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getCnamStatus(): string { return $this->cnamStatus; }
    public function setCnamStatus(string $cnamStatus): void { $this->cnamStatus = $cnamStatus; }

    public function getBloodGroup(): string { return $this->bloodGroup; }
    public function setBloodGroup(string $bloodGroup): void { $this->bloodGroup = $bloodGroup; }

    public function getAllergies(): string { return $this->allergies; }
    public function setAllergies(string $allergies): void { $this->allergies = $allergies; }

    public function getChronicConditions(): string { return $this->chronicConditions; }
    public function setChronicConditions(string $chronicConditions): void { $this->chronicConditions = $chronicConditions; }

    public function getAdminNotes(): string { return $this->adminNotes; }
    public function setAdminNotes(string $adminNotes): void { $this->adminNotes = $adminNotes; }

    public function getEntryCount(): int { return $this->entryCount; }
    public function setEntryCount(int $entryCount): void { $this->entryCount = $entryCount; }

    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public static function fromArray(array $row): self
    {
        $fiche = new self();
        $fiche->setId((int) ($row['id'] ?? 0));
        $fiche->setDoctorId((int) ($row['doctor_id'] ?? 0));
        $fiche->setPatientId((int) ($row['patient_id'] ?? 0));
        $fiche->setDoctorName((string) ($row['doctor_name'] ?? ''));
        $fiche->setPatientName((string) ($row['patient_name'] ?? ''));
        $fiche->setCnamStatus((string) ($row['cnam_status'] ?? 'Non vérifié'));
        $fiche->setBloodGroup((string) ($row['blood_group'] ?? ''));
        $fiche->setAllergies((string) ($row['allergies'] ?? ''));
        $fiche->setChronicConditions((string) ($row['chronic_conditions'] ?? ''));
        $fiche->setAdminNotes((string) ($row['admin_notes'] ?? ''));
        $fiche->setEntryCount((int) ($row['entry_count'] ?? 0));
        $fiche->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        return $fiche;
    }
}
