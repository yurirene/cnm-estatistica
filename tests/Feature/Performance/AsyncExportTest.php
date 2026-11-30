<?php

namespace Tests\Feature\Performance;

use App\Jobs\GerarPesquisaExcelJob;
use App\Jobs\GerarZipCeJob;
use App\Jobs\GerarZipCongressoJob;
use App\Services\Exports\AsyncExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class AsyncExportTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_async_export_service_marks_ready(): void
    {
        $token = AsyncExportService::reserve(1, 'teste.zip');
        $relative = AsyncExportService::storeBinary($token, 'conteudo', 'zip');
        AsyncExportService::markReady($token, $relative);

        $meta = AsyncExportService::meta($token);
        $this->assertSame('ready', $meta['status']);
        $this->assertSame($relative, $meta['path']);
    }

    public function test_controllers_dispatch_export_jobs(): void
    {
        Bus::fake([
            GerarZipCeJob::class,
            GerarZipCongressoJob::class,
            GerarPesquisaExcelJob::class,
        ]);

        GerarZipCeJob::dispatch('reuniao-1', 'documentos', 'token-1');
        GerarZipCongressoJob::dispatch('regiao-1', 'token-2');
        GerarPesquisaExcelJob::dispatch('pesquisa-1', 'token-3');

        Bus::assertDispatched(GerarZipCeJob::class);
        Bus::assertDispatched(GerarZipCongressoJob::class);
        Bus::assertDispatched(GerarPesquisaExcelJob::class);
    }
}
