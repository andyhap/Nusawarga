<?php

namespace App\Domain\Warga\Services;

use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use Carbon\CarbonImmutable;

final readonly class ValidatedImportMember
{
    public function __construct(
        public int $rowNumber,
        public string $nik,
        public string $fullName,
        public string $birthPlace,
        public CarbonImmutable $birthDate,
        public Gender $gender,
        public Religion $religion,
        public MaritalStatus $maritalStatus,
        public string $education,
        public string $occupation,
        public Citizenship $citizenship,
        public BloodType $bloodType,
        public FamilyRelationship $familyRelationship,
        public string $fatherName,
        public string $motherName,
    ) {}
}
