<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Support\Internal;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\DebugData;

class DebugDataTest extends TestCase
{
    public function test_safely_dumps_circular_references(): void
    {
        $recursive         = [];
        $recursive['self'] = &$recursive;

        $debugData = DebugData::normalize(['recursive' => $recursive]);

        $this->assertStringContainsString('&1', $debugData['recursive']);
        $this->assertIsString(json_encode($debugData, JSON_THROW_ON_ERROR));
    }
}
