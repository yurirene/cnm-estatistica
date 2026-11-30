<?php

namespace App\Services\Congresso;

use App\Exceptions\DomainException;
use App\Models\CongressoNacional\DocumentoRecebido;
use App\Models\CongressoNacionalDocumentosInstancias;
use App\Models\CongressoReuniao;
use App\Models\Sinodal;
use App\Services\LogErroService;
use App\Services\UserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentoCongressoService
{
    /**
     * @param  array<string, mixed>  $dados  Dados validados (titulo)
     */
    public function storeDocumentoSinodal(array $dados, UploadedFile $arquivo): DocumentoRecebido
    {
        $sinodal = UserService::getInstanciaUsuarioLogado();
        $reuniao = CongressoReuniao::aberta()->first();

        return DocumentoRecebido::create([
            'titulo' => $dados['titulo'],
            'path' => $arquivo,
            'sinodal_id' => $sinodal->id,
            'status' => DocumentoRecebido::STATUS_DOCUMENTO_PENDENTE,
            'reuniao_id' => $reuniao?->id,
        ]);
    }

    /**
     * @throws DomainException quando o documento já foi recebido
     */
    public function deleteDocumentoSinodal(DocumentoRecebido|string $documento): void
    {
        if (!$documento instanceof DocumentoRecebido) {
            $documento = DocumentoRecebido::findOrFail($documento);
        }

        $sinodal = UserService::getInstanciaUsuarioLogado();
        if (!$sinodal instanceof Sinodal || $documento->sinodal_id !== $sinodal->id) {
            abort(403, 'Você não tem permissão para excluir este documento.');
        }

        if ($documento->status == DocumentoRecebido::STATUS_DOCUMENTO_RECEBIDO) {
            throw new DomainException('Este documento já foi recebido e não pode ser excluído');
        }

        $this->removerArquivo($documento);
        $documento->delete();
    }

    public function updateStatusDocumento(DocumentoRecebido $documento, int|bool|string $status): void
    {
        $documento->update(['status' => $status]);
    }

    public function deleteDocumento(DocumentoRecebido|string $documento): void
    {
        if (!$documento instanceof DocumentoRecebido) {
            $documento = DocumentoRecebido::findOrFail($documento);
        }

        $this->removerArquivo($documento);
        $documento->delete();
    }

    public function updateDocumentoInstancia(CongressoNacionalDocumentosInstancias $documentoInstancia, string $campo, bool $valor): void
    {
        $documentoInstancia->update([$campo => $valor]);
    }

    /**
     * Cadastra uma nova reunião e encerra as demais.
     */
    public function storeReuniao(string $nome): CongressoReuniao
    {
        CongressoReuniao::where('status', true)->update(['status' => false]);

        return CongressoReuniao::create([
            'nome' => $nome,
            'status' => true,
        ]);
    }

    private function removerArquivo(DocumentoRecebido $documento): void
    {
        $path = $documento->getRawOriginal('path');
        if (!$path) {
            return;
        }

        try {
            Storage::delete($path);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
        }
    }
}
