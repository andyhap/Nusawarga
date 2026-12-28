<?php

namespace App\Console\Commands;

use App\Domain\Akun\Actions\CreateAccount;
use App\Domain\Akun\Actions\HandOverKetua;
use App\Domain\Akun\Rules\UsernameFormat;
use App\Domain\Shared\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssignKetuaCommand extends Command
{
    protected $signature = 'nusawarga:ketua:assign
        {username : Username akun Ketua}
        {--create : Buat akun Ketua bootstrap baru tanpa KK}
        {--link-household= : Hubungkan akun Ketua ke KK berdasarkan public_id}';

    protected $description = 'Bootstrap atau pulihkan peran Ketua RT secara interaktif dan tercatat di audit log.';

    public function handle(
        CreateAccount $createAccount,
        HandOverKetua $handOverKetua,
        AuditLogger $auditLogger,
    ): int {
        $username = Str::lower(trim((string) $this->argument('username')));

        if (preg_match(UsernameFormat::PATTERN, $username) !== 1) {
            $this->error('Format username tidak valid. Gunakan 3-30 karakter huruf kecil, angka, titik, atau garis bawah.');

            return self::FAILURE;
        }

        $create = (bool) $this->option('create');
        $linkHouseholdOption = $this->option('link-household');
        $householdPublicId = is_string($linkHouseholdOption) && trim($linkHouseholdOption) !== ''
            ? trim($linkHouseholdOption)
            : null;

        $householdId = null;

        if ($householdPublicId !== null) {
            if (! Schema::hasTable('households')) {
                $this->error('Tabel households belum tersedia. Jalankan migrasi terlebih dahulu sebelum memakai opsi --link-household.');

                return self::FAILURE;
            }

            $household = DB::table('households')
                ->where('public_id', $householdPublicId)
                ->first(['id']);

            if ($household === null) {
                $this->error("KK dengan public_id '{$householdPublicId}' tidak ditemukan.");

                return self::FAILURE;
            }

            $householdId = (int) $household->id;
        }

        if ($create) {
            if (User::query()->where('username', $username)->exists()) {
                $this->error("Akun dengan username '{$username}' sudah terdaftar.");

                return self::FAILURE;
            }

            if (! $this->confirm("Buat akun baru '{$username}' dan tetapkan sebagai Ketua RT? Peran Ketua lama (jika ada) akan dicabut.")) {
                $this->warn('Dibatalkan.');

                return self::FAILURE;
            }

            try {
                $temporaryPassword = DB::transaction(function () use ($username, $householdId, $createAccount, $handOverKetua): string {
                    $created = $createAccount->handle($username, $householdId, null, 'artisan');
                    $handOverKetua->handle($created->user, null, 'artisan');

                    return $created->temporaryPassword;
                });
            } catch (ValidationException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $this->info("Akun Ketua bootstrap '{$username}' berhasil dibuat.");
            $this->line("Kata sandi sementara (hanya tampil sekali): {$temporaryPassword}");

            return self::SUCCESS;
        }

        $user = User::query()
            ->with('userRoles')
            ->where('username', $username)
            ->first();

        if ($user === null) {
            $this->error("Akun dengan username '{$username}' tidak ditemukan. Gunakan --create untuk bootstrap akun baru.");

            return self::FAILURE;
        }

        if (! $user->is_active) {
            $this->error("Akun '{$username}' sedang nonaktif.");

            return self::FAILURE;
        }

        $onlyLinkingHousehold = $householdId !== null && $user->isKetua();
        $confirmMessage = $onlyLinkingHousehold
            ? "Hubungkan akun Ketua '{$username}' ke KK '{$householdPublicId}'?"
            : "Tetapkan '{$username}' sebagai Ketua RT? Peran Ketua lama akan dicabut dan sesi terdampak dihapus.";

        if (! $this->confirm($confirmMessage)) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($user, $householdId, $onlyLinkingHousehold, $handOverKetua, $auditLogger): void {
                if (! $onlyLinkingHousehold) {
                    $handOverKetua->handle($user, null, 'artisan');
                }

                if ($householdId !== null && $user->household_id !== $householdId) {
                    $beforeHouseholdId = $user->household_id;

                    $user->forceFill([
                        'household_id' => $householdId,
                    ])->save();

                    $auditLogger->log(
                        action: 'account.household_linked',
                        subject: $user,
                        before: ['household_id' => $beforeHouseholdId],
                        after: ['household_id' => $householdId],
                        actor: null,
                        actorLabel: 'artisan',
                    );
                }
            });
        } catch (ValidationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($onlyLinkingHousehold
            ? "Akun Ketua '{$username}' berhasil dihubungkan ke KK."
            : "Peran Ketua RT berhasil ditetapkan ke '{$username}'.");

        return self::SUCCESS;
    }
}
