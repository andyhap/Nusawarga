<?php

namespace App\Domain\Warga\Services;

use App\Domain\Akun\Rules\UsernameFormat;
use App\Domain\Shared\Crypto\BlindIndex;
use App\Domain\Warga\Enums\BloodType;
use App\Domain\Warga\Enums\Citizenship;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\Gender;
use App\Domain\Warga\Enums\MaritalStatus;
use App\Domain\Warga\Enums\Religion;
use App\Domain\Warga\Enums\ResidencyStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Validasi dry-run impor data awal warga (Tahap 1) tanpa menulis ke database.
 */
final class ResidentImportValidator
{
    public function __construct(
        private readonly BlindIndex $blindIndex,
    ) {}

    /**
     * @param  list<string>  $headers
     * @param  list<array{row_number: int, values: list<string>}>  $rows
     */
    public function validate(array $headers, array $rows, bool $exceededMaxRows = false): ResidentImportValidationResult
    {
        $fileErrors = [];

        if ($exceededMaxRows) {
            $fileErrors[] = 'Jumlah baris data melebihi batas maksimum '.ResidentImportSchema::MAX_ROWS.' baris.';
        }

        if ($headers === []) {
            $fileErrors[] = 'Baris header tidak ditemukan. Gunakan templat impor yang disediakan.';

            return new ResidentImportValidationResult(
                valid: false,
                totalRows: 0,
                validRows: 0,
                errorRows: 0,
                householdsCount: 0,
                residentsCount: 0,
                fileErrors: $fileErrors,
                rowErrors: [],
                households: [],
            );
        }

        $columnIndexes = $this->mapHeaders($headers);
        $missingHeaders = array_values(array_diff(
            ResidentImportSchema::requiredHeaderColumns(),
            array_keys($columnIndexes),
        ));

        if ($missingHeaders !== []) {
            $fileErrors[] = 'Kolom wajib tidak ditemukan pada header: '.implode(', ', $missingHeaders).'.';

            return new ResidentImportValidationResult(
                valid: false,
                totalRows: count($rows),
                validRows: 0,
                errorRows: count($rows),
                householdsCount: 0,
                residentsCount: 0,
                fileErrors: $fileErrors,
                rowErrors: [],
                households: [],
            );
        }

        if ($rows === []) {
            $fileErrors[] = 'File tidak memiliki baris data untuk diimpor.';

            return new ResidentImportValidationResult(
                valid: false,
                totalRows: 0,
                validRows: 0,
                errorRows: 0,
                householdsCount: 0,
                residentsCount: 0,
                fileErrors: $fileErrors,
                rowErrors: [],
                households: [],
            );
        }

        $today = CarbonImmutable::today('Asia/Makassar');

        /** @var array<int, list<string>> $errorsByRow */
        $errorsByRow = [];
        /** @var array<int, array{kk_masked: string|null, nik_masked: string|null, full_name: string|null}> $rowMeta */
        $rowMeta = [];
        /** @var array<string, int> $seenNikFirstRow */
        $seenNikFirstRow = [];
        /** @var array<string, list<int>> $nikBidxToRows */
        $nikBidxToRows = [];
        /** @var array<string, list<int>> $kkBidxToRows */
        $kkBidxToRows = [];
        /** @var array<string, list<array<string, mixed>>> $rowsByKk */
        $rowsByKk = [];

        $addError = static function (int $rowNumber, string $message) use (&$errorsByRow): void {
            $errorsByRow[$rowNumber][] = $message;
        };

        foreach ($rows as $entry) {
            $rowNumber = $entry['row_number'];
            $values = $entry['values'];
            $get = static fn (string $key): string => isset($columnIndexes[$key])
                ? trim($values[$columnIndexes[$key]] ?? '')
                : '';

            $rawKk = $this->stripIdentifierSeparators($get('no_kk'));
            $rawNik = $this->stripIdentifierSeparators($get('nik'));
            $fullName = $get('nama_lengkap');

            $rowMeta[$rowNumber] = [
                'kk_masked' => $this->maskIdentifier($rawKk),
                'nik_masked' => $this->maskIdentifier($rawNik),
                'full_name' => $fullName !== '' ? $fullName : null,
            ];

            $kkValid = preg_match('/^\d{16}$/', $rawKk) === 1;

            if (! $kkValid) {
                $addError($rowNumber, 'No. KK harus terdiri dari tepat 16 digit angka.');
            } else {
                $kkBidx = $this->blindIndex->compute($rawKk);
                $kkBidxToRows[$kkBidx][] = $rowNumber;
            }

            $nikValid = preg_match('/^\d{16}$/', $rawNik) === 1;

            if (! $nikValid) {
                $addError($rowNumber, 'NIK harus terdiri dari tepat 16 digit angka.');
            } else {
                if (isset($seenNikFirstRow[$rawNik])) {
                    $addError($rowNumber, 'NIK ganda di dalam file (sama dengan baris '.$seenNikFirstRow[$rawNik].').');
                } else {
                    $seenNikFirstRow[$rawNik] = $rowNumber;
                }

                $nikBidx = $this->blindIndex->compute($rawNik);
                $nikBidxToRows[$nikBidx][] = $rowNumber;
            }

            if ($fullName === '') {
                $addError($rowNumber, 'Nama lengkap wajib diisi.');
            } elseif (mb_strlen($fullName) > 150) {
                $addError($rowNumber, 'Nama lengkap maksimal 150 karakter.');
            }

            $relationshipRaw = Str::lower($get('hubungan_keluarga'));
            $relationship = FamilyRelationship::tryFrom($relationshipRaw);

            if ($relationship === null) {
                $addError($rowNumber, 'Hubungan keluarga tidak valid (pilih: '.implode(', ', FamilyRelationship::values()).').');
            }

            $birthPlace = $get('tempat_lahir');

            if ($birthPlace === '') {
                $addError($rowNumber, 'Tempat lahir wajib diisi.');
            } elseif (mb_strlen($birthPlace) > 100) {
                $addError($rowNumber, 'Tempat lahir maksimal 100 karakter.');
            }

            $birthDateRaw = $get('tanggal_lahir');
            $birthDate = $this->parseDate($birthDateRaw);

            if ($birthDate === null) {
                $addError($rowNumber, 'Tanggal lahir harus berformat YYYY-MM-DD yang valid.');
            } elseif ($birthDate->greaterThan($today)) {
                $addError($rowNumber, 'Tanggal lahir tidak boleh di masa depan.');
            }

            $gender = Gender::tryFrom(Str::upper($get('jenis_kelamin')));

            if ($gender === null) {
                $addError($rowNumber, 'Jenis kelamin tidak valid (gunakan L atau P).');
            }

            $religion = Religion::tryFrom(Str::lower($get('agama')));

            if ($religion === null) {
                $addError($rowNumber, 'Agama tidak valid (pilih: '.implode(', ', Religion::values()).').');
            }

            $maritalStatus = MaritalStatus::tryFrom(Str::lower($get('status_perkawinan')));

            if ($maritalStatus === null) {
                $addError($rowNumber, 'Status perkawinan tidak valid (pilih: '.implode(', ', MaritalStatus::values()).').');
            }

            $education = $get('pendidikan');

            if ($education === '') {
                $addError($rowNumber, 'Pendidikan wajib diisi.');
            } elseif (mb_strlen($education) > 50) {
                $addError($rowNumber, 'Pendidikan maksimal 50 karakter.');
            }

            $occupation = $get('pekerjaan');

            if ($occupation === '') {
                $addError($rowNumber, 'Pekerjaan wajib diisi.');
            } elseif (mb_strlen($occupation) > 100) {
                $addError($rowNumber, 'Pekerjaan maksimal 100 karakter.');
            }

            $citizenship = Citizenship::tryFrom(Str::upper($get('kewarganegaraan')));

            if ($citizenship === null) {
                $addError($rowNumber, 'Kewarganegaraan tidak valid (gunakan WNI atau WNA).');
            }

            $bloodTypeRaw = $get('golongan_darah');
            $bloodType = BloodType::tryFrom($bloodTypeRaw === '' ? '-' : Str::upper($bloodTypeRaw));

            if ($bloodType === null) {
                $addError($rowNumber, 'Golongan darah tidak valid (gunakan A, B, AB, O, atau -).');
            }

            $fatherName = $get('nama_ayah');

            if ($fatherName === '') {
                $addError($rowNumber, 'Nama ayah wajib diisi.');
            } elseif (mb_strlen($fatherName) > 150) {
                $addError($rowNumber, 'Nama ayah maksimal 150 karakter.');
            }

            $motherName = $get('nama_ibu');

            if ($motherName === '') {
                $addError($rowNumber, 'Nama ibu wajib diisi.');
            } elseif (mb_strlen($motherName) > 150) {
                $addError($rowNumber, 'Nama ibu maksimal 150 karakter.');
            }

            $address = $get('alamat');

            if ($address !== '' && mb_strlen($address) > 500) {
                $addError($rowNumber, 'Alamat maksimal 500 karakter.');
            }

            $residencyRaw = Str::lower($get('status_domisili'));
            $residencyStatus = null;

            if ($residencyRaw !== '') {
                $residencyStatus = ResidencyStatus::tryFrom($residencyRaw);

                if ($residencyStatus === null) {
                    $addError($rowNumber, 'Status domisili tidak valid (gunakan tetap atau pendatang).');
                }
            }

            $whatsappRaw = $get('nomor_wa');
            $whatsappNormalized = null;

            if ($whatsappRaw !== '') {
                $whatsappNormalized = WhatsAppNumberNormalizer::normalize($whatsappRaw);

                if (! WhatsAppNumberNormalizer::isValidNormalized($whatsappNormalized)) {
                    $addError($rowNumber, 'Nomor WhatsApp tidak valid (10–15 digit, diawali 08 atau 62).');
                }
            }

            $usernameRaw = Str::lower($get('username'));

            if ($usernameRaw !== '' && preg_match(UsernameFormat::PATTERN, $usernameRaw) !== 1) {
                $addError($rowNumber, 'Username harus terdiri dari 3–30 karakter huruf kecil, angka, titik, atau garis bawah.');
            }

            if ($kkValid) {
                $rowsByKk[$rawKk][] = [
                    'row_number' => $rowNumber,
                    'nik' => $rawNik,
                    'full_name' => $fullName,
                    'birth_place' => $birthPlace,
                    'birth_date' => $birthDate,
                    'gender' => $gender,
                    'religion' => $religion,
                    'marital_status' => $maritalStatus,
                    'education' => $education,
                    'occupation' => $occupation,
                    'citizenship' => $citizenship,
                    'blood_type' => $bloodType,
                    'family_relationship' => $relationship,
                    'father_name' => $fatherName,
                    'mother_name' => $motherName,
                    'address' => $address,
                    'residency_status' => $residencyStatus,
                    'whatsapp_number' => $whatsappNormalized,
                    'username' => $usernameRaw,
                ];
            }
        }

        // Cek duplikat NIK terhadap database lewat blind index (per chunk)
        foreach (array_chunk(array_keys($nikBidxToRows), 500) as $chunk) {
            $existingNikBidx = Resident::query()
                ->whereIn('nik_bidx', $chunk)
                ->pluck('nik_bidx')
                ->all();

            foreach ($existingNikBidx as $bidx) {
                foreach ($nikBidxToRows[(string) $bidx] ?? [] as $rowNumber) {
                    $addError($rowNumber, 'NIK sudah terdaftar di basis data.');
                }
            }
        }

        // Cek duplikat No. KK terhadap database lewat blind index (per chunk)
        foreach (array_chunk(array_keys($kkBidxToRows), 500) as $chunk) {
            $existingKkBidx = Household::query()
                ->whereIn('kk_number_bidx', $chunk)
                ->pluck('kk_number_bidx')
                ->all();

            foreach ($existingKkBidx as $bidx) {
                foreach ($kkBidxToRows[(string) $bidx] ?? [] as $rowNumber) {
                    $addError($rowNumber, 'No. KK sudah terdaftar di basis data.');
                }
            }
        }

        // Validasi level KK (kepala keluarga, konsistensi alamat/domisili/WA/username)
        /** @var array<string, int> $seenExplicitUsernameFirstRow */
        $seenExplicitUsernameFirstRow = [];
        /** @var array<string, list<int>> $explicitUsernameRows */
        $explicitUsernameRows = [];
        /** @var array<string, array{address: string, residency_status: ResidencyStatus|null, whatsapp_number: string|null, username: string, head_name: string, first_row: int}> $resolvedKkData */
        $resolvedKkData = [];

        foreach ($rowsByKk as $kkNumber => $kkRows) {
            $firstRow = (int) $kkRows[0]['row_number'];
            $headRows = [];
            $resolvedAddress = '';
            $resolvedResidency = null;
            $resolvedWhatsapp = null;
            $resolvedUsername = '';

            foreach ($kkRows as $item) {
                $rn = (int) $item['row_number'];

                if ($item['family_relationship'] === FamilyRelationship::KepalaKeluarga) {
                    $headRows[] = $item;
                }

                $addr = (string) $item['address'];
                if ($addr !== '') {
                    if ($resolvedAddress === '') {
                        $resolvedAddress = $addr;
                    } elseif (Str::lower($resolvedAddress) !== Str::lower($addr)) {
                        $addError($rn, 'Alamat berbeda dengan baris lain pada No. KK yang sama.');
                    }
                }

                $res = $item['residency_status'];
                if ($res instanceof ResidencyStatus) {
                    if ($resolvedResidency === null) {
                        $resolvedResidency = $res;
                    } elseif ($resolvedResidency !== $res) {
                        $addError($rn, 'Status domisili berbeda dengan baris lain pada No. KK yang sama.');
                    }
                }

                $wa = $item['whatsapp_number'];
                if (is_string($wa) && $wa !== '') {
                    if ($resolvedWhatsapp === null) {
                        $resolvedWhatsapp = $wa;
                    } elseif ($resolvedWhatsapp !== $wa) {
                        $addError($rn, 'Nomor WhatsApp berbeda dengan baris lain pada No. KK yang sama.');
                    }
                }

                $uname = (string) $item['username'];
                if ($uname !== '') {
                    if ($resolvedUsername === '') {
                        $resolvedUsername = $uname;
                    } elseif ($resolvedUsername !== $uname) {
                        $addError($rn, 'Username berbeda dengan baris lain pada No. KK yang sama.');
                    }
                }
            }

            if ($headRows === []) {
                $addError($firstRow, 'Setiap KK wajib memiliki tepat satu kepala keluarga.');
            } elseif (count($headRows) > 1) {
                foreach (array_slice($headRows, 1) as $extraHead) {
                    $addError((int) $extraHead['row_number'], 'KK memiliki lebih dari satu kepala keluarga.');
                }
            }

            if ($resolvedAddress === '') {
                $addError($firstRow, 'Alamat wajib diisi minimal pada baris kepala keluarga.');
            }

            if ($resolvedResidency === null) {
                $addError($firstRow, 'Status domisili wajib diisi minimal pada baris kepala keluarga.');
            }

            if ($resolvedUsername !== '' && preg_match(UsernameFormat::PATTERN, $resolvedUsername) === 1) {
                if (isset($seenExplicitUsernameFirstRow[$resolvedUsername])) {
                    $addError($firstRow, 'Username ganda antar KK di dalam file (sama dengan baris '.$seenExplicitUsernameFirstRow[$resolvedUsername].').');
                } else {
                    $seenExplicitUsernameFirstRow[$resolvedUsername] = $firstRow;
                }

                $explicitUsernameRows[$resolvedUsername][] = $firstRow;
            }

            $headName = $headRows !== [] ? (string) $headRows[0]['full_name'] : (string) $kkRows[0]['full_name'];

            $resolvedKkData[$kkNumber] = [
                'address' => $resolvedAddress,
                'residency_status' => $resolvedResidency,
                'whatsapp_number' => $resolvedWhatsapp,
                'username' => $resolvedUsername,
                'head_name' => $headName,
                'first_row' => $firstRow,
            ];
        }

        // Cek username eksplisit terhadap database
        foreach (array_chunk(array_keys($explicitUsernameRows), 500) as $chunk) {
            $existingUsernames = User::query()
                ->whereIn('username', $chunk)
                ->pluck('username')
                ->all();

            foreach ($existingUsernames as $existingUsername) {
                $lower = Str::lower((string) $existingUsername);

                foreach ($explicitUsernameRows[$lower] ?? [] as $rowNumber) {
                    $addError($rowNumber, 'Username sudah digunakan oleh akun lain di basis data.');
                }
            }
        }

        ksort($errorsByRow);

        $rowErrors = [];
        foreach ($errorsByRow as $rowNumber => $messages) {
            $meta = $rowMeta[$rowNumber] ?? ['kk_masked' => null, 'nik_masked' => null, 'full_name' => null];
            $rowErrors[] = [
                'row_number' => $rowNumber,
                'kk_masked' => $meta['kk_masked'],
                'nik_masked' => $meta['nik_masked'],
                'full_name' => $meta['full_name'],
                'messages' => array_values(array_unique($messages)),
            ];
        }

        $totalRows = count($rows);
        $errorRowsCount = count($rowErrors);
        $validRowsCount = max(0, $totalRows - $errorRowsCount);
        $isValid = $fileErrors === [] && $rowErrors === [];

        $validatedHouseholds = [];

        if ($isValid) {
            $reservedUsernames = array_fill_keys(array_keys($seenExplicitUsernameFirstRow), true);

            // Muat semua username yang sudah ada di DB agar auto-generate tidak pernah bentrok
            foreach (User::query()->pluck('username') as $dbUsername) {
                $reservedUsernames[Str::lower((string) $dbUsername)] = true;
            }

            foreach ($rowsByKk as $kkNumber => $kkRows) {
                $kkInfo = $resolvedKkData[$kkNumber];
                $username = $kkInfo['username'];

                if ($username === '') {
                    $username = $this->generateUniqueUsername($kkInfo['head_name'], $reservedUsernames);
                }

                $reservedUsernames[$username] = true;

                $members = [];
                foreach ($kkRows as $item) {
                    /** @var CarbonImmutable $birthDate */
                    $birthDate = $item['birth_date'];
                    /** @var Gender $gender */
                    $gender = $item['gender'];
                    /** @var Religion $religion */
                    $religion = $item['religion'];
                    /** @var MaritalStatus $maritalStatus */
                    $maritalStatus = $item['marital_status'];
                    /** @var Citizenship $citizenship */
                    $citizenship = $item['citizenship'];
                    /** @var BloodType $bloodType */
                    $bloodType = $item['blood_type'];
                    /** @var FamilyRelationship $familyRelationship */
                    $familyRelationship = $item['family_relationship'];

                    $members[] = new ValidatedImportMember(
                        rowNumber: (int) $item['row_number'],
                        nik: (string) $item['nik'],
                        fullName: (string) $item['full_name'],
                        birthPlace: (string) $item['birth_place'],
                        birthDate: $birthDate,
                        gender: $gender,
                        religion: $religion,
                        maritalStatus: $maritalStatus,
                        education: (string) $item['education'],
                        occupation: (string) $item['occupation'],
                        citizenship: $citizenship,
                        bloodType: $bloodType,
                        familyRelationship: $familyRelationship,
                        fatherName: (string) $item['father_name'],
                        motherName: (string) $item['mother_name'],
                    );
                }

                /** @var ResidencyStatus $residencyStatus */
                $residencyStatus = $kkInfo['residency_status'];

                $validatedHouseholds[] = new ValidatedImportHousehold(
                    kkNumber: $kkNumber,
                    address: $kkInfo['address'],
                    residencyStatus: $residencyStatus,
                    whatsappNumber: $kkInfo['whatsapp_number'],
                    username: $username,
                    headFullName: $kkInfo['head_name'],
                    members: $members,
                );
            }
        }

        return new ResidentImportValidationResult(
            valid: $isValid,
            totalRows: $totalRows,
            validRows: $validRowsCount,
            errorRows: $errorRowsCount,
            householdsCount: $isValid ? count($validatedHouseholds) : count($rowsByKk),
            residentsCount: $totalRows,
            fileErrors: $fileErrors,
            rowErrors: $rowErrors,
            households: $validatedHouseholds,
        );
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int>
     */
    private function mapHeaders(array $headers): array
    {
        $aliases = ResidentImportSchema::headerAliases();
        $mapped = [];

        foreach ($headers as $index => $header) {
            $normalized = ResidentImportSchema::normalizeHeader($header);

            if (isset($aliases[$normalized])) {
                $canonical = $aliases[$normalized];

                if (! isset($mapped[$canonical])) {
                    $mapped[$canonical] = $index;
                }
            }
        }

        return $mapped;
    }

    private function stripIdentifierSeparators(string $value): string
    {
        return (string) preg_replace('/[\s\-]+/', '', trim($value));
    }

    private function maskIdentifier(string $value): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        if (strlen($digits) < 4) {
            return null;
        }

        return IdentifierMasker::fromLast4(substr($digits, -4))['masked'];
    }

    private function parseDate(string $raw): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $raw, 'Asia/Makassar');

        if ($parsed === null || $parsed->format('Y-m-d') !== $raw) {
            return null;
        }

        return $parsed;
    }

    /**
     * @param  array<string, bool>  $reservedUsernames
     */
    private function generateUniqueUsername(string $headName, array $reservedUsernames): string
    {
        $ascii = Str::lower(Str::ascii($headName));
        $base = (string) preg_replace('/[^a-z0-9]+/', '.', $ascii);
        $base = trim($base, '.');
        $base = (string) preg_replace('/\.{2,}/', '.', $base);

        if (strlen($base) < 3) {
            $base = 'warga'.($base !== '' ? '.'.$base : '');
        }

        $base = substr($base, 0, 24);
        $base = rtrim($base, '.');

        if (strlen($base) < 3) {
            $base = 'warga';
        }

        $candidate = $base;
        $counter = 2;

        while (isset($reservedUsernames[$candidate])) {
            $suffix = '.'.$counter;
            $candidate = substr($base, 0, 30 - strlen($suffix)).$suffix;
            $counter++;
        }

        return $candidate;
    }
}
