<?php

namespace App\Domain\Seo;

enum DomainStatus: string
{
    case Active = 'active';
    case Dropped = 'dropped';
    case Expired = 'expired';
    case Parked = 'parked';

    public function label(): string
    {
        return match($this) {
            self::Active => 'Активный',
            self::Dropped => 'Дроп',
            self::Expired => 'Истёк',
            self::Parked => 'Припаркован',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Active => 'green',
            self::Dropped => 'orange',
            self::Expired => 'red',
            self::Parked => 'gray',
        };
    }
}
