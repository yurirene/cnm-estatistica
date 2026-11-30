<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSinodalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required'],
            'sinodo' => ['nullable', 'string'],
            'data_organizacao' => ['nullable', 'string'],
            'midias_sociais' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O Nome da Sinodal é obrigatório',
        ];
    }
}
