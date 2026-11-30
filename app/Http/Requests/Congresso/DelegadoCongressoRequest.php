<?php

namespace App\Http\Requests\Congresso;

use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;

abstract class DelegadoCongressoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regra do arquivo de credencial (obrigatório no cadastro, opcional na edição).
     */
    abstract protected function credencialRules(): array;

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:255',
            'telefone' => 'required|string|max:15',
            'cpf' => ['required', 'string', new Cpf()],
            'oficial' => 'required|in:0,1,2',
            'credencial_file' => $this->credencialRules(),
            'comissoes' => 'nullable|array|max:2',
            'comissoes.*' => 'in:relatorios_gestao,planejamento_estrategico,gtsi,atas',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do delegado é obrigatório',
            'telefone.required' => 'O telefone é obrigatório',
            'cpf.required' => 'O CPF é obrigatório',
            'oficial.required' => 'O campo oficial é obrigatório',
            'credencial_file.required' => 'A credencial é obrigatória',
            'credencial_file.mimes' => 'A credencial deve ser um arquivo PDF ou imagem',
            'credencial_file.max' => 'A credencial deve ter no máximo 2MB',
            'comissoes.max' => 'Você pode selecionar no máximo 2 comissões',
            'comissoes.*.in' => 'Uma ou mais comissões selecionadas são inválidas',
        ];
    }
}
