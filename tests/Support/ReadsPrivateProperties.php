<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Support;

use ReflectionProperty;

trait ReadsPrivateProperties
{
    private function readProperty(object $object, string $property): mixed
    {
        return (new ReflectionProperty($object, $property))->getValue($object);
    }
}
