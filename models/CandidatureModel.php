<?php

declare(strict_types=1);

class CandidatureModel
{
    private int $id = 0;
    private int $offerId = 0;
    private int $userId = 0;
    private string $offerTitle = '';
    private string $clinicName = '';
    private string $applicantName = '';
    private string $applicantEmail = '';
    private string $applicantPhone = '';
    private string $specialty = '';
    private int $experienceYears = 0;
    private string $motivation = '';
    private string $status = 'pending';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getOfferId(): int { return $this->offerId; }
    public function setOfferId(int $offerId): void { $this->offerId = $offerId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getOfferTitle(): string { return $this->offerTitle; }
    public function setOfferTitle(string $offerTitle): void { $this->offerTitle = $offerTitle; }

    public function getClinicName(): string { return $this->clinicName; }
    public function setClinicName(string $clinicName): void { $this->clinicName = $clinicName; }

    public function getApplicantName(): string { return $this->applicantName; }
    public function setApplicantName(string $applicantName): void { $this->applicantName = $applicantName; }

    public function getApplicantEmail(): string { return $this->applicantEmail; }
    public function setApplicantEmail(string $applicantEmail): void { $this->applicantEmail = $applicantEmail; }

    public function getApplicantPhone(): string { return $this->applicantPhone; }
    public function setApplicantPhone(string $applicantPhone): void { $this->applicantPhone = $applicantPhone; }

    public function getSpecialty(): string { return $this->specialty; }
    public function setSpecialty(string $specialty): void { $this->specialty = $specialty; }

    public function getExperienceYears(): int { return $this->experienceYears; }
    public function setExperienceYears(int $experienceYears): void { $this->experienceYears = $experienceYears; }

    public function getMotivation(): string { return $this->motivation; }
    public function setMotivation(string $motivation): void { $this->motivation = $motivation; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $cand = new self();
        $cand->setId((int) ($row['id'] ?? 0));
        $cand->setOfferId((int) ($row['offer_id'] ?? 0));
        $cand->setUserId((int) ($row['user_id'] ?? 0));
        $cand->setOfferTitle((string) ($row['offer_title'] ?? ''));
        $cand->setClinicName((string) ($row['clinic_name'] ?? ''));
        $cand->setApplicantName((string) ($row['applicant_name'] ?? ''));
        $cand->setApplicantEmail((string) ($row['applicant_email'] ?? ''));
        $cand->setApplicantPhone((string) ($row['applicant_phone'] ?? ''));
        $cand->setSpecialty((string) ($row['specialty'] ?? ''));
        $cand->setExperienceYears((int) ($row['experience_years'] ?? 0));
        $cand->setMotivation((string) ($row['motivation'] ?? ''));
        $cand->setStatus((string) ($row['status'] ?? 'pending'));
        $cand->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $cand;
    }
}
