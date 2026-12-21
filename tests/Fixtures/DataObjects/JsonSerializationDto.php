<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\Attributes\DisableReflection;

/**
 * DTO que desactiva la reflexión y se serializa mediante json_encode/json_decode.
 */
#[DisableReflection(useJsonSerialization: true)]
final class JsonSerializationDto extends AbstractDataTransferObject
{
    public function __construct(public mixed $data)
    {
    }
}
