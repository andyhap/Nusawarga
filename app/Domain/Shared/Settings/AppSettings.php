<?php

namespace App\Domain\Shared\Settings;

use App\Domain\Shared\Models\AppSetting;
use App\Models\User;

final class AppSettings
{
    public const KEY_LETTER_NUMBER_FORMAT = 'letter_number_format';

    public const KEY_RT_NAME = 'rt_name';

    public const KEY_RW_NAME = 'rw_name';

    public const KEY_KELURAHAN_NAME = 'kelurahan_name';

    public const KEY_KECAMATAN_NAME = 'kecamatan_name';

    public const KEY_KABUPATEN_NAME = 'kabupaten_name';

    public const KEY_LETTERHEAD_ADDRESS = 'letterhead_address';

    public const KEY_PICKUP_INSTRUCTIONS = 'pickup_instructions';

    /**
     * @var array<string, string>
     */
    public const DOCUMENT_DEFAULTS = [
        self::KEY_LETTER_NUMBER_FORMAT => '{seq:3}/{kode}/RT66/{bulan_romawi}/{tahun}',
        self::KEY_RT_NAME => 'RT 66',
        self::KEY_RW_NAME => 'RW 01',
        self::KEY_KELURAHAN_NAME => 'Desa Sangatta Utara',
        self::KEY_KECAMATAN_NAME => 'Kecamatan Sangatta Utara',
        self::KEY_KABUPATEN_NAME => 'Kabupaten Kutai Timur',
        self::KEY_LETTERHEAD_ADDRESS => 'Sekretariat RT 66 Sangatta Utara, Kutai Timur',
        self::KEY_PICKUP_INSTRUCTIONS => 'Surat dapat diambil di Sekretariat RT 66 pada jam operasional yang ditentukan pengurus.',
    ];

    public function get(string $key, ?string $default = null): ?string
    {
        $setting = AppSetting::query()->find($key);

        if ($setting === null || $setting->value === null) {
            return $default;
        }

        return $setting->value;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string|null>
     */
    public function getMany(array $keys): array
    {
        /** @var array<string, string|null> $stored */
        $stored = AppSetting::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->all();

        $result = [];

        foreach ($keys as $key) {
            $result[$key] = $stored[$key] ?? null;
        }

        return $result;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function setMany(array $values, ?User $actor = null): void
    {
        foreach ($values as $key => $value) {
            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'updated_by' => $actor?->getKey(),
                ],
            );
        }
    }

    /**
     * @return array{
     *   letter_number_format: string,
     *   rt_name: string,
     *   rw_name: string,
     *   kelurahan_name: string,
     *   kecamatan_name: string,
     *   kabupaten_name: string,
     *   letterhead_address: string,
     *   pickup_instructions: string
     * }
     */
    public function documentSettings(): array
    {
        $stored = $this->getMany(array_keys(self::DOCUMENT_DEFAULTS));

        return [
            self::KEY_LETTER_NUMBER_FORMAT => $stored[self::KEY_LETTER_NUMBER_FORMAT] ?? self::DOCUMENT_DEFAULTS[self::KEY_LETTER_NUMBER_FORMAT],
            self::KEY_RT_NAME => $stored[self::KEY_RT_NAME] ?? self::DOCUMENT_DEFAULTS[self::KEY_RT_NAME],
            self::KEY_RW_NAME => $stored[self::KEY_RW_NAME] ?? self::DOCUMENT_DEFAULTS[self::KEY_RW_NAME],
            self::KEY_KELURAHAN_NAME => $stored[self::KEY_KELURAHAN_NAME] ?? self::DOCUMENT_DEFAULTS[self::KEY_KELURAHAN_NAME],
            self::KEY_KECAMATAN_NAME => $stored[self::KEY_KECAMATAN_NAME] ?? self::DOCUMENT_DEFAULTS[self::KEY_KECAMATAN_NAME],
            self::KEY_KABUPATEN_NAME => $stored[self::KEY_KABUPATEN_NAME] ?? self::DOCUMENT_DEFAULTS[self::KEY_KABUPATEN_NAME],
            self::KEY_LETTERHEAD_ADDRESS => $stored[self::KEY_LETTERHEAD_ADDRESS] ?? self::DOCUMENT_DEFAULTS[self::KEY_LETTERHEAD_ADDRESS],
            self::KEY_PICKUP_INSTRUCTIONS => $stored[self::KEY_PICKUP_INSTRUCTIONS] ?? self::DOCUMENT_DEFAULTS[self::KEY_PICKUP_INSTRUCTIONS],
        ];
    }

    /**
     * @return array{
     *   rt_name: string,
     *   rw_name: string,
     *   kelurahan_name: string,
     *   kecamatan_name: string,
     *   kabupaten_name: string,
     *   letterhead_address: string
     * }
     */
    public function letterhead(): array
    {
        $settings = $this->documentSettings();

        return [
            self::KEY_RT_NAME => $settings[self::KEY_RT_NAME],
            self::KEY_RW_NAME => $settings[self::KEY_RW_NAME],
            self::KEY_KELURAHAN_NAME => $settings[self::KEY_KELURAHAN_NAME],
            self::KEY_KECAMATAN_NAME => $settings[self::KEY_KECAMATAN_NAME],
            self::KEY_KABUPATEN_NAME => $settings[self::KEY_KABUPATEN_NAME],
            self::KEY_LETTERHEAD_ADDRESS => $settings[self::KEY_LETTERHEAD_ADDRESS],
        ];
    }

    public function letterNumberFormat(): string
    {
        return $this->get(
            self::KEY_LETTER_NUMBER_FORMAT,
            self::DOCUMENT_DEFAULTS[self::KEY_LETTER_NUMBER_FORMAT],
        ) ?? self::DOCUMENT_DEFAULTS[self::KEY_LETTER_NUMBER_FORMAT];
    }

    public function pickupInstructions(): string
    {
        return $this->get(
            self::KEY_PICKUP_INSTRUCTIONS,
            self::DOCUMENT_DEFAULTS[self::KEY_PICKUP_INSTRUCTIONS],
        ) ?? self::DOCUMENT_DEFAULTS[self::KEY_PICKUP_INSTRUCTIONS];
    }
}
