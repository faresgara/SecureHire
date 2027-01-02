<?php

namespace App\Controller\Admin;

use App\Controller\ChecksCsrfToken;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Form\OfferType;
use App\Repository\CategoryRepository;
use App\Repository\ServicePackageRepository;
use App\Service\OfferManager;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/offers')]
#[IsGranted(User::ROLE_ADMIN)]
final class OfferController extends AbstractController
{
    use ChecksCsrfToken;

    public function __construct(private readonly OfferManager $offerManager)
    {
    }

    #[Route('', name: 'admin_offer_index', methods: ['GET'])]
    public function index(
        Request $request,
        ServicePackageRepository $offers,
        CategoryRepository $categories,
        PaginatorInterface $paginator,
    ): Response {
        $search = trim($request->query->getString('q'));
        $categoryId = $request->query->getInt('category');
        $active = match ($request->query->getString('status')) {
            'active' => true,
            'inactive' => false,
            default => null,
        };

        return $this->render('admin/offer/index.html.twig', [
            'offers' => $paginator->paginate(
                $offers->createAdminListQuery($search, $categoryId, $active),
                max(1, $request->query->getInt('page', 1)),
            ),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'search' => $search,
            'category_id' => $categoryId,
            'active' => $active,
        ]);
    }

    #[Route('/new', name: 'admin_offer_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->handleForm(new ServicePackage(), $request, 'The offer was created.');
    }

    #[Route('/{id}/edit', name: 'admin_offer_edit', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function edit(ServicePackage $offer, Request $request): Response
    {
        return $this->handleForm($offer, $request, 'The offer was updated.');
    }

    #[Route('/{id}/toggle', name: 'admin_offer_toggle', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    public function toggle(ServicePackage $offer, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessCsrfTokenIsValid('offer_toggle', $request);

        $offer->setIsActive(!$offer->isActive());
        $entityManager->flush();
        $this->addFlash('success', $offer->isActive() ? 'The offer is now visible to clients.' : 'The offer is now hidden from clients.');

        return $this->redirectToRoute('admin_offer_index');
    }

    #[Route('/{id}/delete', name: 'admin_offer_delete', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    public function delete(ServicePackage $offer, Request $request): Response
    {
        $this->denyUnlessCsrfTokenIsValid('offer_delete', $request);

        $this->offerManager->delete($offer)
            ? $this->addFlash('success', 'The offer was deleted.')
            : $this->addFlash('danger', 'This offer has missions, so it cannot be deleted. Deactivate it instead.');

        return $this->redirectToRoute('admin_offer_index');
    }

    private function handleForm(ServicePackage $offer, Request $request, string $message): Response
    {
        $form = $this->createForm(OfferType::class, $offer)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->offerManager->save($offer, $form->get('imageFile')->getData(), $form->get('brochureFile')->getData());
            $this->addFlash('success', $message);

            return $this->redirectToRoute('admin_offer_index');
        }

        return $this->render('admin/offer/form.html.twig', ['form' => $form, 'offer' => $offer]);
    }
}
