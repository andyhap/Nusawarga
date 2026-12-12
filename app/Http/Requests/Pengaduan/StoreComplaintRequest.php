<?php

namespace App\Http\Requests\Pengaduan;

use App\Domain\Pengaduan\Actions\CreateComplaint;
use App\Domain\Pengaduan\Enums\ComplaintCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(ComplaintCategory::values())],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'location' => ['required', 'string', 'min:3', 'max:255'],
            'photos' => ['nullable', 'array', 'max:'.CreateComplaint::MAX_REPORT_PHOTOS],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Kategori pengaduan wajib dipilih.',
            'category.in' => 'Kategori pengaduan tidak valid.',
            'title.required' => 'Judul pengaduan wajib diisi.',
            'title.min' => 'Judul pengaduan minimal 3 karakter.',
            'title.max' => 'Judul pengaduan maksimal 150 karakter.',
            'description.required' => 'Deskripsi pengaduan wajib diisi.',
            'description.min' => 'Deskripsi pengaduan minimal 10 karakter.',
            'description.max' => 'Deskripsi pengaduan maksimal 5000 karakter.',
            'location.required' => 'Lokasi kejadian wajib diisi.',
            'location.min' => 'Lokasi kejadian minimal 3 karakter.',
            'location.max' => 'Lokasi kejadian maksimal 255 karakter.',
            'photos.array' => 'Format unggahan foto tidak valid.',
            'photos.max' => 'Maksimal 3 foto yang dapat diunggah.',
            'photos.*.file' => 'Setiap foto harus berupa file yang valid.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}
