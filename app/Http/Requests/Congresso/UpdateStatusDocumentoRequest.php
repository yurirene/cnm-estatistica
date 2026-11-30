<?php

namespace App\Http\Requests\Congresso;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|boolean',
        ];
    }
}
