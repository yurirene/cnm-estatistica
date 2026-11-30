<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFederacaoRequest extends FormRequest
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
            'estado_id' => ['required'],
            'sinodal_id' => ['required'],
            'email_usuario' => ['nullable', 'email'],
            'nome_usuario' => ['nullable', 'string'],
            'resetar_senha' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O Nome da Federação é obrigatório',
            'sigla.required' => 'A Sigla da Federação é obrigatório',
            'status.required' => 'O Status é obrigatório',
            'estado_id.required' => 'O Estado da Federação é obrigatório',
            'sinodal_id.required' => 'A Sinodal da Federação é obrigatória',
        ];
    }
}
