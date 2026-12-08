<?php

declare(strict_types=1);

class ClinicOfferModel
{
    private int $id = 0;
    private string $clinicName = '';
    private string $title = '';
    private string $specialty = '';
    private string $governorate = '';
    private string $contractType = 'CDI';
    private string $salaryRange = '';
    private string $description = '';
    private string $status = 'open';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getClinicName(): string { return $this->clinicName; }
    public function setClinicName(string $clinicName): void { $this->clinicName = $clinicName; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getSpecialty(): string { return $this->specialty; }
    public function setSpecialty(string $specialty): void { $this->specialty = $specialty; }

    public function getGovernorate(): string { return $this->governorate; }
    public function setGovernorate(string $governorate): void { $this->governorate = $governorate; }

    public function getContractType(): string { return $this->contractType; }
    public function setContractType(string $contractType): void { $this->contractType = $contractType; }

    public function getSalaryRange(): string { return $this->salaryRange; }
    public function setSalaryRange(string $salaryRange): void { $this->salaryRange = $salaryRange; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $offer = new self();
        $offer->setId((int) ($row['id'] ?? 0));
        $offer->setClinicName((string) ($row['clinic_name'] ?? ''));
        $offer->setTitle((string) ($row['title'] ?? ''));
        $offer->setSpecialty((string) ($row['specialty'] ?? ''));
        $offer->setGovernorate((string) ($row['governorate'] ?? ''));
        $offer->setContractType((string) ($row['contract_type'] ?? 'CDI'));
        $offer->setSalaryRange((string) ($row['salary_range'] ?? ''));
        $offer->setDescription((string) ($row['description'] ?? ''));
        $offer->setStatus((string) ($row['status'] ?? 'open'));
        $offer->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $offer;
    }
}
