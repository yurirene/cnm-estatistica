<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required'],
            'status' => ['required'],
            'federacao_id' => ['required'],
            'email_usuario' => ['nullable', 'email'],
            'nome_usuario' => ['nullable', 'string'],
            'resetar_senha' => ['nullable'],
            'outro_modelo' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O Nome da UMP Local é obrigatório',
            'status.required' => 'O Status é obrigatório',
            'federacao_id.required' => 'A Federação é obrigatório',
        ];
    }
}
