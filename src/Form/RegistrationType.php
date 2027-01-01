<?php

namespace App\Form;

use App\Form\Model\Registration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<Registration> */
final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['attr' => ['autocomplete' => 'given-name']])
            ->add('lastName', TextType::class, ['attr' => ['autocomplete' => 'family-name']])
            ->add('companyName', TextType::class, ['label' => 'Company', 'attr' => ['autocomplete' => 'organization']])
            ->add('email', EmailType::class, ['label' => 'Work email', 'attr' => ['autocomplete' => 'email']])
            ->add('password', NewPasswordType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Registration::class]);
    }
}
