<?php

namespace App\Enums;

enum ReminderDelayUnit: string
{
    case Hours = 'hours';
    case Days = 'days';

    public function label(): string
    {
        return match ($this) {
            self::Hours => 'heure(s)',
            self::Days => 'jour(s)',
        };
    }

    public function toDateInterval(int $value): \DateInterval
    {
        return match ($this) {
            self::Hours => new \DateInterval('PT'.$value.'H'),
            self::Days => new \DateInterval('P'.$value.'D'),
        };
    }
}
