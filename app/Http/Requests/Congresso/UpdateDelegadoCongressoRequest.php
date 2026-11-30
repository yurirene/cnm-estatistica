<?php

namespace App\Http\Requests\Congresso;

class UpdateDelegadoCongressoRequest extends DelegadoCongressoRequest
{
    protected function credencialRules(): array
    {
        return ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
    }
}
