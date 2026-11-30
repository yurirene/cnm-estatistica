<?php

namespace App\Http\Requests\Congresso;

use Illuminate\Foundation\Http\FormRequest;

class StoreReuniaoCongressoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:255',
        ];
    }
}
