<?php

namespace App\Http\Requests\Congresso;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentoSinodalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => 'required|string|max:255',
            'arquivo' => 'required|file|mimes:pdf|max:1024',
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'O título do documento é obrigatório',
            'arquivo.required' => 'O arquivo é obrigatório',
            'arquivo.mimes' => 'O arquivo deve ser um PDF',
            'arquivo.max' => 'O arquivo deve ter no máximo 1MB',
        ];
    }
}
