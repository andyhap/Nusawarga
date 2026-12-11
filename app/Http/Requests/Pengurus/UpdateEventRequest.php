<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Informasi\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && ($this->user()?->can('update', $event) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'title.max' => 'Judul kegiatan maksimal 200 karakter.',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'location.max' => 'Lokasi kegiatan maksimal 200 karakter.',
            'starts_at.required' => 'Waktu mulai kegiatan wajib diisi.',
            'starts_at.date' => 'Waktu mulai kegiatan tidak valid.',
            'ends_at.required' => 'Waktu selesai kegiatan wajib diisi.',
            'ends_at.date' => 'Waktu selesai kegiatan tidak valid.',
            'ends_at.after' => 'Waktu selesai kegiatan harus setelah waktu mulai.',
        ];
    }
}
