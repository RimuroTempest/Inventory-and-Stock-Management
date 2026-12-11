<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyReceived = 'partially_received';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PartiallyReceived => 'Partially Received',
            default => ucfirst($this->value),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Pending => 'sun',
            self::Approved => 'info',
            self::PartiallyReceived => 'brand',
            self::Completed => 'mint',
            self::Cancelled => 'danger',
        };
    }

    /** Position on the progress stepper; -1 for cancelled. */
    public function step(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::Pending => 1,
            self::Approved => 2,
            self::PartiallyReceived => 3,
            self::Completed => 4,
            self::Cancelled => -1,
        };
    }

    public function canReceive(): bool
    {
        return in_array($this, [self::Approved, self::PartiallyReceived], true);
    }

    /** Orders that still need someone's attention. */
    public static function openValues(): array
    {
        return [self::Pending->value, self::Approved->value, self::PartiallyReceived->value];
    }
}
