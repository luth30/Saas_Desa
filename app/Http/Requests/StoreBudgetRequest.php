<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Year is restricted to a 4-digit value between 2000 and 2100 per
     * Requirement 8.8. Income/expense are stored as decimals so we accept
     * non-negative numerics.
     */
    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2000,2100'],
            'total_income' => ['nullable', 'numeric', 'min:0'],
            'total_expense' => ['nullable', 'numeric', 'min:0'],
            'income_breakdown' => ['nullable', 'array'],
            'expense_breakdown' => ['nullable', 'array'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'year.required' => 'Tahun anggaran wajib diisi.',
            'year.integer' => 'Tahun harus berupa angka 4 digit.',
            'year.between' => 'Tahun harus berada di antara 2000 dan 2100.',
            'total_income.min' => 'Total pendapatan tidak boleh negatif.',
            'total_expense.min' => 'Total pengeluaran tidak boleh negatif.',
        ];
    }
}
