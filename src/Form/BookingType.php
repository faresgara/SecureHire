<?php

namespace App\Form;

use App\Entity\Researcher;
use App\Entity\ServicePackage;
use App\Form\Model\BookingRequest;
use App\Repository\ResearcherRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<BookingRequest> */
final class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('startDate', DateType::class, [
            'label' => 'Start date',
            'input' => 'datetime_immutable',
            'widget' => 'single_text',
            'help' => 'Between '.BookingRequest::MIN_DAYS_AHEAD.' and '.BookingRequest::MAX_DAYS_AHEAD.' days from today.',
        ]);

        $offer = $options['offer'];
        if ($offer instanceof ServicePackage) {
            $builder->add('researcher', EntityType::class, [
                'class' => Researcher::class,
                'label' => 'Preferred researcher',
                // Only these choices are accepted: another researcher's number is refused.
                'query_builder' => static fn (ResearcherRepository $researchers): QueryBuilder => $researchers->createPublicByOfferQueryBuilder($offer),
                'choice_label' => 'publicName',
                'placeholder' => 'No preference',
                'required' => false,
                'help' => 'The researcher may decline. We then find another one.',
            ]);
        }

        $builder
            ->add('scopes', CollectionType::class, [
                'label' => false,
                'entry_type' => TargetType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'error_bubbling' => false,
            ])
            ->add('authorizationAccepted', CheckboxType::class, [
                'label' => 'I am allowed to have these targets tested, and I authorise SecureHire and its researcher to test them.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookingRequest::class,
            // Given when booking: lets the client prefer a researcher.
            'offer' => null,
            // Given when editing: keeping the same date is always accepted.
            'current_start_date' => null,
            'validation_groups' => static function (FormInterface $form): array {
                $current = $form->getConfig()->getOption('current_start_date');
                $unchanged = $current instanceof \DateTimeImmutable && $current == $form->getData()?->startDate;

                return $unchanged ? ['Default'] : ['Default', 'start_date'];
            },
        ]);
        $resolver->setAllowedTypes('offer', ['null', ServicePackage::class]);
        $resolver->setAllowedTypes('current_start_date', ['null', \DateTimeImmutable::class]);
    }
}
