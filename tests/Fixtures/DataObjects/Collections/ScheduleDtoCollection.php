<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections;

use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionDto;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Attributes\CollectionOf;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\ScheduleDto;

#[CollectionOf(ScheduleDto::class)]
final class ScheduleDtoCollection extends AbstractCollectionDto
{
}
