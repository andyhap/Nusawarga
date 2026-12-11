<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Warga\Actions\ChangeHeadOfFamily;
use App\Domain\Warga\Actions\RecordBirth;
use App\Domain\Warga\Actions\RecordHouseholdTransfer;
use App\Domain\Warga\Actions\RecordMoveIn;
use App\Domain\Warga\Actions\RecordMoveOut;
use App\Domain\Warga\Actions\RecordResidentDeath;
use App\Domain\Warga\Actions\TransferHouseholdAccount;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Enums\PopulationEventType;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreHouseholdMutationRequest;
use App\Http\Requests\Pengurus\StoreResidentMutationRequest;
use App\Http\Requests\Pengurus\TransferHouseholdAccountRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class PopulationEventController extends Controller
{
    public function storeForHousehold(
        StoreHouseholdMutationRequest $request,
        Household $household,
        RecordBirth $recordBirth,
        RecordMoveIn $recordMoveIn,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $type = PopulationEventType::from((string) $validated['type']);
        $occurredOn = CarbonImmutable::parse((string) $validated['occurred_on']);
        $note = isset($validated['note']) ? (string) $validated['note'] : null;

        if ($type === PopulationEventType::Lahir) {
            $recordBirth->handle($household, $validated, $occurredOn, $actor, $note);
            $message = 'Mutasi kelahiran berhasil dicatat.';
        } else {
            $recordMoveIn->handle($household, $validated, $occurredOn, $actor, $note);
            $message = 'Mutasi pindah masuk berhasil dicatat.';
        }

        return to_route('pengurus.kk.show', ['household' => $household])
            ->with('success', $message);
    }

    public function storeForResident(
        StoreResidentMutationRequest $request,
        Resident $resident,
        RecordResidentDeath $recordDeath,
        RecordMoveOut $recordMoveOut,
        RecordHouseholdTransfer $recordTransfer,
        ChangeHeadOfFamily $changeHead,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $type = PopulationEventType::from((string) $validated['type']);
        $occurredOn = CarbonImmutable::parse((string) $validated['occurred_on']);
        $note = isset($validated['note']) ? (string) $validated['note'] : null;

        $resident->loadMissing('household:id,public_id');
        $redirectHousehold = $resident->household;

        switch ($type) {
            case PopulationEventType::Meninggal:
                $recordDeath->handle($resident, $occurredOn, $actor, $note);
                $message = 'Mutasi kematian berhasil dicatat.';
                break;

            case PopulationEventType::PindahKeluar:
                $recordMoveOut->handle($resident, $occurredOn, $actor, $note);
                $message = 'Mutasi pindah keluar berhasil dicatat.';
                break;

            case PopulationEventType::PindahKk:
                $toHousehold = Household::query()
                    ->where('public_id', (string) $validated['to_household_public_id'])
                    ->firstOrFail();

                $newRel = isset($validated['new_family_relationship']) && $validated['new_family_relationship'] !== ''
                    ? FamilyRelationship::from((string) $validated['new_family_relationship'])
                    : null;

                $recordTransfer->handle($resident, $toHousehold, $occurredOn, $actor, $newRel, $note);
                $redirectHousehold = $toHousehold;
                $message = 'Mutasi pindah KK berhasil dicatat.';
                break;

            case PopulationEventType::GantiKepala:
                $prevRel = isset($validated['previous_head_relationship']) && $validated['previous_head_relationship'] !== ''
                    ? FamilyRelationship::from((string) $validated['previous_head_relationship'])
                    : FamilyRelationship::FamiliLain;

                $changeHead->handle($resident, $occurredOn, $actor, $prevRel, $note);
                $message = 'Pergantian kepala keluarga berhasil dicatat.';
                break;

            default:
                abort(422, 'Jenis mutasi tidak didukung.');
        }

        return to_route('pengurus.kk.show', ['household' => $redirectHousehold])
            ->with('success', $message);
    }

    public function transferAccount(
        TransferHouseholdAccountRequest $request,
        Household $household,
        TransferHouseholdAccount $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $newHead = Resident::query()
            ->where('public_id', (string) $validated['new_head_public_id'])
            ->firstOrFail();

        /** @var 'meninggal'|'pindah' $reason */
        $reason = (string) $validated['old_head_reason'];

        $result = $action->handle(
            household: $household,
            newHead: $newHead,
            oldHeadReason: $reason,
            occurredOn: CarbonImmutable::parse((string) $validated['occurred_on']),
            actor: $actor,
            whatsappNumber: array_key_exists('whatsapp_number', $validated)
                ? (is_string($validated['whatsapp_number']) ? $validated['whatsapp_number'] : null)
                : null,
            newUsername: isset($validated['username']) ? (string) $validated['username'] : null,
            note: isset($validated['note']) ? (string) $validated['note'] : null,
        );

        $revokedSuffix = $result->revokedRoles !== []
            ? ' Peran pengurus sebelumnya telah dicabut.'
            : '';

        return to_route('pengurus.kk.show', ['household' => $household])
            ->with('success', "Akun KK berhasil dialihkan ke {$result->newHead->full_name}.{$revokedSuffix} Simpan kata sandi sementara; sandi hanya tampil sekali.")
            ->with('secret', $result->temporaryPassword);
    }
}
