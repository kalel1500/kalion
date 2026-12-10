<?php

namespace Thehouseofel\Kalion\Core\Domain\Concerns\Enums;

trait HasLabels
{
    public function label(bool $ucfirst = false): string
    {
        $value = static::labels()[$this->value];
        return ($ucfirst) ? ucfirst($value) : $value;
    }
}
