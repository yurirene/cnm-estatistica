<?php

namespace App\Http\Requests\Apps;

use App\Helpers\FormularioEventoHelper;
use App\Services\Apps\EventoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Aborta com 403/404 caso o evento não pertença à sinodal do usuário
        EventoService::assertEventoOwnership((string) $this->route('evento_id'));

        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'data_inicio' => ['required', 'date_format:d/m/Y'],
            'data_fim' => ['nullable', 'date_format:d/m/Y'],
            'descricao' => ['nullable', 'string', 'max:65535'],
            'arte_evento_principal' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'form' => ['required', 'array'],
            'form.*.tipo' => ['required', Rule::in(array_keys(FormularioEventoHelper::OPCOES))],
            'form.*.campo' => ['required', 'string', 'max:100'],
            'form.*.option' => ['nullable', 'string', 'max:500'],
        ];
    }
}
