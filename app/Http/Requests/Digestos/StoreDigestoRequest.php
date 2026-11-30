<?php

namespace App\Http\Requests\Digestos;

use App\Services\DigestoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDigestoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'tipo_reuniao_id' => ['required', 'exists:tipo_reunioes,id'],
            'ano' => ['required', 'digits:4'],
            'texto' => ['required', 'string'],
            'tipo_documento' => ['nullable', Rule::in(array_keys(DigestoService::getTiposDocumento()))],
            'numero_documento' => ['nullable', 'string', 'max:50'],
            'comissao' => ['nullable', 'string', 'max:255'],
            'arquivo' => $this->arquivoRules(),
        ];
    }

    protected function arquivoRules(): array
    {
        return ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'];
    }
}
