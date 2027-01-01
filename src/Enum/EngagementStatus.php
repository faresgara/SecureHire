<?php

namespace App\Enum;

/** Changed only through the mission workflow. */
enum EngagementStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::InProgress => 'In progress',
            self::Delivered => 'Report delivered',
            self::Closed => 'Closed',
            self::Cancelled => 'Cancelled',
        };
    }
}
