<?php

namespace App\Enum;

/** Sensitive actions recorded in the audit log. */
enum AuditAction: string
{
    case LoginFailed = 'login_failed';
    case StatusChanged = 'status_changed';
    case ReportDownloaded = 'report_downloaded';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::LoginFailed => 'Failed login',
            self::StatusChanged => 'Status changed',
            self::ReportDownloaded => 'Report downloaded',
            self::Deleted => 'Deleted',
        };
    }
}
