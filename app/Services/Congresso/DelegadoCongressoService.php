<?php

namespace App\Services\Congresso;

use App\Exceptions\DomainException;
use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\CongressoReuniao;
use App\Models\Federacao;
use App\Models\Sinodal;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class DelegadoCongressoService
{
    public const ESCOPO_SINODAL = 'sinodal';
    public const ESCOPO_FEDERACAO = 'federacao';

    private const LIMITES = [
        self::ESCOPO_SINODAL => 1,
        self::ESCOPO_FEDERACAO => 6,
    ];

    private const MAX_COMISSOES = 2;

    /**
     * Verifica se o usuário logado pode acessar o delegado no escopo informado.
     * Admin, diretoria e secretaria executiva têm acesso irrestrito.
     */
    public function assertOwnership(DelegadoCongressoNacional $delegado, string $escopo): void
    {
        $this->validarEscopo($escopo);

        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if (Gate::allows('isAdmin') || in_array($user->role->name, [User::ROLE_DIRETORIA, User::ROLE_SEC_EXECUTIVA], true)) {
            return;
        }

        $instancia = UserService::getInstanciaUsuarioLogado();

        $permitido = $escopo === self::ESCOPO_SINODAL
            ? $instancia instanceof Sinodal && $delegado->sinodal_id === $instancia->id
            : $instancia instanceof Federacao && $delegado->federacao_id === $instancia->id;

        if (!$permitido) {
            abort(403, 'Você não tem permissão para acessar este delegado.');
        }
    }

    public function limite(string $escopo): int
    {
        $this->validarEscopo($escopo);

        return self::LIMITES[$escopo];
    }

    /**
     * Informa se a instância logada já atingiu o limite de delegados na reunião aberta.
     */
    public function limiteAtingido(string $escopo): bool
    {
        $instancia = UserService::getInstanciaUsuarioLogado();
        $reuniao = CongressoReuniao::aberta()->first();

        return $this->contarDelegados($escopo, $instancia, $reuniao) >= $this->limite($escopo);
    }

    /**
     * @param  array<string, mixed>  $dados  Dados validados (nome, telefone, cpf, oficial, comissoes)
     *
     * @throws DomainException quando o limite de delegados da instância foi atingido
     */
    public function criar(array $dados, ?UploadedFile $credencial, string $escopo): DelegadoCongressoNacional
    {
        $this->validarEscopo($escopo);

        $instancia = UserService::getInstanciaUsuarioLogado();
        $reuniao = CongressoReuniao::aberta()->first();

        $limite = $this->limite($escopo);
        if ($this->contarDelegados($escopo, $instancia, $reuniao) >= $limite) {
            throw new DomainException($this->mensagemLimite($escopo));
        }

        $payload = [
            'nome' => $dados['nome'],
            'telefone' => $dados['telefone'],
            'cpf' => $this->sanitizarCpf($dados['cpf']),
            'oficial' => $dados['oficial'],
            // pago/credencial são controlados apenas pela secretaria executiva.
            'pago' => 0,
            'credencial' => 0,
            'sinodal_id' => $escopo === self::ESCOPO_SINODAL ? $instancia->id : $instancia->sinodal_id,
            'status' => DelegadoCongressoNacional::STATUS_EM_ANALISE,
            'reuniao_id' => $reuniao?->id,
        ];

        if ($escopo === self::ESCOPO_FEDERACAO) {
            $payload['federacao_id'] = $instancia->id;
        }

        if (isset($dados['comissoes']) && is_array($dados['comissoes'])) {
            $payload['comissoes'] = $this->normalizarComissoes($dados['comissoes']);
        }

        if ($credencial !== null) {
            $payload['path_credencial'] = $credencial;
        }

        return DelegadoCongressoNacional::create($payload);
    }

    /**
     * @param  array<string, mixed>  $dados  Dados validados (nome, telefone, cpf, oficial, comissoes)
     */
    public function atualizar(DelegadoCongressoNacional $delegado, array $dados, ?UploadedFile $credencial, string $escopo): void
    {
        $this->assertOwnership($delegado, $escopo);

        $payload = [
            'nome' => $dados['nome'],
            'telefone' => $dados['telefone'],
            'cpf' => $this->sanitizarCpf($dados['cpf']),
            'oficial' => $dados['oficial'],
        ];

        if (array_key_exists('comissoes', $dados)) {
            $payload['comissoes'] = empty($dados['comissoes'])
                ? null
                : $this->normalizarComissoes((array) $dados['comissoes']);
        }

        if ($credencial !== null) {
            $payload['path_credencial'] = $credencial;
        }

        $delegado->update($payload);
    }

    public function excluir(DelegadoCongressoNacional|string $delegado, string $escopo): void
    {
        if (!$delegado instanceof DelegadoCongressoNacional) {
            $delegado = DelegadoCongressoNacional::findOrFail($delegado);
        }

        $this->assertOwnership($delegado, $escopo);
        $delegado->delete();
    }

    /**
     * Atualiza pago/credencial (uso da secretaria executiva) e confirma o delegado
     * quando ambos estiverem marcados.
     *
     * @param  string  $tipo  'pago' ou 'credencial'
     *
     * @throws DomainException quando o tipo é inválido
     */
    public function atualizarStatus(DelegadoCongressoNacional $delegado, string $tipo, bool $valor): void
    {
        if (!in_array($tipo, ['pago', 'credencial'], true)) {
            throw new DomainException('Nenhum dado para atualizar!');
        }

        $delegado->update([$tipo => $valor ? 1 : 0]);
        $delegado->refresh();

        if ($delegado->credencial && $delegado->pago) {
            $delegado->status = DelegadoCongressoNacional::STATUS_CONFIRMADA;
            $delegado->save();
        }
    }

    private function contarDelegados(string $escopo, $instancia, ?CongressoReuniao $reuniao): int
    {
        $query = $escopo === self::ESCOPO_SINODAL
            ? DelegadoCongressoNacional::where('sinodal_id', $instancia->id)->whereNull('federacao_id')
            : DelegadoCongressoNacional::where('federacao_id', $instancia->id);

        if ($reuniao) {
            $query->where('reuniao_id', $reuniao->id);
        } else {
            $query->whereNull('reuniao_id');
        }

        return $query->count();
    }

    private function mensagemLimite(string $escopo): string
    {
        return $escopo === self::ESCOPO_SINODAL
            ? 'O limite máximo de 1 delegado por sinodal foi atingido!'
            : 'O limite máximo de 6 delegados por federação foi atingido!';
    }

    private function sanitizarCpf(string $cpf): string
    {
        return preg_replace('/[^0-9]/', '', $cpf);
    }

    /**
     * @param  array<int, string>  $comissoes
     *
     * @throws DomainException
     */
    private function normalizarComissoes(array $comissoes): array
    {
        if (count($comissoes) > self::MAX_COMISSOES) {
            throw new DomainException('Você pode selecionar no máximo ' . self::MAX_COMISSOES . ' comissões');
        }

        return array_values($comissoes);
    }

    private function validarEscopo(string $escopo): void
    {
        if (!isset(self::LIMITES[$escopo])) {
            throw new \InvalidArgumentException("Escopo de delegado inválido: {$escopo}");
        }
    }
}
