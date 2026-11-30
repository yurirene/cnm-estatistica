<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('isAdmin') || auth()->check();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'regiao_id' => ['nullable', 'string'],
            'campo' => ['nullable', Rule::in(['sinodal_id', 'federacao_id', 'local_id'])],
            'sinodal_id' => ['nullable', 'string'],
            'federacao_id' => ['nullable', 'string'],
            'local_id' => ['nullable', 'string'],
        ];
    }
}
