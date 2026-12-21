<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\ValueObjects\Primitives;

use PHPUnit\Framework\TestCase;
use stdClass;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonVo;

class JsonVoTest extends TestCase
{
    public function test_string_and_array_produce_the_same_result()
    {
        $fromString = JsonVo::from('[1,2]');
        $fromArray  = JsonVo::from([1, 2]);

        $this->assertSame('[1,2]', $fromArray->value);
        $this->assertSame([1, 2], $fromString->toArray());
        $this->assertSame($fromString->toObject(), $fromArray->toObject());
    }

    public function test_to_object_returns_std_class_for_json_objects()
    {
        $vo = JsonVo::from(['a' => 1]);

        $this->assertInstanceOf(stdClass::class, $vo->toObject());
        $this->assertSame(['a' => 1], $vo->toArray());
    }

    public function test_scalar_json_is_invalid()
    {
        $this->expectException(InvalidValueException::class);

        JsonVo::from('5');
    }

    public function test_from_allowing_invalid_keeps_the_value_and_marks_it_as_invalid()
    {
        $vo = JsonVo::fromAllowingInvalid('not json');

        $this->assertTrue($vo->isInvalid());
        $this->assertSame('not json', $vo->value);
        $this->assertNull($vo->toArray());
    }

    public function test_null()
    {
        $vo = JsonNullVo::from(null);

        $this->assertNull($vo->value);
        $this->assertFalse($vo->isInvalid());
    }
}
