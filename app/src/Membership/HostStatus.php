<?php

declare(strict_types=1);

namespace App\Membership;

enum HostStatus: string
{
    case Unconfirmed = 'unconfirmed';
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Unconfirmed => 'E-Mail nicht bestätigt',
            self::Pending => 'Wartet auf Freigabe',
            self::Active => 'Aktiv',
            self::Suspended => 'Gesperrt',
            self::Left => 'Ausgetreten',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $s): array => [$s->value, $s->label()], self::cases()), 1, 0);
    }
}
