<?php

namespace App\Http\Requests\Congresso;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentoInstanciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campo' => 'required|string|in:diretoria,estatistico,planejamento,status',
            'valor' => 'required|boolean',
        ];
    }
}
