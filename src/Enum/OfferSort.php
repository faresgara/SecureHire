<?php

namespace App\Enum;

/**
 * The only ways to sort the catalogue. A column name cannot be a bound parameter,
 * so the visitor picks a case of this list and never writes a column name (SEC-02).
 */
enum OfferSort: string
{
    case Title = 'title';
    case PriceAscending = 'price-asc';
    case PriceDescending = 'price-desc';
    case Duration = 'duration';
    case Rating = 'rating';

    public function label(): string
    {
        return match ($this) {
            self::Title => 'Name',
            self::PriceAscending => 'Price, low to high',
            self::PriceDescending => 'Price, high to low',
            self::Duration => 'Shortest first',
            self::Rating => 'Best rated',
        };
    }

    /** @return array{string, 'ASC'|'DESC'} */
    public function orderBy(): array
    {
        return match ($this) {
            self::Title => ['p.title', 'ASC'],
            self::PriceAscending => ['p.price', 'ASC'],
            self::PriceDescending => ['p.price', 'DESC'],
            self::Duration => ['p.durationDays', 'ASC'],
            self::Rating => ['rating', 'DESC'],
        };
    }
}
