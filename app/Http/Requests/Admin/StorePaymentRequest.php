<?php

namespace App\Http\Requests\Admin;

use App\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    /**
     * Admins only; the route's can:admin middleware already checks it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'months' => ['required', 'integer', 'between:1,12'],
            'amount' => ['required', 'numeric', 'between:0,10000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'months.between' => 'Se pueden pagar de 1 a 12 meses.',
            'amount.between' => 'El monto debe estar entre S/ 0 y S/ 10 000.',
            'method.enum' => 'Elige efectivo, Yape, Plin o transferencia.',
            'reference.max' => 'La referencia no debe pasar de 100 caracteres.',
        ];
    }

    /**
     * The amount arrives in soles and is stored in céntimos.
     */
    public function amountCents(): int
    {
        return (int) round($this->float('amount') * 100);
    }
}
