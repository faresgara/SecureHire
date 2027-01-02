<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\ServicePackageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::ROLE_ADMIN)]
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(ServicePackageRepository $offers, CategoryRepository $categories): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'active_offers' => $offers->count(['isActive' => true]),
            'inactive_offers' => $offers->count(['isActive' => false]),
            'categories' => $categories->count(),
        ]);
    }
}
