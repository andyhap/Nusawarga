<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Informasi\Actions\UpsertEventDocumentation;
use App\Domain\Informasi\Models\Event;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\UpsertEventDocumentationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class EventDocumentationController extends Controller
{
    public function store(
        UpsertEventDocumentationRequest $request,
        Event $event,
        UpsertEventDocumentation $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $rawPhotos = $request->file('photos', []);
        /** @var list<UploadedFile> $photos */
        $photos = is_array($rawPhotos) ? array_values($rawPhotos) : [$rawPhotos];

        $rawRemoveIds = $request->input('remove_photo_ids', []);
        /** @var list<string> $removePhotoIds */
        $removePhotoIds = is_array($rawRemoveIds)
            ? array_values(array_filter($rawRemoveIds, static fn (mixed $id): bool => is_string($id)))
            : [];

        $notes = $request->has('notes') ? $request->string('notes')->toString() : null;

        $action->execute(
            event: $event,
            notes: $notes,
            photos: $photos,
            removePhotoIds: $removePhotoIds,
            actor: $actor,
        );

        return to_route('kegiatan.show', $event)
            ->with('success', 'Dokumentasi kegiatan berhasil disimpan.');
    }
}
