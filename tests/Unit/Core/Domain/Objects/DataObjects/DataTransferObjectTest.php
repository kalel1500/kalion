<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\DataObjects;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;

/**
 * TODO: añadir tests para el resto de métodos de AbstractDataTransferObject (toMakeArray, toArrayVo, toObject, toJson, etc.).
 */
class DataTransferObjectTest extends TestCase
{
    public function test_to_array_with_null_values(): void
    {
        $dto = new MixedPropsDto('aaa', 'bbb', 3, null, null);

        $this->assertSame([
            'string1'          => 'aaa',
            'string2'          => 'bbb',
            'number'           => 3,
            'enum'             => null,
            'modelString'      => null,
            'only_in_to_array' => 'text',
        ], $dto->toArray());
    }

    public function test_from_with_null_values(): void
    {
        $dto = MixedPropsDto::from([
            'string1'     => 'aaa',
            'string2'     => 'bbb',
            'number'      => 1,
            'enum'        => null,
            'modelString' => null,
        ]);

        $this->assertInstanceOf(MixedPropsDto::class, $dto);
        $this->assertNull($dto->enum);
        $this->assertNull($dto->modelString);
    }
}
