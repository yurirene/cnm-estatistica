<?php

namespace App\Http\Requests\ComissaoExecutiva;

class UpdateDelegadoCeRequest extends StoreDelegadoCeRequest
{
    protected function credencialRules(): array
    {
        return ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
    }
}
