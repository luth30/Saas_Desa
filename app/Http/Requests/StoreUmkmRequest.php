<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUmkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Phone is the WhatsApp contact number; required because WhatsApp link
     * generation is the only checkout path for UMKM. Format is permissive
     * (digits, spaces, +, -) and length-checked downstream during normalization.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]+$/', 'max:50'],
            'category' => ['required', 'string', 'in:makanan,kerajinan,jasa,pertanian,lainnya'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'logo' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama UMKM wajib diisi.',
            'owner_name.required' => 'Nama pemilik wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka, +, -, dan spasi.',
            'category.required' => 'Kategori UMKM wajib dipilih.',
            'category.in' => 'Kategori harus salah satu dari: makanan, kerajinan, jasa, pertanian, lainnya.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
        ];
    }
}
