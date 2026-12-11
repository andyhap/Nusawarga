<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Informasi\Actions\UpsertEventRsvp;
use App\Domain\Informasi\Models\Event;
use App\Http\Controllers\Controller;
use App\Http\Requests\Informasi\UpsertEventRsvpRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class EventRsvpController extends Controller
{
    public function upsert(UpsertEventRsvpRequest $request, Event $event, UpsertEventRsvp $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute($event, [
            'attending' => $request->boolean('attending'),
            'headcount' => $request->filled('headcount') ? $request->integer('headcount') : null,
        ], $actor);

        return to_route('kegiatan.show', $event)
            ->with('success', 'Konfirmasi kehadiran berhasil disimpan.');
    }
}
