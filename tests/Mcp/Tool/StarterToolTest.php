<?php

namespace App\Tests\Mcp\Tool;

use App\Mcp\Tool\StarterTool;
use PHPUnit\Framework\TestCase;

final class StarterToolTest extends TestCase
{
    public function testPingReturnsDiagnosticStatus(): void
    {
        self::assertSame(['status' => 'ok'], (new StarterTool())->ping());
    }
}
