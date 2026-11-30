<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required'],
            'data_organizacao' => ['nullable', 'string'],
            'midias_sociais' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O Nome da UMP Local é obrigatório',
        ];
    }
}
