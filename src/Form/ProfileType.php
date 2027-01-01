<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Email, role and account status are left out: users cannot change them here.
 *
 * @extends AbstractType<User>
 */
final class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['attr' => ['autocomplete' => 'given-name']])
            ->add('lastName', TextType::class, ['attr' => ['autocomplete' => 'family-name']])
            ->add('phone', TelType::class, ['required' => false, 'attr' => ['autocomplete' => 'tel']]);

        if ($options['with_company']) {
            $builder->add('companyName', TextType::class, [
                'label' => 'Company',
                'attr' => ['autocomplete' => 'organization'],
                'constraints' => [new NotBlank()],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class, 'with_company' => false]);
        $resolver->setAllowedTypes('with_company', 'bool');
    }
}
