<?php

namespace App\Form\Model;

use App\Entity\Category;
use App\Enum\OfferSort;
use Symfony\Component\Validator\Constraints as Assert;

/** What a visitor asks the catalogue. An empty field means no filter. */
final class OfferSearch
{
    #[Assert\Length(max: 100)]
    public ?string $keyword = null;

    public ?Category $category = null;

    #[Assert\Range(min: 1, max: 1000000)]
    public ?int $maxPrice = null;

    public ?int $maxDays = null;

    public ?int $minRating = null;

    public ?OfferSort $sort = null;

    public function hasFilters(): bool
    {
        return null !== $this->keyword || null !== $this->category || null !== $this->maxPrice
            || null !== $this->maxDays || null !== $this->minRating;
    }
}
