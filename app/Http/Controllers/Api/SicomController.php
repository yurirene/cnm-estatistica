<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\SicomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SicomController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $result = SicomService::autenticar(
            $credentials['email'],
            $credentials['password']
        );

        if (!$result['ok']) {
            return response()->json(
                ['message' => $result['message']],
                $result['status']
            );
        }

        return response()->json($result['data']);
    }

    public function validarToken($token)
    {
        if (!SicomService::validarToken($token)) {
            return response()->json(['message' => 'Token de acesso inválido'], 400);
        }

        return response()->json(['message' => 'Token de acesso válido']);
    }

    public function isSinodal($token)
    {
        if (SicomService::validarTokenSinodal($token)) {
            return response()->json(true);
        }

        return response()->json(false);
    }

    public function getFederacoes($sinodalId)
    {
        if (!SicomService::validarTokenSinodal($sinodalId)) {
            return response()->json(['message' => 'Token de acesso inválido'], 400);
        }

        return response()->json(SicomService::getFederacoes($sinodalId));
    }

    public function getUmpsLocais($federacaoId)
    {
        if (!SicomService::validarTokenFederacao($federacaoId)) {
            return response()->json(['message' => 'Token de acesso inválido'], 400);
        }

        return response()->json(SicomService::getUmpsLocais($federacaoId));
    }

    public function exportarRelatorioFederacao(string $federacaoId)
    {
        if (! SicomService::validarTokenFederacao($federacaoId)) {
            return response()->json(['message' => 'Token de acesso inválido'], 400);
        }

        return SicomService::exportarRelatorioFederacao($federacaoId);
    }

    public function exportarRelatorioLocal(string $localId)
    {
        return SicomService::exportarRelatorioLocal($localId);
    }

    public function getSinodais()
    {
        return response()->json(SicomService::getSinodais());
    }

    public function getUnidades()
    {
        return response()->json(SicomService::getUnidades());
    }

    public function getDelegadosExecutiva($reuniaoId)
    {
        return response()->json(SicomService::getDelegadosExecutiva($reuniaoId));
    }

    public function getDelegadosCongressoNacional($reuniaoId)
    {
        return response()->json(SicomService::getDelegadosCongressoNacional($reuniaoId));
    }
}
