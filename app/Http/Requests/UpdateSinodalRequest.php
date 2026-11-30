<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSinodalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required'],
            'sigla' => ['required'],
            'status' => ['required'],
            'regiao_id' => ['nullable'],
            'email_usuario' => ['nullable', 'email'],
            'nome_usuario' => ['nullable', 'string'],
            'resetar_senha' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O Nome da Sinodal é obrigatório',
            'sigla.required' => 'A Sigla da Sinodal é obrigatório',
            'status.required' => 'O Status é obrigatório',
        ];
    }
}
