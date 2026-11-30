<?php

namespace App\Http\Requests\Digestos;

class UpdateDigestoRequest extends StoreDigestoRequest
{
    protected function arquivoRules(): array
    {
        return ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'];
    }
}
