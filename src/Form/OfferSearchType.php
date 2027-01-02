<?php

namespace App\Form;

use App\Entity\Category;
use App\Enum\OfferSort;
use App\Form\Model\OfferSearch;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<OfferSearch> */
final class OfferSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('keyword', SearchType::class, ['required' => false, 'attr' => ['maxlength' => 100]])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'choice_value' => 'slug',
                'placeholder' => 'All categories',
                'required' => false,
            ])
            ->add('maxPrice', IntegerType::class, [
                'label' => 'Maximum price (TND)',
                'required' => false,
                'attr' => ['min' => 1],
                'invalid_message' => 'Please enter a whole number.',
            ])
            ->add('maxDays', ChoiceType::class, [
                'label' => 'Duration',
                'choices' => ['3 days at most' => 3, '5 days at most' => 5, '10 days at most' => 10],
                'placeholder' => 'Any duration',
                'required' => false,
            ])
            ->add('minRating', ChoiceType::class, [
                'label' => 'Average rating',
                'choices' => ['3 and above' => 3, '4 and above' => 4, '5 only' => 5],
                'placeholder' => 'Any rating',
                'required' => false,
            ])
            ->add('sort', EnumType::class, [
                'class' => OfferSort::class,
                'label' => 'Sort by',
                'choice_label' => static fn (OfferSort $sort): string => $sort->label(),
                'placeholder' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OfferSearch::class,
            'method' => 'GET',
            // A search changes nothing, so it needs no CSRF token and its address can be shared.
            'csrf_protection' => false,
            // The page number travels in the same address.
            'allow_extra_fields' => true,
        ]);
    }

    /** Short names in the address: ?keyword=web instead of ?offer_search[keyword]=web */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
