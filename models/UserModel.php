<?php

declare(strict_types=1);

/**
 * UserModel — Entité pure MVC (Workshop 1)
 * Contient UNIQUEMENT des attributs privés typés, des getters/setters et fromArray().
 * Aucune requête SQL ni logique métier.
 */
class UserModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'user';
    private ?int $employerDoctorId = null;
    private string $doctorTitle = '';
    private string $fullName = '';
    private string $phone = '';
    private string $governorate = 'Tunis';
    private string $address = '';
    private ?float $latitude = null;
    private ?float $longitude = null;
    private string $specialty = '';
    private string $cnamMode = 'Conventionné CNAM';
    private float $consultationFee = 45.0;
    private string $avatarPath = '';
    private string $bio = '';
    private string $bloodGroup = '';
    private string $allergies = '';
    private string $chronicConditions = '';
    private string $createdAt = '';

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function getDoctorTitle(): string
    {
        return $this->doctorTitle;
    }

    public function setDoctorTitle(string $doctorTitle): void
    {
        $this->doctorTitle = $doctorTitle;
    }

    public function getDisplayName(): string
    {
        $name = trim($this->fullName);
        if ($name === '') {
            return $this->username;
        }
        if ($this->role === 'doctor' && $this->doctorTitle !== '') {
            return $this->doctorTitle . ' ' . $name;
        }
        return $name;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): void
    {
        $this->fullName = $fullName;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): void
    {
        $this->phone = $phone;
    }

    public function getGovernorate(): string
    {
        return $this->governorate;
    }

    public function setGovernorate(string $governorate): void
    {
        $this->governorate = $governorate;
    }

    public function getSpecialty(): string
    {
        return $this->specialty;
    }

    public function setSpecialty(string $specialty): void
    {
        $this->specialty = $specialty;
    }

    public function getCnamMode(): string
    {
        return $this->cnamMode;
    }

    public function setCnamMode(string $cnamMode): void
    {
        $this->cnamMode = $cnamMode;
    }

    public function getConsultationFee(): float
    {
        return $this->consultationFee;
    }

    public function setConsultationFee(float $consultationFee): void
    {
        $this->consultationFee = $consultationFee;
    }

    public function getBloodGroup(): string
    {
        return $this->bloodGroup;
    }

    public function setBloodGroup(string $bloodGroup): void
    {
        $this->bloodGroup = $bloodGroup;
    }

    public function getAllergies(): string
    {
        return $this->allergies;
    }

    public function setAllergies(string $allergies): void
    {
        $this->allergies = $allergies;
    }

    public function getChronicConditions(): string
    {
        return $this->chronicConditions;
    }

    public function setChronicConditions(string $chronicConditions): void
    {
        $this->chronicConditions = $chronicConditions;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getAddress(): string { return $this->address; }
    public function setAddress(string $address): void { $this->address = $address; }

    public function getLatitude(): ?float { return $this->latitude; }
    public function setLatitude(?float $latitude): void { $this->latitude = $latitude; }

    public function getLongitude(): ?float { return $this->longitude; }
    public function setLongitude(?float $longitude): void { $this->longitude = $longitude; }

    public function getAvatarPath(): string { return $this->avatarPath; }
    public function setAvatarPath(string $avatarPath): void { $this->avatarPath = $avatarPath; }

    public function getBio(): string { return $this->bio; }
    public function setBio(string $bio): void { $this->bio = $bio; }

    public function getEmployerDoctorId(): ?int { return $this->employerDoctorId; }
    public function setEmployerDoctorId(?int $employerDoctorId): void { $this->employerDoctorId = $employerDoctorId; }

    public static function fromArray(array $row): self
    {
        $user = new self();
        $user->setId((int) ($row['id'] ?? 0));
        $user->setUsername((string) ($row['username'] ?? ''));
        $user->setEmail((string) ($row['email'] ?? ''));
        $user->setPassword((string) ($row['password'] ?? ''));
        $user->setRole((string) ($row['role'] ?? 'user'));
        $user->setEmployerDoctorId(isset($row['employer_doctor_id']) && $row['employer_doctor_id'] !== '' ? (int) $row['employer_doctor_id'] : null);
        $user->setDoctorTitle((string) ($row['doctor_title'] ?? ''));
        $user->setFullName((string) ($row['full_name'] ?? ''));
        $user->setPhone((string) ($row['phone'] ?? ''));
        $user->setGovernorate((string) ($row['governorate'] ?? 'Tunis'));
        $user->setAddress((string) ($row['address'] ?? ''));
        $user->setLatitude(isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null);
        $user->setLongitude(isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null);
        $user->setSpecialty((string) ($row['specialty'] ?? ''));
        $user->setCnamMode((string) ($row['cnam_mode'] ?? 'Conventionné CNAM'));
        $user->setConsultationFee((float) ($row['consultation_fee'] ?? 45.0));
        $user->setAvatarPath((string) ($row['avatar_path'] ?? ''));
        $user->setBio((string) ($row['bio'] ?? ''));
        $user->setBloodGroup((string) ($row['blood_group'] ?? ''));
        $user->setAllergies((string) ($row['allergies'] ?? ''));
        $user->setChronicConditions((string) ($row['chronic_conditions'] ?? ''));
        $user->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $user;
    }
}
