<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Informasi\Actions\UpsertEventDocumentation;
use App\Domain\Informasi\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class UpsertEventDocumentationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('manageDocumentation', $event) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:5000'],
            'photos' => ['sometimes', 'array', 'max:'.UpsertEventDocumentation::MAX_PHOTOS],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_photo_ids' => ['sometimes', 'array', 'max:'.UpsertEventDocumentation::MAX_PHOTOS],
            'remove_photo_ids.*' => ['required', 'string', 'size:26'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notes.max' => 'Catatan dokumentasi maksimal 5.000 karakter.',
            'photos.array' => 'Daftar foto dokumentasi tidak valid.',
            'photos.max' => 'Maksimal '.UpsertEventDocumentation::MAX_PHOTOS.' foto dokumentasi per kegiatan.',
            'photos.*.file' => 'Foto dokumentasi tidak valid.',
            'photos.*.mimes' => 'Foto dokumentasi harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto dokumentasi maksimal 5 MB.',
            'remove_photo_ids.array' => 'Daftar foto yang dihapus tidak valid.',
            'remove_photo_ids.*.size' => 'Identitas foto yang dihapus tidak valid.',
        ];
    }
}
