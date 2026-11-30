<?php

namespace App\Http\Requests\ComissaoExecutiva;

use App\Models\ComissaoExecutiva\DelegadoComissaoExecutiva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDelegadoExecutivaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'telefone' => ['required', 'string', 'max:15'],
            'oficial' => ['required', 'in:0,1,2'],
            'status' => ['required', Rule::in(array_keys(DelegadoComissaoExecutiva::STATUS_LIST))],
            'pago' => ['nullable', 'boolean'],
            // Checkbox "credencial" (credencial conferida), não é upload de arquivo
            'credencial' => ['nullable', 'boolean'],
        ];
    }
}
