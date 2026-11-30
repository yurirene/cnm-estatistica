<?php

namespace Tests\Unit\Support;

use App\Support\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_remove_script_tags(): void
    {
        $limpo = HtmlSanitizer::clean('<p>ok</p><script>alert(1)</script>');

        $this->assertStringContainsString('<p>ok</p>', $limpo);
        $this->assertStringNotContainsString('<script>', $limpo);
        $this->assertStringNotContainsString('alert', $limpo);
    }
}
