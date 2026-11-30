<?php

namespace App\Http\Requests\Apps;

use App\Helpers\FormularioEventoHelper;
use App\Models\Sinodal;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Inscrição pública: só aceita os campos configurados no formulário do evento
 * (nada de _token ou chaves arbitrárias em "informacoes").
 */
class InscricaoEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $sinodal = Sinodal::where('sigla', $this->route('sigla'))->first();
        $evento = $sinodal?->evento;

        if (!$evento) {
            abort(404);
        }

        $rules = [];
        foreach ($evento->form ?? [] as $campo) {
            $nome = FormularioEventoHelper::formatName((string) ($campo['campo'] ?? ''));
            if ($nome === '') {
                continue;
            }
            $rules[$nome] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }
}
