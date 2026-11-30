<?php

namespace App\Http\Requests\Apps;

class AtualizarSiteConfigRequest extends SiteSinodalRequest
{
    public function rules(): array
    {
        return [
            'chave' => ['required', 'integer', 'min:0'],
            'config' => ['required', 'string', 'max:100'],
            'cargo' => ['nullable'],
            'valor' => ['nullable', 'string', 'max:65535'],
        ];
    }
}
