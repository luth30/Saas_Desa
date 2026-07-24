<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    /**
     * Authorization is handled by route middleware/gates elsewhere.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for creating a tenant.
     *
     * - Domain: RFC 1123 hostname format with each label 1..63 chars and a TLD
     *   of at least two letters. Stored uniquely across tenants.
     * - Hex colors: `#` followed by exactly six hex digits.
     * - Coordinates constrained to legal lat/lng ranges.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:100', 'unique:tenants,slug'],
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^(?=.{1,253}$)([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/',
                'unique:tenants,domain',
            ],
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'string', 'max:255'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_video' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]+$/', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'navbar_config' => ['nullable', 'array', 'max:10'],
            'navbar_config.*.label' => ['required_with:navbar_config', 'string', 'max:50'],
            'navbar_config.*.url' => ['required_with:navbar_config', 'string', 'max:500'],
            'subscription_plan' => ['nullable', 'string', 'in:free,starter,enterprise'],
            'subscription_expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama desa wajib diisi.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ini sudah digunakan oleh desa lain.',
            'domain.required' => 'Domain wajib diisi.',
            'domain.regex' => 'Format domain tidak valid.',
            'domain.unique' => 'Domain ini sudah terdaftar.',
            'primary_color.regex' => 'Warna utama harus berupa kode hex valid (contoh #10b981).',
            'secondary_color.regex' => 'Warna sekunder harus berupa kode hex valid (contoh #059669).',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'subscription_plan.in' => 'Paket langganan harus salah satu dari: free, starter, enterprise.',
        ];
    }
}
