<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\ValueObjects;

use JsonException;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\BoolVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringNullVo;

class ValueObjectToStringTest extends TestCase
{
    public function test_scalar_values_are_cast_to_string()
    {
        $this->assertSame('5', (string)IntVo::from(5));
        $this->assertSame('1', (string)BoolVo::from(true));
        $this->assertSame('', (string)BoolVo::from(false));
        $this->assertSame('', (string)StringNullVo::from(null));
    }

    public function test_object_values_are_encoded_as_json()
    {
        $vo = new class((object)['a' => 1]) extends AbstractValueObject {};

        $this->assertSame('{"a":1}', (string)$vo);
    }

    public function test_values_that_cannot_be_encoded_throw_json_exception()
    {
        $this->expectException(JsonException::class);

        (string)ArrayVo::from(["\xB1"]);
    }
}
