<?php

namespace App\Http\Requests\Apps;

class AdicionarGaleriaRequest extends SiteSinodalRequest
{
    public function rules(): array
    {
        return [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
