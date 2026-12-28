<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects;

use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\DateVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\ScheduleDtoCollection;

/**
 * DTO with dates in a nested DTO and in a nested collection of DTOs.
 */
final class ScheduleGroupDto extends AbstractDataTransferObject
{
    public function __construct(
        public readonly DateVo                $day,
        public readonly ScheduleDto           $main,
        public readonly ScheduleDtoCollection $others,
    )
    {
    }
}
