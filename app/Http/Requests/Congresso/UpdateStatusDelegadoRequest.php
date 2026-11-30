<?php

namespace App\Http\Requests\Congresso;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusDelegadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => 'required|in:pago,credencial',
            'valor' => 'required|boolean',
        ];
    }
}
