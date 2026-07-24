<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for creating a user.
     *
     * - role must be one of the three supported roles.
     * - tenant_id is required for admin_desa and warga, prohibited for super_admin.
     * - NIK (when provided) is exactly 16 digits and unique within the tenant.
     */
    public function rules(): array
    {
        $tenantId = $this->input('tenant_id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', 'string', 'in:super_admin,admin_desa,warga'],
            'tenant_id' => [
                'nullable',
                'integer',
                'exists:tenants,id',
                Rule::requiredIf(fn () => in_array($this->input('role'), ['admin_desa', 'warga'], true)),
                Rule::prohibitedIf(fn () => $this->input('role') === 'super_admin'),
            ],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]+$/', 'max:50'],
            'avatar' => ['nullable', 'string', 'max:255'],
            'nik' => [
                'nullable',
                'digits:16',
                Rule::unique('users', 'nik')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role tidak dikenal. Pilih super_admin, admin_desa, atau warga.',
            'tenant_id.required' => 'Tenant wajib dipilih untuk role ini.',
            'tenant_id.prohibited' => 'Super admin tidak boleh memiliki tenant.',
            'tenant_id.exists' => 'Tenant yang dipilih tidak ditemukan.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada desa yang sama.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
        ];
    }
}
