<?php

namespace App\Http\Requests\Pengurus;

use App\Domain\Pengaduan\Enums\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(ComplaintStatus::values())],
            'response' => ['required', 'string', 'min:3', 'max:5000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tujuan wajib dipilih.',
            'status.in' => 'Status tujuan tidak valid.',
            'response.required' => 'Tanggapan wajib diisi saat mengubah status pengaduan.',
            'response.min' => 'Tanggapan minimal 3 karakter.',
            'response.max' => 'Tanggapan maksimal 5000 karakter.',
            'photo.file' => 'Foto penyelesaian harus berupa file yang valid.',
            'photo.mimes' => 'Foto penyelesaian harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto penyelesaian maksimal 5 MB.',
        ];
    }
}
