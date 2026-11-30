<?php

namespace App\Http\Requests\Apps;

use App\Services\Apps\SiteService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base das requests do site da sinodal: garante que o usuário só altere a própria sinodal.
 */
abstract class SiteSinodalRequest extends FormRequest
{
    public function authorize(): bool
    {
        SiteService::assertSinodalOwnership((string) $this->route('sinodal_id'));

        return true;
    }
}
