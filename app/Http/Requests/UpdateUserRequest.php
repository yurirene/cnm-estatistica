<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('isAdmin') || auth()->check();
    }

    public function rules(): array
    {
        $userId = $this->route('usuario')?->id ?? $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'regiao_id' => ['nullable', 'string'],
            'campo' => ['nullable', Rule::in(['sinodal_id', 'federacao_id', 'local_id'])],
            'sinodal_id' => ['nullable', 'string'],
            'federacao_id' => ['nullable', 'string'],
            'local_id' => ['nullable', 'string'],
        ];
    }
}
