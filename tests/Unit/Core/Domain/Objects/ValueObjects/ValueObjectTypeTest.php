<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\ValueObjects;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\BoolVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\FloatVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdZeroVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\UnsignedIntVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;
use TypeError;

class ValueObjectTypeTest extends TestCase
{
    public function test_type_error_has_native_format_and_points_to_the_external_call()
    {
        try {
            $line = __LINE__ + 1;
            IntVo::from('5');
            $this->fail('A TypeError was not thrown.');
        } catch (TypeError $e) {
            $this->assertSame(
                IntVo::class . '::from(): Argument #1 ($value) must be of type int, string given, called in ' . __FILE__ . ' on line ' . $line,
                $e->getMessage()
            );
        }
    }

    public function test_type_error_of_nullable_vo_shows_nullable_type()
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage(IntNullVo::class . '::__construct(): Argument #1 ($value) must be of type ?int, float given');

        new IntNullVo(1.5);
    }

    public function test_type_error_of_union_type_shows_null_at_the_end()
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('must be of type array|object|string|null, int given');

        JsonNullVo::from(5);
    }

    public function test_null_in_not_nullable_vo_throws_invalid_value_exception()
    {
        $this->expectException(InvalidValueException::class);

        ArrayVo::from(null);
    }

    public function test_float_vo_accepts_int_like_php_strict_mode()
    {
        $this->assertSame(3.0, FloatVo::from(3)->value);
    }

    public function test_bool_vo_from_accepts_database_booleans()
    {
        $this->assertTrue(BoolVo::from(1)->value);
        $this->assertFalse(BoolVo::from('0')->value);
        $this->assertTrue(BoolVo::from(true)->value);
    }

    public function test_bool_vo_from_rejects_other_ints_and_strings()
    {
        $this->expectException(InvalidValueException::class);

        BoolVo::from(2);
    }

    public function test_bool_vo_constructor_only_accepts_bool()
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage(BoolVo::class . '::__construct(): Argument #1 ($value) must be of type bool, int given');

        new BoolVo(1);
    }

    public function test_validate_value_hook_is_applied()
    {
        $this->assertSame(0, IdZeroVo::from(0)->value);

        $this->expectException(InvalidValueException::class);

        UnsignedIntVo::from(-1);
    }

    public function test_collection_type_errors_point_to_the_external_call()
    {
        try {
            $line = __LINE__ + 1;
            MixedPropsDtoCollection::from('x');
            $this->fail('A TypeError was not thrown.');
        } catch (TypeError $e) {
            $this->assertSame(
                MixedPropsDtoCollection::class . '::from(): Argument #1 ($value) must be of type ?array, string given, called in ' . __FILE__ . ' on line ' . $line,
                $e->getMessage()
            );
        }

        $this->expectException(TypeError::class);
        $this->expectExceptionMessage(MixedPropsDtoCollection::class . '::push(): Argument #1 ($item) must be of type');

        (new MixedPropsDtoCollection([]))->push('x');
    }
}
