<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Update rules use `sometimes` so partial updates are allowed; uniqueness
     * checks ignore the current tenant record so a no-op save still validates.
     */
    public function rules(): array
    {
        $tenantId = $this->route('tenant')?->id ?? $this->route('tenant');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'alpha_dash',
                'max:100',
                Rule::unique('tenants', 'slug')->ignore($tenantId),
            ],
            'domain' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:/^(?=.{1,253}$)([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/',
                Rule::unique('tenants', 'domain')->ignore($tenantId),
            ],
            'primary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_video' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^[0-9+\-\s]+$/', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'kecamatan' => ['sometimes', 'nullable', 'string', 'max:255'],
            'kabupaten' => ['sometimes', 'nullable', 'string', 'max:255'],
            'provinsi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'navbar_config' => ['sometimes', 'nullable', 'array', 'max:10'],
            'navbar_config.*.label' => ['required_with:navbar_config', 'string', 'max:50'],
            'navbar_config.*.url' => ['required_with:navbar_config', 'string', 'max:500'],
            'subscription_plan' => ['sometimes', 'nullable', 'string', 'in:free,starter,enterprise'],
            'subscription_expires_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ini sudah digunakan oleh desa lain.',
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
