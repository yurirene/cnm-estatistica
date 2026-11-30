<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class TrocarSenhaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'antiga_senha' => ['required', 'string'],
            'nova_senha' => ['required', 'string', 'min:8'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (
                !$validator->errors()->has('antiga_senha')
                && !Hash::check((string) $this->input('antiga_senha'), (string) $this->user()->password)
            ) {
                $validator->errors()->add('antiga_senha', 'Senha Antiga Inválida!');
            }
        });
    }
}
