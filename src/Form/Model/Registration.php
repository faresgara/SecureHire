<?php

namespace App\Form\Model;

use App\Validator\StrongPassword;
use Symfony\Component\Validator\Constraints as Assert;

/** What a visitor may send. There is no role or status here, so nobody can set their own. */
final class Registration
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public ?string $lastName = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public ?string $companyName = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[StrongPassword]
    public ?string $password = null;
}
