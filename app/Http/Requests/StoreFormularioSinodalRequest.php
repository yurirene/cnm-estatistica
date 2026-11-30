<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFormularioSinodalRequest extends FormRequest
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
            // O formulário só pode ser enviado para a própria sinodal
            'sinodal_id' => ['required', Rule::in([(string) $this->user()?->sinodal_id])],
            'estrutura' => $bloco,
            'programacoes' => $bloco,
            'organizacao' => $bloco,
            'aci' => $bloco,
        ];
    }

    public function messages(): array
    {
        return [
            'sinodal_id.in' => 'Sinodal inválida para este usuário',
            '*.required' => 'O campo :attribute é obrigatório',
        ];
    }
}
