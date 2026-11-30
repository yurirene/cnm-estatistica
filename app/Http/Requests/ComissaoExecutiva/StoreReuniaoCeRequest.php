<?php

namespace App\Http\Requests\ComissaoExecutiva;

use Illuminate\Foundation\Http\FormRequest;

class StoreReuniaoCeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ano' => ['required', 'integer', 'min:2000', 'max:2100'],
            'local' => ['required', 'string', 'max:255'],
            // Checkboxes: o service usa isset() para interpretar
            'aberto' => ['nullable'],
            'diretoria' => ['nullable'],
            'relatorio_estatistico' => ['nullable'],
        ];
    }
}
