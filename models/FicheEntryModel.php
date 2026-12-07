<?php

declare(strict_types=1);

/**
 * FicheEntryModel — Entité pure MVC pour Consultation / Ordonnance (Module 4)
 */
class FicheEntryModel
{
    private int $id = 0;
    private int $ficheId = 0;
    private string $patientName = '';
    private string $doctorName = '';
    private string $visitDate = '';
    private string $vitals = '';
    private string $diagnosis = '';
    private string $ordonnance = '';
    private int $createdBy = 0;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getFicheId(): int { return $this->ficheId; }
    public function setFicheId(int $ficheId): void { $this->ficheId = $ficheId; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $doctorName): void { $this->doctorName = $doctorName; }

    public function getVisitDate(): string { return $this->visitDate; }
    public function setVisitDate(string $visitDate): void { $this->visitDate = $visitDate; }

    public function getVitals(): string { return $this->vitals; }
    public function setVitals(string $vitals): void { $this->vitals = $vitals; }

    public function getDiagnosis(): string { return $this->diagnosis; }
    public function setDiagnosis(string $diagnosis): void { $this->diagnosis = $diagnosis; }

    public function getOrdonnance(): string { return $this->ordonnance; }
    public function setOrdonnance(string $ordonnance): void { $this->ordonnance = $ordonnance; }

    public function getCreatedBy(): int { return $this->createdBy; }
    public function setCreatedBy(int $createdBy): void { $this->createdBy = $createdBy; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $entry = new self();
        $entry->setId((int) ($row['id'] ?? 0));
        $entry->setFicheId((int) ($row['fiche_id'] ?? 0));
        $entry->setPatientName((string) ($row['patient_name'] ?? ''));
        $entry->setDoctorName((string) ($row['doctor_name'] ?? ''));
        $entry->setVisitDate((string) ($row['visit_date'] ?? ''));
        $entry->setVitals((string) ($row['vitals'] ?? ''));
        $entry->setDiagnosis((string) ($row['diagnosis'] ?? ''));
        $entry->setOrdonnance((string) ($row['ordonnance'] ?? ''));
        $entry->setCreatedBy((int) ($row['created_by'] ?? 0));
        $entry->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $entry;
    }
}
