<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Federacao;
use App\Models\Local;
use App\Models\Sinodal;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

trait AssertsInstanciaOwnership
{
    protected function assertCanManageFederacao(Federacao $federacao): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin') || Gate::allows('presidente')) {
            return;
        }

        if (Gate::allows('diretoria') && $user->regiao_id && $federacao->regiao_id === $user->regiao_id) {
            return;
        }

        if (Gate::allows('sinodal') && $user->sinodal_id && $federacao->sinodal_id === $user->sinodal_id) {
            return;
        }

        if (Gate::allows('federacao') && $user->federacao_id && $federacao->id === $user->federacao_id) {
            return;
        }

        abort(403, 'Você não tem permissão para acessar esta federação.');
    }

    protected function assertCanManageLocal(Local $local): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin') || Gate::allows('presidente')) {
            return;
        }

        if (Gate::allows('diretoria') && $user->regiao_id && $local->regiao_id === $user->regiao_id) {
            return;
        }

        if (Gate::allows('sinodal') && $user->sinodal_id && $local->sinodal_id === $user->sinodal_id) {
            return;
        }

        if (Gate::allows('federacao') && $user->federacao_id && $local->federacao_id === $user->federacao_id) {
            return;
        }

        if (Gate::allows('local') && $user->local_id && $local->id === $user->local_id) {
            return;
        }

        abort(403, 'Você não tem permissão para acessar esta UMP.');
    }

    protected function assertCanManageSinodal(Sinodal $sinodal): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin') || Gate::allows('presidente')) {
            return;
        }

        if (Gate::allows('diretoria') && $user->regiao_id && $sinodal->regiao_id === $user->regiao_id) {
            return;
        }

        if (
            in_array($user->role->name, [User::ROLE_SINODAL, User::ROLE_FEDERACAO, User::ROLE_LOCAL], true)
            && $user->sinodal_id
            && $sinodal->id === $user->sinodal_id
        ) {
            return;
        }

        abort(403, 'Você não tem permissão para acessar esta sinodal.');
    }

    /**
     * Sinodal_id permitido no create/update de federação.
     */
    protected function resolveSinodalIdForFederacao(?string $requestedSinodalId): string
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin') || Gate::allows('presidente') || Gate::allows('diretoria')) {
            abort_unless(filled($requestedSinodalId), 422, 'Sinodal obrigatória.');
            $sinodal = Sinodal::query()->findOrFail($requestedSinodalId);
            if (Gate::allows('diretoria')) {
                abort_unless($sinodal->regiao_id === $user->regiao_id, 403);
            }

            return $sinodal->id;
        }

        abort_unless($user->sinodal_id, 403);

        return $user->sinodal_id;
    }

    /**
     * Federacao_id permitido no create/update de UMP.
     */
    protected function resolveFederacaoIdForLocal(?string $requestedFederacaoId): string
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin') || Gate::allows('presidente') || Gate::allows('diretoria') || Gate::allows('sinodal')) {
            abort_unless(filled($requestedFederacaoId), 422, 'Federação obrigatória.');
            $federacao = Federacao::query()->findOrFail($requestedFederacaoId);

            if (Gate::allows('diretoria')) {
                abort_unless($federacao->regiao_id === $user->regiao_id, 403);
            }

            if (Gate::allows('sinodal')) {
                abort_unless($federacao->sinodal_id === $user->sinodal_id, 403);
            }

            return $federacao->id;
        }

        abort_unless($user->federacao_id, 403);

        return $user->federacao_id;
    }
}
