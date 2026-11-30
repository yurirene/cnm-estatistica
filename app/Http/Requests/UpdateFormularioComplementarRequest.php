<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFormularioComplementarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // JSON do form builder (string)
            'formulario' => ['required', 'string'],
            // Checkbox: o service usa isset()
            'status' => ['nullable'],
        ];
    }
}
