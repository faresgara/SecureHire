<?php

namespace App\Controller\Public;

use App\Repository\CategoryRepository;
use App\Repository\ServicePackageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(CategoryRepository $categories, ServicePackageRepository $offers): Response
    {
        return $this->render('public/home/index.html.twig', [
            'categories' => $categories->findWithVisibleOffers(),
            'featured' => $offers->findBestRated(3),
        ]);
    }
}
