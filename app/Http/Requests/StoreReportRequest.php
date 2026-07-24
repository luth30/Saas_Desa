<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Photo uploads are optional but capped at 5 files of 5MB each. MIME types
     * are validated server-side so disguised extensions still get rejected.
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'in:infrastruktur,kebersihan,keamanan,lainnya'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul laporan wajib diisi.',
            'description.required' => 'Deskripsi laporan wajib diisi.',
            'description.max' => 'Deskripsi laporan maksimal 5000 karakter.',
            'category.required' => 'Kategori laporan wajib dipilih.',
            'category.in' => 'Kategori harus salah satu dari: infrastruktur, kebersihan, keamanan, lainnya.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'photos.max' => 'Maksimal 5 foto per laporan.',
            'photos.*.mimes' => 'Foto harus berformat jpg, jpeg, png, atau webp.',
            'photos.*.max' => 'Ukuran foto maksimal 5MB.',
        ];
    }
}
