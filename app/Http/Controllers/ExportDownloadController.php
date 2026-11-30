<?php

namespace App\Http\Controllers;

use App\Services\Exports\AsyncExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportDownloadController extends Controller
{
    public function show(string $token): StreamedResponse|RedirectResponse
    {
        $meta = AsyncExportService::meta($token);
        if (! $meta || (int) ($meta['user_id'] ?? 0) !== (int) auth()->id()) {
            abort(404);
        }

        if (($meta['status'] ?? null) === 'failed') {
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => $meta['error'] ?? 'Falha ao gerar o arquivo.',
                ],
            ]);
        }

        if (($meta['status'] ?? null) !== 'ready' || empty($meta['path'])) {
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Arquivo ainda em processamento. Tente novamente em instantes.',
                ],
            ]);
        }

        if (! Storage::disk('local')->exists($meta['path'])) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $meta['path'],
            $meta['download_name'] ?? 'export.bin'
        );
    }
}
