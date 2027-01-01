<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;

/** The single definition of an acceptable password, used by every form that sets one. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class StrongPassword extends Compound
{
    public const MIN_LENGTH = 12;

    protected function getConstraints(array $options): array
    {
        return [
            new Assert\Sequentially([
                new Assert\NotBlank(message: 'Please enter a password.'),
                new Assert\Length(min: self::MIN_LENGTH, max: 128),
                new Assert\PasswordStrength(
                    minScore: Assert\PasswordStrength::STRENGTH_MEDIUM,
                    message: 'This password is too easy to guess. Make it longer or mix different characters.',
                ),
                // Sends only the first 5 characters of the hash. Skipped when offline.
                new Assert\NotCompromisedPassword(
                    message: 'This password appeared in a data leak. Please choose another one.',
                    skipOnError: true,
                ),
            ]),
        ];
    }
}
