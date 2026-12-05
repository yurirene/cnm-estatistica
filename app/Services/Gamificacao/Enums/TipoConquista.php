<?php

namespace App\Services\Gamificacao\Enums;

use App\Services\Gamificacao\GamificacaoConfiguracaoService;

enum TipoConquista: string
{
    case ConexaoMissionaria = 'conexao_missionaria';
    case PmfOficial = 'pmf_oficial';
    case PmfParceria = 'pmf_parceria';
    case Djp = 'djp';
    case Esporadico = 'esporadico';
    case SeloEntregaAntecipada = 'selo_entrega_antecipada';
    case SeloEngajamento100 = 'selo_engajamento_100';
    case SeloAciEmDia = 'selo_aci_em_dia';

    public function natureza(): NaturezaInstancia
    {
        $valor = GamificacaoConfiguracaoService::get("conquistas.{$this->value}.natureza");

        return NaturezaInstancia::from($valor);
    }

    public function pontos(): int
    {
        return GamificacaoConfiguracaoService::getInt("conquistas.{$this->value}.pontos");
    }

    public function unicoNoAno(): bool
    {
        return (bool) GamificacaoConfiguracaoService::get("conquistas.{$this->value}.unico_ano", false);
    }

    public function ehEvento(): bool
    {
        return in_array($this, [
            self::PmfOficial,
            self::PmfParceria,
            self::Djp,
            self::Esporadico,
        ], true);
    }

    public function ehSelo(): bool
    {
        return in_array($this, [
            self::SeloEntregaAntecipada,
            self::SeloEngajamento100,
            self::SeloAciEmDia,
        ], true);
    }

    public function ehLancavelManual(): bool
    {
        return ! $this->ehSelo();
    }

    public function label(): string
    {
        return match ($this) {
            self::ConexaoMissionaria => 'Conexão Missionária',
            self::PmfOficial => 'PMF Oficial',
            self::PmfParceria => 'PMF em Parceria',
            self::Djp => 'DJP',
            self::Esporadico => 'Evento esporádico',
            self::SeloEntregaAntecipada => 'Selo Entrega Antecipada',
            self::SeloEngajamento100 => 'Selo 100% de Engajamento',
            self::SeloAciEmDia => 'Selo ACI em Dia',
        };
    }

    public function imagem(): ?string
    {
        return match ($this) {
            self::SeloEntregaAntecipada => '/img/selos/selo-entrega-antecipada.png',
            self::SeloEngajamento100 => '/img/selos/selo-engajamento.png',
            self::SeloAciEmDia => '/img/selos/selo-aci-em-dia.png',
            default => null,
        };
    }

    public function descricao(): ?string
    {
        $minEstatistica = GamificacaoConfiguracaoService::getInt('pilares.estatistica.minimo_percentual', 80);
        $minAci = GamificacaoConfiguracaoService::getInt('pilares.aci.minimo_percentual', 80);

        return match ($this) {
            self::SeloEntregaAntecipada => "Concedido quando ao menos {$minEstatistica}% das UMPs entregam o formulário até o prazo de entrega antecipada.",
            self::SeloEngajamento100 => 'Concedido quando 100% das UMPs registram programação de evangelismo ou ação social.',
            self::SeloAciEmDia => "Concedido à sinodal com comprovante de ACI confirmado pela tesouraria e valor informado de pelo menos {$minAci}% do previsto.",
            default => null,
        };
    }
}
