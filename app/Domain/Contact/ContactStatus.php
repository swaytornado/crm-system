<?php

namespace App\Domain\Contact;

enum ContactStatus: string
{
    case Lead = 'lead';
    case Active = 'active';
    case Inactive = 'inactive';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match($this) {
            self::Lead => 'Лид',
            self::Active => 'Активный',
            self::Inactive => 'Неактивный',
            self::Blocked => 'Заблокирован',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Lead => 'blue',
            self::Active => 'green',
            self::Inactive => 'gray',
            self::Blocked => 'red',
        };
    }
}
