<?php

namespace App\Controller\Public;

use App\Entity\User;
use App\Form\Model\OfferSearch;
use App\Form\OfferSearchType;
use App\Repository\ResearcherRepository;
use App\Repository\ReviewRepository;
use App\Repository\ServicePackageRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offers', methods: ['GET'])]
final class OfferController extends AbstractController
{
    private const OFFERS_PER_PAGE = 9;
    private const REVIEWS_PER_PAGE = 5;

    public function __construct(
        private readonly ServicePackageRepository $offers,
        private readonly PaginatorInterface $paginator,
    ) {
    }

    /** An invalid filter shows a message next to its field and the other filters still apply. */
    #[Route('', name: 'app_offer_index')]
    public function index(Request $request): Response
    {
        $search = new OfferSearch();
        $form = $this->createForm(OfferSearchType::class, $search)->handleRequest($request);

        return $this->render('public/offer/index.html.twig', [
            'form' => $form,
            'search' => $search,
            'offers' => $this->paginator->paginate(
                $this->offers->searchOffers($search),
                max(1, $request->query->getInt('page', 1)),
                self::OFFERS_PER_PAGE,
                // Counting a query that filters on an average needs "wrap-queries". Rows are already unique.
                ['wrap-queries' => true, 'distinct' => false],
            ),
        ]);
    }

    #[Route('/{id}', name: 'app_offer_show', requirements: ['id' => Requirement::POSITIVE_INT])]
    public function show(int $id, Request $request, ResearcherRepository $researchers, ReviewRepository $reviews): Response
    {
        $row = $this->offers->findVisible($id) ?? throw $this->createNotFoundException();

        return $this->render('public/offer/show.html.twig', [
            'offer' => $row['offer'],
            'rating' => $row['rating'],
            'review_count' => $row['reviews'],
            'researchers' => $researchers->findPublicByOffer($row['offer']),
            'reviews' => $this->paginator->paginate(
                $reviews->createPublishedQuery($row['offer']),
                max(1, $request->query->getInt('page', 1)),
                self::REVIEWS_PER_PAGE,
            ),
        ]);
    }

    /** Visitors pass here to log in: Symfony remembers this page and brings them back to the offer. */
    #[Route('/{id}/book', name: 'app_offer_book', requirements: ['id' => Requirement::POSITIVE_INT])]
    #[IsGranted(User::ROLE_CLIENT)]
    public function book(int $id): Response
    {
        return $this->redirectToRoute('app_offer_show', ['id' => $id]);
    }
}
