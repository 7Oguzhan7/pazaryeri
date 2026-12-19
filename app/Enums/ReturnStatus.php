<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case Requested = 'talep_edildi';
    case Approved = 'onaylandi';
    case Rejected = 'reddedildi';
    case Completed = 'tamamlandi';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'İnceleniyor',
            self::Approved => 'Onaylandı',
            self::Rejected => 'Reddedildi',
            self::Completed => 'Tamamlandı',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Requested => [self::Approved, self::Rejected],
            self::Approved => [self::Completed],
            self::Rejected, self::Completed => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
