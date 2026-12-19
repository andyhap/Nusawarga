<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Informasi\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement && ($this->user()?->can('update', $announcement) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body_html' => ['required', 'string', 'max:50000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'title.max' => 'Judul pengumuman maksimal 200 karakter.',
            'body_html.required' => 'Isi pengumuman wajib diisi.',
            'body_html.max' => 'Isi pengumuman maksimal 50.000 karakter.',
            'image.mimes' => 'Gambar pengumuman harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar pengumuman maksimal 2 MB.',
            'remove_image.boolean' => 'Pilihan hapus gambar tidak valid.',
            'is_pinned.boolean' => 'Status semat pengumuman tidak valid.',
            'published_at.date' => 'Tanggal terbit tidak valid.',
            'expires_at.date' => 'Tanggal kedaluwarsa tidak valid.',
        ];
    }
}
