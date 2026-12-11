<?php

namespace App\Domain\Warga\Services;

use App\Domain\Warga\Enums\ResidencyStatus;

final readonly class ValidatedImportHousehold
{
    /**
     * @param  list<ValidatedImportMember>  $members
     */
    public function __construct(
        public string $kkNumber,
        public string $address,
        public ResidencyStatus $residencyStatus,
        public ?string $whatsappNumber,
        public string $username,
        public string $headFullName,
        public array $members,
    ) {}
}
