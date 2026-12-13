<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

class AmountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'O valor é obrigatório.',
            'amount.numeric' => 'O valor deve ser numérico.',
            'amount.min' => 'O valor mínimo para a operação é R$ 0,01.',
            'amount.max' => 'O valor excede o limite máximo permitido.',
            'amount.regex' => 'O valor deve ser positivo e ter no máximo 2 casas decimais.',
            'description.max' => 'A descrição deve ter no máximo 255 caracteres.',
        ];
    }
}
