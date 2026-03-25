<?php

namespace App\Domain\Deal;

enum DealStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Won = 'won';
    case Lost = 'lost';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Won, self::Lost]);
    }

    public function label(): string
    {
        return match($this) {
            self::New => 'Новый',
            self::InProgress => 'В работе',
            self::Won => 'Выиграна',
            self::Lost => 'Проиграна',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::New => 'gray',
            self::InProgress => 'blue',
            self::Won => 'green',
            self::Lost => 'red',
        };
    }
}
