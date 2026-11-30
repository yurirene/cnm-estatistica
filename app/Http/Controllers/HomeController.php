<?php

namespace App\Http\Controllers;

use App\Models\CongressoReuniao;
use App\Services\Congresso\CongressoQuorumService;
use Illuminate\Http\Request;

class HomeController extends Controller
{

    public function index()
    {
        return view('home');
    }

    public function congresso()
    {
        $reuniao = CongressoReuniao::aberta()->first();
        $quorumService = app(CongressoQuorumService::class);
        $totalizador = $quorumService->getTotalizadorQuorum($reuniao?->id);
        $listaSinodaisComFederacoes = $quorumService->getSinodaisComFederacoesQuorum($reuniao?->id);

        return view('congresso', [
            'totalizador' => $totalizador,
            'listaSinodaisComFederacoes' => $listaSinodaisComFederacoes
        ]);
    }
}
