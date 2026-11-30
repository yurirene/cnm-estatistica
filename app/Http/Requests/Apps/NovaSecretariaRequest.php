<?php

namespace App\Http\Requests\Apps;

class NovaSecretariaRequest extends SiteSinodalRequest
{
    public function rules(): array
    {
        return [
            'chave' => ['required', 'integer', 'min:0'],
            'chave_secretaria' => ['nullable', 'integer', 'min:0'],
            'novo' => ['nullable'],
            'nome_secretaria' => ['required', 'string', 'max:255'],
            'nome_secretario' => ['required', 'string', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
