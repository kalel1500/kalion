<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\DataObjects;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;

/**
 * TODO: añadir tests para el resto de métodos de AbstractDataTransferObject (toMakeArray, toArrayVo, toObject, etc.).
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

    public function test_to_json_and_to_string_use_json_serialize(): void
    {
        $dto = new class('a') extends AbstractDataTransferObject {
            public function __construct(public readonly string $name)
            {
            }

            public function jsonSerialize(): array
            {
                return ['custom' => $this->name];
            }
        };

        $this->assertSame('{"custom":"a"}', $dto->toJson());
        $this->assertSame('{"custom":"a"}', (string)$dto);
    }

    public function test_to_string_returns_empty_string_when_json_encode_fails(): void
    {
        $dto = new MixedPropsDto("\xB1", 'bbb', 3, null, null);

        $this->assertFalse($dto->toJson());
        $this->assertSame('', (string)$dto);
    }
}
