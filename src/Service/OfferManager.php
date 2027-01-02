<?php

namespace App\Service;

use App\Entity\ServicePackage;
use App\Enum\StorageFolder;
use App\Repository\EngagementRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\File;

/** Keeps the offers in the database and their files on the disk consistent. */
final readonly class OfferManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EngagementRepository $engagements,
        private FileStorage $storage,
    ) {
    }

    /** New files replace the previous ones. Null keeps the current file. */
    public function save(ServicePackage $offer, ?File $image, ?File $brochure): void
    {
        $created = [];
        $replaced = [];

        try {
            if (null !== $image) {
                $replaced[] = [StorageFolder::Covers, $offer->getImageFilename()];
                $offer->setImageFilename($this->storage->storeImage($image, StorageFolder::Covers)->filename);
                $created[] = [StorageFolder::Covers, $offer->getImageFilename()];
            }
            if (null !== $brochure) {
                $replaced[] = [StorageFolder::Brochures, $offer->getBrochureFilename()];
                $offer->setBrochureFilename($this->storage->storePdf($brochure, StorageFolder::Brochures)->filename);
                $created[] = [StorageFolder::Brochures, $offer->getBrochureFilename()];
            }
            $this->entityManager->persist($offer);
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $this->deleteFiles($created);

            throw $exception;
        }

        // Only once the database points to the new files.
        $this->deleteFiles($replaced);
    }

    /** Returns false when the offer has missions: it can only be deactivated. */
    public function delete(ServicePackage $offer): bool
    {
        if ($this->engagements->count(['package' => $offer]) > 0) {
            return false;
        }

        $files = [
            [StorageFolder::Covers, $offer->getImageFilename()],
            [StorageFolder::Brochures, $offer->getBrochureFilename()],
        ];
        try {
            $this->entityManager->remove($offer);
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException) {
            return false; // Booked between the check and the deletion.
        }
        $this->deleteFiles($files);

        return true;
    }

    /** @param list<array{StorageFolder, ?string}> $files */
    private function deleteFiles(array $files): void
    {
        foreach ($files as [$folder, $filename]) {
            if (null !== $filename) {
                $this->storage->delete($folder, $filename);
            }
        }
    }
}
