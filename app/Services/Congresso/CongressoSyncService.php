<?php

namespace App\Services\Congresso;

use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\CongressoNacionalDocumentosInstancias;
use App\Models\CongressoReuniao;
use App\Services\LogErroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;

class CongressoSyncService
{
    /**
     * Sincroniza as instâncias (sinodais e federações) a partir dos delegados da reunião aberta
     * e cadastra/atualiza em congresso_nacional_documentos_instancias (unique: reuniao_id, sinodal_id, federacao_id).
     */
    public function sincronizarDocumentosInstancias(): RedirectResponse
    {
        try {
            $reuniao = CongressoReuniao::aberta()->first();
            $reuniaoId = $reuniao?->id;

            $query = DelegadoCongressoNacional::select('sinodal_id', 'federacao_id')
                ->whereNotNull('sinodal_id');

            if ($reuniaoId) {
                $query->where('reuniao_id', $reuniaoId);
            } else {
                $query->whereNull('reuniao_id');
            }

            $pares = $query->distinct()->get();
            $inseridos = 0;

            foreach ($pares as $par) {
                CongressoNacionalDocumentosInstancias::updateOrCreate(
                    [
                        'reuniao_id' => $reuniaoId,
                        'sinodal_id' => $par->sinodal_id,
                        'federacao_id' => $par->federacao_id,
                    ],
                    [
                        'reuniao_id' => $reuniaoId,
                        'sinodal_id' => $par->sinodal_id,
                        'federacao_id' => $par->federacao_id,
                    ]
                );
                $inseridos++;
            }

            return redirect()->route('dashboard.cn.executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => "Sincronização concluída. {$inseridos} instância(s) atualizada(s).",
                ],
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);

            return redirect()->route('dashboard.cn.executiva.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao sincronizar documentos das instâncias.',
                ],
            ]);
        }
    }

    /**
     * Sincroniza os inscritos do Congresso Nacional com a API externa
     */
    public function sincronizarInscritos(): RedirectResponse
    {
        try {
            // URL da API - pode ser configurada ou usar um ID de evento específico
            // Por enquanto, vamos usar um endpoint genérico para congresso
            $url = config('app.evento_url') . '/reuniao/listar-inscritos/f9e5d69f-09e1-4132-97e3-3915d0e73986';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . config('app.evento_api_token'),
            ];

            $response = Http::withHeaders($headers)->post($url);

            if ($response->failed()) {
                throw new \RuntimeException('Erro ao sincronizar inscritos: ' . $response->body());
            }

            $inscritos = $response->json();

            if (! is_array($inscritos)) {
                throw new \DomainException('Resposta inválida da API de inscritos.');
            }

            $atualizados = 0;
            foreach ($inscritos as $inscrito) {
                $cpf = $this->formatarCpf($inscrito['cpf'] ?? '');

                if (empty($cpf)) {
                    continue;
                }

                // Buscar delegado pelo CPF (sem formatação para comparação)
                $cpfSemFormatacao = preg_replace('/[^0-9]/', '', $cpf);
                $delegado = DelegadoCongressoNacional::where('cpf', $cpfSemFormatacao)->first();

                if (empty($delegado)) {
                    continue;
                }

                if ($delegado->credencial && $delegado->pago && $delegado->status != DelegadoCongressoNacional::STATUS_CONFIRMADA) {
                    $delegado->status = DelegadoCongressoNacional::STATUS_CONFIRMADA;
                    $delegado->save();
                    $atualizados++;
                    continue;
                }

                // Verificar se o pagamento está confirmado
                $paymentStatus = $inscrito['payment_status'] ?? '';

                if (! in_array($paymentStatus, DelegadoCongressoNacional::STATUS_PAGAMENTO_CONFIRMADO)) {
                    continue;
                }

                // Atualizar delegado
                $dados = [
                    'pago' => true,
                    'telefone' => $inscrito['phone'] ?? $delegado->telefone,
                ];

                // Atualizar status baseado na credencial
                if ($delegado->credencial) {
                    $dados['status'] = DelegadoCongressoNacional::STATUS_CONFIRMADA;
                } else {
                    $dados['status'] = DelegadoCongressoNacional::STATUS_EM_ANALISE;
                }

                $delegado->update($dados);
                $atualizados++;
            }

            return redirect()->route('dashboard.cn.executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => "Inscritos sincronizados com sucesso! {$atualizados} delegado(s) atualizado(s).",
                ],
            ]);
        } catch (\DomainException $e) {
            LogErroService::registrar([
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => $e->getMessage(),
                ],
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);

            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao sincronizar inscritos!',
                ],
            ]);
        }
    }

    /**
     * Formata CPF no padrão 000.000.000-00
     *
     * @param string $cpf CPF sem formatação (apenas números)
     * @return string CPF formatado
     */
    private function formatarCpf(string $cpf): string
    {
        // Remove caracteres não numéricos
        $cpf = preg_replace('/[^0-9]/', '', $cpf);

        // Verifica se tem 11 dígitos
        if (strlen($cpf) !== 11) {
            return $cpf; // Retorna o CPF original se não tiver 11 dígitos
        }

        // Formata no padrão 000.000.000-00
        return substr($cpf, 0, 3) . '.' .
            substr($cpf, 3, 3) . '.' .
            substr($cpf, 6, 3) . '-' .
            substr($cpf, 9, 2);
    }
}
