<?php

namespace App\Http\Requests\Transferencias;

use Illuminate\Foundation\Http\FormRequest;

class TransferirUmpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'instancia_id' => ['required', 'exists:locais,id'],
            'federacao_destino_id' => ['required', 'exists:federacoes,id'],
        ];
    }
}
