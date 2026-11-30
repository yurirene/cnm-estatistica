<?php

namespace App\Http\Requests\Apps;

class AtualizarFotoDiretoriaRequest extends SiteSinodalRequest
{
    public function rules(): array
    {
        return [
            'chave' => ['required', 'integer', 'min:0'],
            'cargo' => ['required'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
