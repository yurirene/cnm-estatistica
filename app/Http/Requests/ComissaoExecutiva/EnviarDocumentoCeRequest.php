<?php

namespace App\Http\Requests\ComissaoExecutiva;

use Illuminate\Foundation\Http\FormRequest;

class EnviarDocumentoCeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'arquivo' => ['required', 'file', 'mimes:pdf', 'max:1000'], // 1 Mb
        ];
    }

    public function messages(): array
    {
        return [
            '*.mimes' => 'O arquivo precisa ser um PDF',
            '*.max' => 'O arquivo precisa ter no máximo 1 Mb',
            'titulo.required' => 'O campo não pode estar vazio',
            'arquivo.required' => 'O arquivo é obrigatório',
        ];
    }
}
