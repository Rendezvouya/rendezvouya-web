<?php

declare(strict_types=1);

class AppointmentModel
{
    private int $id = 0;
    private int $patientId = 0;
    private int $doctorId = 0;
    private string $patientName = '';
    private string $doctorName = '';
    private string $doctorSpecialty = '';
    private string $doctorGovernorate = '';
    private string $appointmentDate = '';
    private string $appointmentTime = '';
    private string $visitReason = '';
    private string $cnamCardType = 'jaune';
    private float $estimatedReimbursement = 0.0;
    private float $patientPayRest = 0.0;
    private string $status = 'confirmed';
    private string $notes = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getPatientId(): int { return $this->patientId; }
    public function setPatientId(int $patientId): void { $this->patientId = $patientId; }

    public function getDoctorId(): int { return $this->doctorId; }
    public function setDoctorId(int $doctorId): void { $this->doctorId = $doctorId; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $doctorName): void { $this->doctorName = $doctorName; }

    public function getDoctorSpecialty(): string { return $this->doctorSpecialty; }
    public function setDoctorSpecialty(string $doctorSpecialty): void { $this->doctorSpecialty = $doctorSpecialty; }

    public function getDoctorGovernorate(): string { return $this->doctorGovernorate; }
    public function setDoctorGovernorate(string $doctorGovernorate): void { $this->doctorGovernorate = $doctorGovernorate; }

    public function getAppointmentDate(): string { return $this->appointmentDate; }
    public function setAppointmentDate(string $appointmentDate): void { $this->appointmentDate = $appointmentDate; }

    public function getAppointmentTime(): string { return $this->appointmentTime; }
    public function setAppointmentTime(string $appointmentTime): void { $this->appointmentTime = $appointmentTime; }

    public function getVisitReason(): string { return $this->visitReason; }
    public function setVisitReason(string $visitReason): void { $this->visitReason = $visitReason; }

    public function getCnamCardType(): string { return $this->cnamCardType; }
    public function setCnamCardType(string $cnamCardType): void { $this->cnamCardType = $cnamCardType; }

    public function getEstimatedReimbursement(): float { return $this->estimatedReimbursement; }
    public function setEstimatedReimbursement(float $estimatedReimbursement): void { $this->estimatedReimbursement = $estimatedReimbursement; }

    public function getPatientPayRest(): float { return $this->patientPayRest; }
    public function setPatientPayRest(float $patientPayRest): void { $this->patientPayRest = $patientPayRest; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getNotes(): string { return $this->notes; }
    public function setNotes(string $notes): void { $this->notes = $notes; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $rdv = new self();
        $rdv->setId((int) ($row['id'] ?? 0));
        $rdv->setPatientId((int) ($row['patient_id'] ?? 0));
        $rdv->setDoctorId((int) ($row['doctor_id'] ?? 0));
        $rdv->setPatientName((string) ($row['patient_name'] ?? ''));
        $rdv->setDoctorName((string) ($row['doctor_name'] ?? ''));
        $rdv->setDoctorSpecialty((string) ($row['doctor_specialty'] ?? ''));
        $rdv->setDoctorGovernorate((string) ($row['doctor_governorate'] ?? ''));
        $rdv->setAppointmentDate((string) ($row['appointment_date'] ?? ''));
        $rdv->setAppointmentTime((string) ($row['appointment_time'] ?? ''));
        $rdv->setVisitReason((string) ($row['visit_reason'] ?? ''));
        $rdv->setCnamCardType((string) ($row['cnam_card_type'] ?? 'jaune'));
        $rdv->setEstimatedReimbursement((float) ($row['estimated_reimbursement'] ?? 0.0));
        $rdv->setPatientPayRest((float) ($row['patient_pay_rest'] ?? 0.0));
        $rdv->setStatus((string) ($row['status'] ?? 'confirmed'));
        $rdv->setNotes((string) ($row['notes'] ?? ''));
        $rdv->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $rdv;
    }
}
