<?php

namespace Tests\Unit\Support;

use App\Support\OutputLeakCleaner;
use PHPUnit\Framework\TestCase;

class OutputLeakCleanerTest extends TestCase
{
    public function test_whitespace_only_output_buffer_is_discarded(): void
    {
        $level = ob_get_level();

        ob_start();
        echo "\n";

        OutputLeakCleaner::discardWhitespace();

        $this->assertSame($level, ob_get_level());
    }

    public function test_non_whitespace_output_buffer_is_kept(): void
    {
        ob_start();
        echo 'keep-me';

        OutputLeakCleaner::discardWhitespace();

        $this->assertSame('keep-me', ob_get_contents());
        ob_end_clean();
    }

    public function test_empty_output_buffer_is_left_in_place(): void
    {
        $level = ob_get_level();

        ob_start();

        OutputLeakCleaner::discardWhitespace();

        $this->assertSame($level + 1, ob_get_level());
        ob_end_clean();
    }
}
