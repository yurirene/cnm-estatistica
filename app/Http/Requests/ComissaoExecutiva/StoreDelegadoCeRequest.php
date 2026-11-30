<?php

namespace App\Http\Requests\ComissaoExecutiva;

use Illuminate\Foundation\Http\FormRequest;

class StoreDelegadoCeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'cpf' => ['required', 'string', 'max:14'],
            'credencial' => $this->credencialRules(),
            'telefone' => ['required', 'string', 'max:15'],
            'oficial' => ['nullable', 'in:0,1,2'],
            'suplente' => ['nullable', 'boolean'],
        ];
    }

    protected function credencialRules(): array
    {
        return ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do delegado é obrigatório',
            'cpf.required' => 'O CPF é obrigatório',
            'credencial.required' => 'A credencial é obrigatória',
            'credencial.mimes' => 'A credencial deve ser um arquivo PDF ou imagem',
            'credencial.max' => 'A credencial deve ter no máximo 2MB',
            'telefone.required' => 'O telefone é obrigatório',
            'telefone.max' => 'O telefone deve ter no máximo 15 caracteres',
        ];
    }
}
