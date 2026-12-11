<?php

namespace App\Domain\Warga\Actions;

use App\Domain\Akun\Enums\Role;
use App\Domain\Akun\Models\UserRole;
use App\Domain\Akun\Services\SessionRevoker;
use App\Domain\Akun\Services\TemporaryPasswordGenerator;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\HouseholdStatus;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Enums\ResidentStatus;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\PopulationEvent;
use App\Domain\Warga\Models\Resident;
use App\Domain\Warga\Services\WhatsAppNumberNormalizer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TransferHouseholdAccount
{
    public function __construct(
        private readonly TemporaryPasswordGenerator $passwordGenerator,
        private readonly SessionRevoker $sessionRevoker,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  'meninggal'|'pindah'  $oldHeadReason
     */
    public function handle(
        Household $household,
        Resident $newHead,
        string $oldHeadReason,
        CarbonImmutable $occurredOn,
        User $actor,
        ?string $whatsappNumber = null,
        ?string $newUsername = null,
        ?string $note = null,
    ): TransferredHouseholdAccount {
        $temporaryPassword = $this->passwordGenerator->generate();

        return DB::transaction(function () use (
            $household,
            $newHead,
            $oldHeadReason,
            $occurredOn,
            $actor,
            $whatsappNumber,
            $newUsername,
            $note,
            $temporaryPassword,
        ): TransferredHouseholdAccount {
            /** @var Household $lockedHousehold */
            $lockedHousehold = Household::query()
                ->whereKey($household->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedHousehold->status !== HouseholdStatus::Aktif) {
                throw ValidationException::withMessages([
                    'household' => 'Pengalihan akun hanya dapat dilakukan pada KK berstatus aktif.',
                ]);
            }

            /** @var User|null $account */
            $account = $lockedHousehold->account()->with('userRoles')->lockForUpdate()->first();

            if ($account === null) {
                throw ValidationException::withMessages([
                    'account' => 'KK ini belum memiliki akun yang terhubung.',
                ]);
            }

            if ($account->isKetua()) {
                throw ValidationException::withMessages([
                    'account' => 'Pengalihan akun KK diblokir karena akun ini masih memegang peran Ketua RT. Serahkan peran Ketua terlebih dahulu atau pulihkan melalui perintah artisan.',
                ]);
            }

            /** @var Resident|null $oldHead */
            $oldHead = Resident::query()
                ->where('household_id', $lockedHousehold->getKey())
                ->where('family_relationship', FamilyRelationship::KepalaKeluarga->value)
                ->where('status', ResidentStatus::Aktif->value)
                ->first();

            if ($oldHead === null) {
                throw ValidationException::withMessages([
                    'new_head_public_id' => 'KK ini tidak memiliki kepala keluarga aktif untuk dialihkan.',
                ]);
            }

            $newHead->refresh();

            if (
                $newHead->household_id !== $lockedHousehold->getKey()
                || $newHead->status !== ResidentStatus::Aktif
                || $newHead->getKey() === $oldHead->getKey()
            ) {
                throw ValidationException::withMessages([
                    'new_head_public_id' => 'Kepala keluarga baru harus anggota aktif lain dalam KK yang sama.',
                ]);
            }

            $beforeState = [
                'old_head_public_id' => $oldHead->public_id,
                'old_head_status' => $oldHead->status->value,
                'new_head_public_id' => $newHead->public_id,
                'new_head_relationship' => $newHead->family_relationship->value,
                'whatsapp_number' => $lockedHousehold->whatsapp_number,
                'username' => $account->username,
                'roles' => $account->roleValues(),
            ];

            // 1. Cabut peran pengurus (selain warga) bila kepala lama memegang peran pengurus
            /** @var list<string> $revokedRoles */
            $revokedRoles = [];
            foreach ($account->roles() as $role) {
                if ($role !== Role::Warga) {
                    $revokedRoles[] = $role->value;
                }
            }

            if ($revokedRoles !== []) {
                UserRole::query()
                    ->where('user_id', $account->getKey())
                    ->whereIn('role', $revokedRoles)
                    ->delete();
            }

            // 2. Tandai kepala lama meninggal/pindah dan catat mutasi
            $oldHeadNewStatus = $oldHeadReason === 'meninggal'
                ? ResidentStatus::Meninggal
                : ResidentStatus::Pindah;
            $oldHeadEventType = $oldHeadReason === 'meninggal'
                ? PopulationEventType::Meninggal
                : PopulationEventType::PindahKeluar;

            $oldHead->status = $oldHeadNewStatus;
            $oldHead->status_changed_on = $occurredOn;
            $oldHead->save();

            $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            PopulationEvent::query()->create([
                'resident_id' => $oldHead->getKey(),
                'household_id' => $lockedHousehold->getKey(),
                'type' => $oldHeadEventType,
                'occurred_on' => $occurredOn,
                'from_household_id' => null,
                'to_household_id' => null,
                'note' => $cleanNote,
                'recorded_by' => $actor->getKey(),
            ]);

            // 3. Tetapkan kepala keluarga baru dan catat mutasi ganti_kepala
            $newHead->family_relationship = FamilyRelationship::KepalaKeluarga;
            $newHead->save();

            PopulationEvent::query()->create([
                'resident_id' => $newHead->getKey(),
                'household_id' => $lockedHousehold->getKey(),
                'type' => PopulationEventType::GantiKepala,
                'occurred_on' => $occurredOn,
                'from_household_id' => null,
                'to_household_id' => null,
                'note' => $cleanNote,
                'recorded_by' => $actor->getKey(),
            ]);

            // 4. Perbarui nomor WA KK bila diberikan
            if ($whatsappNumber !== null) {
                $lockedHousehold->whatsapp_number = WhatsAppNumberNormalizer::normalize($whatsappNumber);
                $lockedHousehold->save();
            }

            // 5. Reset sandi ke sandi sementara, ganti username bila diberikan, dan cabut semua sesi
            if ($newUsername !== null && trim($newUsername) !== '') {
                $account->username = Str::lower(trim($newUsername));
            }

            $account->password = $temporaryPassword;
            $account->must_change_password = true;
            $account->password_changed_at = null;
            $account->save();

            $this->sessionRevoker->revokeAll($account);

            $account->load('userRoles');

            // 6. Catat audit account.transferred
            $this->auditLogger->log(
                action: 'account.transferred',
                subject: $account,
                before: $beforeState,
                after: [
                    'household_public_id' => $lockedHousehold->public_id,
                    'old_head_public_id' => $oldHead->public_id,
                    'old_head_status' => $oldHead->status->value,
                    'new_head_public_id' => $newHead->public_id,
                    'new_head_relationship' => $newHead->family_relationship->value,
                    'whatsapp_number' => $lockedHousehold->whatsapp_number,
                    'username' => $account->username,
                    'roles' => $account->roleValues(),
                    'revoked_roles' => $revokedRoles,
                    'must_change_password' => true,
                ],
                actor: $actor,
            );

            return new TransferredHouseholdAccount(
                household: $lockedHousehold,
                oldHead: $oldHead,
                newHead: $newHead,
                account: $account,
                temporaryPassword: $temporaryPassword,
                revokedRoles: $revokedRoles,
            );
        });
    }
}
