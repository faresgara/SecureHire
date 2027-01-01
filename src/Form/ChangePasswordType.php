<?php

namespace App\Form;

use App\Validator\StrongPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/** @extends AbstractType<array{currentPassword: string, newPassword: string}> */
final class ChangePasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [new UserPassword(message: 'This is not your current password.')],
            ])
            ->add('newPassword', NewPasswordType::class, ['constraints' => [new StrongPassword()]]);
    }
}
