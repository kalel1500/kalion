<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\ValueObjects\Primitives;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayVo;

class ArrayVoTest extends TestCase
{
    public function test_read_methods()
    {
        $vo = ArrayVo::from(['a' => 1, 'b' => null, 0 => 'x']);

        $this->assertTrue($vo->has('b'));
        $this->assertTrue($vo->has(0));
        $this->assertFalse($vo->has('c'));
        $this->assertNull($vo->get('b', 'default'));
        $this->assertSame('default', $vo->get('c', 'default'));
        $this->assertCount(3, $vo);
        $this->assertSame(['a' => 1, 'b' => null, 0 => 'x'], iterator_to_array($vo));
    }

    public function test_null_value_behaves_as_empty_array()
    {
        $vo = ArrayNullVo::from(null);

        $this->assertTrue($vo->isEmpty());
        $this->assertCount(0, $vo);
        $this->assertFalse($vo->has('a'));
        $this->assertSame('default', $vo->get('a', 'default'));
        $this->assertSame([], iterator_to_array($vo));
        $this->assertNull($vo->toJson());
        $this->assertSame('', (string)$vo);
    }

    public function test_json_conversion()
    {
        $this->assertSame('[]', ArrayVo::from([])->toJson());
        $this->assertSame('{"a":1}', (string)ArrayVo::from(['a' => 1]));
    }
}
