<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFormularioFederacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * "Apenas salvar" (rascunho) usa a mesma request com regras mais brandas.
     */
    public function isRascunho(): bool
    {
        return $this->routeIs('*apenas-salvar');
    }

    public function rules(): array
    {
        // Rascunho: blocos podem vir ausentes/vazios
        $bloco = $this->isRascunho() ? ['nullable', 'array'] : ['required', 'array'];

        return [
            // O formulário só pode ser enviado para a própria federação
            'federacao_id' => ['required', Rule::in([(string) $this->user()?->federacao_id])],
            'estrutura' => $bloco,
            'programacoes' => $bloco,
            'organizacao' => $bloco,
            'aci' => $bloco,
        ];
    }

    public function messages(): array
    {
        return [
            'federacao_id.in' => 'Federação inválida para este usuário',
            '*.required' => 'O campo :attribute é obrigatório',
        ];
    }
}
