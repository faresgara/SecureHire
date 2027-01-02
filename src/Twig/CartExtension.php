<?php

namespace App\Twig;

use App\Service\CartService;
use Twig\Attribute\AsTwigFunction;

/** The number shown next to the cart in the menu. */
final readonly class CartExtension
{
    public function __construct(private CartService $cart)
    {
    }

    #[AsTwigFunction('cart_count')]
    public function count(): int
    {
        return $this->cart->count();
    }
}
