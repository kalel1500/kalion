<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\DataObjects\Attributes;

use Illuminate\Container\Container;
use JsonException;
use PHPUnit\Framework\TestCase;
use stdClass;
use Thehouseofel\Kalion\Core\Domain\Exceptions\KalionReflectionException;
use Thehouseofel\Kalion\Core\Domain\KalionKernel;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\JsonSerializationDto;

class DisableReflectionTest extends TestCase
{
    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        Container::setInstance(null);
        KalionKernel::flushState();

        kalion()->config()->fake(['app.debug' => true]);
    }

    protected function tearDown(): void
    {
        KalionKernel::flushState();
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function test_json_serialization_converts_properties_to_an_array(): void
    {
        $nested        = new stdClass();
        $nested->value = 'serialized';
        $dto           = new JsonSerializationDto($nested);

        $this->assertSame([
            'data' => [
                'value' => 'serialized',
            ],
        ], $dto->toArray());
    }

    public function test_json_serialization_throws_when_encoding_fails(): void
    {
        $dto = new JsonSerializationDto("\xB1\x31");

        try {
            $dto->toArray();
            $this->fail('A serialization exception was expected.');
        } catch (KalionReflectionException $exception) {
            $context   = $exception->getExceptionContext();
            $debugData = $context->debugData;

            $this->assertStringContainsString(
                'Failed to serialize ' . JsonSerializationDto::class,
                $exception->getMessage(),
            );
            $this->assertInstanceOf(JsonException::class, $exception->getPrevious());
            $this->assertStringContainsString(JsonSerializationDto::class, $debugData['serialization_class']);
            $this->assertStringContainsString('data', $debugData['serialization_target']);
            $this->assertSame(['kalion_debug' => $debugData], $exception->context());
            $this->assertArrayNotHasKey('debug_data', $context->toArray(false));
            $this->assertSame($debugData, $context->toArray()['debug_data']);
            $this->assertIsString(json_encode($context->toArray(), JSON_THROW_ON_ERROR));
        }
    }
}
