<?php

namespace App\Controller\Public;

use App\Repository\ResearcherRepository;
use App\Repository\ServicePackageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class ResearcherController extends AbstractController
{
    /** The same 404 for an unknown, pending or suspended researcher: a visitor cannot tell them apart. */
    #[Route('/researchers/{id}', name: 'app_researcher_show', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    public function show(int $id, ResearcherRepository $researchers, ServicePackageRepository $offers): Response
    {
        $researcher = $researchers->findPublic($id) ?? throw $this->createNotFoundException();

        return $this->render('public/researcher/show.html.twig', [
            'researcher' => $researcher,
            'offers' => $offers->findVisibleByResearcher($researcher),
        ]);
    }
}
