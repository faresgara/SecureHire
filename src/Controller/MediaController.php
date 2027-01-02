<?php

namespace App\Controller;

use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\StorageFolder;
use App\Exception\InvalidFileException;
use App\Service\FileStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\String\Slugger\SluggerInterface;

/** The only way out for uploaded files. Each method checks who is asking before sending anything. */
#[Route('/media', methods: ['GET'])]
final class MediaController extends AbstractController
{
    public function __construct(private readonly FileStorage $storage)
    {
    }

    #[Route('/covers/{id}', name: 'app_media_cover', requirements: ['id' => Requirement::POSITIVE_INT])]
    public function cover(ServicePackage $offer, Request $request): BinaryFileResponse
    {
        $this->hideInactiveOffer($offer);
        $response = $this->file($this->find(StorageFolder::Covers, $offer->getImageFilename()), 'cover.jpg', ResponseHeaderBag::DISPOSITION_INLINE);
        $response->headers->set('Content-Type', 'image/jpeg');
        // The browser keeps the image, but asks each time whether it changed.
        $response->setAutoEtag();
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }

    /** Downloaded, never displayed in the page: a PDF can contain scripts. */
    #[Route('/brochures/{id}', name: 'app_media_brochure', requirements: ['id' => Requirement::POSITIVE_INT])]
    public function brochure(ServicePackage $offer, SluggerInterface $slugger): BinaryFileResponse
    {
        $this->hideInactiveOffer($offer);
        $name = $slugger->slug((string) $offer->getTitle())->lower()->append('-brochure.pdf')->toString();
        $response = $this->file($this->find(StorageFolder::Brochures, $offer->getBrochureFilename()), $name);
        $response->headers->set('Content-Type', 'application/pdf');

        return $response;
    }

    /** 404 rather than 403: a visitor must not learn that the offer exists. */
    private function hideInactiveOffer(ServicePackage $offer): void
    {
        if (!$offer->isActive() && !$this->isGranted(User::ROLE_ADMIN)) {
            throw $this->createNotFoundException();
        }
    }

    private function find(StorageFolder $folder, ?string $filename): string
    {
        try {
            return $this->storage->path($folder, (string) $filename);
        } catch (InvalidFileException) {
            throw $this->createNotFoundException();
        }
    }
}
