<?php

namespace App\Form;

use App\Validator\StrongPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A new password, typed twice.
 *
 * @extends AbstractType<string>
 */
final class NewPasswordType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'type' => PasswordType::class,
            'invalid_message' => 'The two passwords do not match.',
            'options' => ['attr' => ['autocomplete' => 'new-password']],
            'first_options' => [
                'label' => 'Password',
                'help' => sprintf('At least %d characters. A short sentence works well.', StrongPassword::MIN_LENGTH),
            ],
            'second_options' => ['label' => 'Repeat the password'],
        ]);
    }

    public function getParent(): string
    {
        return RepeatedType::class;
    }
}
