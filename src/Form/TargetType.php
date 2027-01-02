<?php

namespace App\Form;

use App\Entity\Scope;
use App\Enum\ScopeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<Scope> */
final class TargetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'class' => ScopeType::class,
                'choice_label' => static fn (ScopeType $type): string => $type->label(),
            ])
            ->add('value', TextType::class, ['label' => 'Target', 'attr' => ['maxlength' => 255]])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes for the researcher (optional)',
                'required' => false,
                'attr' => ['rows' => 2, 'maxlength' => 2000],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Scope::class]);
    }
}
