<?php

namespace Tests\Feature\Performance;

use App\Jobs\QueueSmokeJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class QueueSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_smoke_job_runs_inline_with_sync_driver(): void
    {
        $this->assertSame('sync', config('queue.default'));

        $token = 'smoke-' . uniqid();
        QueueSmokeJob::dispatch($token);

        $this->assertTrue(Cache::get('queue_smoke:' . $token) === true);
    }
}
