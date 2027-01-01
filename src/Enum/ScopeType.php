<?php

namespace App\Enum;

/** What kind of target the client allows us to test. */
enum ScopeType: string
{
    case Url = 'url';
    case Ip = 'ip';
    case Repository = 'repository';
    case Application = 'application';

    public function label(): string
    {
        return match ($this) {
            self::Url => 'URL',
            self::Ip => 'IP address',
            self::Repository => 'Repository',
            self::Application => 'Application',
        };
    }
}
