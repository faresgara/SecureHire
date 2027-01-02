<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\ServicePackage;
use App\Service\FileStorage;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<ServicePackage> */
final class OfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choose a category',
            ])
            ->add('description', TextareaType::class, ['attr' => ['rows' => 6]])
            // Text, not a number field: the exact digits reach the database without rounding.
            ->add('price', TextType::class, [
                'label' => 'Price (TND)',
                'help' => 'For example 1500 or 1500.500',
                'attr' => ['inputmode' => 'decimal'],
            ])
            ->add('durationDays', IntegerType::class, ['label' => 'Duration (days)', 'attr' => ['min' => 1, 'max' => 365]])
            ->add('isActive', CheckboxType::class, ['label' => 'Visible to clients', 'required' => false])
            ->addEventListener(FormEvents::PRE_SET_DATA, $this->addFileFields(...));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ServicePackage::class]);
    }

    /** Both files are mandatory for a new offer. When editing, an empty field keeps the current file. */
    private function addFileFields(PreSetDataEvent $event): void
    {
        $offer = $event->getData();
        $isNew = !$offer instanceof ServicePackage || null === $offer->getId();

        $imageRules = [new Assert\Image(
            maxSize: FileStorage::IMAGE_MAX_BYTES,
            mimeTypes: FileStorage::IMAGE_MIME_TYPES,
            maxWidth: FileStorage::IMAGE_MAX_SIDE,
            maxHeight: FileStorage::IMAGE_MAX_SIDE,
            detectCorrupted: true,
            mimeTypesMessage: 'This file is not a JPEG, PNG or WebP image.',
        )];
        $brochureRules = [new Assert\File(
            maxSize: FileStorage::PDF_MAX_BYTES,
            extensions: ['pdf' => 'application/pdf'],
            mimeTypesMessage: 'This file is not a PDF document.',
            extensionsMessage: 'This file is not a PDF document.',
        )];
        if ($isNew) {
            $imageRules[] = new Assert\NotNull(message: 'Please add a cover image.');
            $brochureRules[] = new Assert\NotNull(message: 'Please add a brochure.');
        }

        $event->getForm()
            ->add('imageFile', FileType::class, [
                'label' => $isNew ? 'Cover image' : 'New cover image',
                'help' => 'JPEG, PNG or WebP, 2 MB at most.',
                'mapped' => false,
                'required' => $isNew,
                'attr' => ['accept' => implode(',', FileStorage::IMAGE_MIME_TYPES)],
                'constraints' => $imageRules,
            ])
            ->add('brochureFile', FileType::class, [
                'label' => $isNew ? 'Brochure' : 'New brochure',
                'help' => 'PDF, 10 MB at most.',
                'mapped' => false,
                'required' => $isNew,
                'attr' => ['accept' => 'application/pdf'],
                'constraints' => $brochureRules,
            ]);
    }
}
