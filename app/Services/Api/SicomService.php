<?php

namespace App\Services\Api;

use App\Models\ComissaoExecutiva\DelegadoComissaoExecutiva;
use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\Federacao;
use App\Models\Local;
use App\Models\Sinodal;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SicomService
{
    /**
     * Autentica usuário da plataforma para o SICOM (apenas sinodal/federação).
     * Em sucesso, devolve um JWT de handoff de curta duração (sem reenviar a senha).
     *
     * @return array{ok: bool, status: int, message?: string, data?: array{token: string}}
     */
    public static function autenticar(string $email, string $password): array
    {
        $user = User::query()
            ->where('email', $email)
            ->where('status', true)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return [
                'ok' => false,
                'status' => 401,
                'message' => 'Credenciais inválidas',
            ];
        }

        if ($user->must_change_password) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'É necessário trocar a senha na Plataforma UMP antes de acessar o SICOM',
            ];
        }

        $roleName = $user->role->name ?? null;
        $isSinodal = $roleName === User::ROLE_SINODAL;
        $isFederacao = $roleName === User::ROLE_FEDERACAO;

        if (!$isSinodal && !$isFederacao) {
            return [
                'ok' => false,
                'status' => 403,
                'message' => 'Perfil não autorizado para o SICOM',
            ];
        }

        $tenantId = $isSinodal ? $user->sinodal_id : $user->federacao_id;

        if (empty($tenantId)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Usuário sem instância vinculada',
            ];
        }

        $token = SicomJwtService::emitir([
            'sub' => (string) $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'tenant_id' => (string) $tenantId,
            'sinodal' => $isSinodal,
        ]);

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'token' => $token,
            ],
        ];
    }

    public static function getFederacoes($sinodalId)
    {
        $federacoes = Federacao::where('status', true)
            ->where('sinodal_id', $sinodalId)
            ->get()
            ->map(function($federacao) {
                return [
                    'id' => $federacao->id,
                    'nome' => $federacao->nome,
                    'sigla' => $federacao->sigla
                ];
            });

        return $federacoes;
    }

    public static function getUmpsLocais($federacaoId)
    {
        $umpsLocais = Local::where('status', true)
            ->where('federacao_id', $federacaoId)
            ->get()
            ->map(function($umpsLocal) {
                return [
                    'id' => $umpsLocal->id,
                    'nome' => $umpsLocal->nome,
                ];
            });

        return $umpsLocais;
    }

    public static function validarTokenSinodal($sinodalId)
    {
        $sinodal = Sinodal::find($sinodalId);

        if (!$sinodal) {
            return false;
        }

        return true;
    }

    public static function validarTokenFederacao($federacaoId)
    {
        $federacao = Federacao::find($federacaoId);

        if (!$federacao) {
            return false;
        }

        return true;
    }

    public static function validarToken($token)
    {
        $isTokenValid = false;

        if (self::validarTokenSinodal($token)) {
            $isTokenValid = true;
        }

        if (self::validarTokenFederacao($token)) {
            $isTokenValid = true;
        }

        return $isTokenValid;
    }

    public static function getSinodais()
    {
        $sinodais = Sinodal::where('status', true)
            ->get()
            ->map(function($sinodal) {
                return [
                    'id' => $sinodal->id,
                    'nome' => $sinodal->nome,
                    'sigla' => $sinodal->sigla,
                    'regiao' => $sinodal->regiao->nome,
                ];
            });
        return $sinodais;
    }

    public static function getUnidades()
    {
        $unidades = Sinodal::where('status', true)
            ->with('federacoes', function($query) {
                $query->where('status', true);
            })
            ->get()
            ->map(function($unidade) {
                return [
                    'id' => $unidade->id,
                    'nome' => $unidade->nome,
                    'sigla' => $unidade->sigla,
                    'regiao' => $unidade->regiao->nome,
                    'federacoes' => $unidade->federacoes->map(function($federacao) {
                        return [
                            'id' => $federacao->id,
                            'nome' => $federacao->nome,
                            'sigla' => $federacao->sigla,
                            'regiao' => $federacao->regiao->nome,
                        ];
                    })
                ];
            });

        return $unidades;
    }

    public static function getDelegadosExecutiva($reuniaoId)
    {
        $delegados = DelegadoComissaoExecutiva::where('status', 2)
            ->where('credencial', true)
            ->where('reuniao_id', $reuniaoId)
            ->get()
            ->map(function($delegado) {
                return [
                    'id' => $delegado->id,
                    'nome' => $delegado->nome,
                    'cpf' => $delegado->cpf,
                    'telefone' => $delegado->telefone,
                    'tipo' => $delegado->suplente ? 2 : 1,
                    'cargo' => empty($delegado->oficial) ? null : $delegado->oficial,
                    'credencial' => $delegado->path_credencial,
                    'unidade_id' => $delegado->sinodal_id,
                ];
            });
        return $delegados;
    }
    public static function getDelegadosCongressoNacional($reuniaoId)
    {
        return DelegadoCongressoNacional::where('credencial', true)
            ->where('pago', true)
            ->where('reuniao_id', $reuniaoId)
            ->get()
            ->map(function($delegado) {
                return [
                    'id' => $delegado->id,
                    'nome' => $delegado->nome,
                    'cpf' => $delegado->cpf,
                    'telefone' => $delegado->telefone,
                    'tipo' => 1,
                    'cargo' => empty($delegado->oficial) ? null : $delegado->oficial,
                    'credencial' => $delegado->path_credencial,
                    'unidade_id' => !empty($delegado->federacao_id) ? $delegado->federacao_id : $delegado->sinodal_id,
                    'sugestao_comissoes' => $delegado->comissoes ?? [],
                ];
            });
    }
}