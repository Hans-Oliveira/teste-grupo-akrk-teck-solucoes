<?php

namespace App\Http\Requests\Wallet;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

class TransactionFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'in:' . Transaction::TYPE_CREDIT . ',' . Transaction::TYPE_DEBIT],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'O tipo deve ser crédito ou débito.',
            'start_date.date' => 'A data inicial deve ser uma data válida.',
            'end_date.date' => 'A data final deve ser uma data válida.',
            'end_date.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'per_page.integer' => 'O total por página deve ser um número inteiro.',
            'per_page.min' => 'O total por página deve ser de no mínimo 1.',
            'per_page.max' => 'O total por página deve ser de no máximo 100.',
        ];
    }
}
