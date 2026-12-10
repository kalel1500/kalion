<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\DateFormat;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractDateTimeVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\TimeNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\TimeVo;

/**
 * @method TimeVo toNotNull()
 * @method TimeNullVo toNull()
 */
abstract class AbstractTimeVo extends AbstractDateTimeVo
{
    protected const CLASS_REQUIRED = TimeVo::class;
    protected const CLASS_NULLABLE = TimeNullVo::class;

    protected static array $formats = [DateFormat::time->value];
}
