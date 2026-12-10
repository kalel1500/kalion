<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters;

use Thehouseofel\Kalion\Core\Domain\Concerns\Enums\HasLabels;
use Thehouseofel\Kalion\Core\Domain\Contracts\Enums\Labelable;

/**
 * @internal This class is intended for internal package usage only.
 */
enum CheckableProcessVo: string implements Labelable
{
    use HasLabels;

    case queue  = 'queue';
    case reverb = 'reverb';

    public static function labels(): array
    {
        return [
            self::queue->value  => 'queue:work',
            self::reverb->value => 'reverb:start',
        ];
    }
}
