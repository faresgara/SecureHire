<?php

namespace App\Service;

use App\Entity\ServicePackage;
use App\Form\Model\BookingRequest;

/** One future mission. The offer, and so its price, was just read from the database. */
final readonly class CartLine
{
    public function __construct(
        public string $id,
        public ServicePackage $offer,
        public ?BookingRequest $details,
        public bool $isReady,
    ) {
    }
}
