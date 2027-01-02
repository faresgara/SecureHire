<?php

namespace App\Controller\Client;

use App\Controller\ChecksCsrfToken;
use App\Entity\Scope;
use App\Entity\User;
use App\Form\BookingType;
use App\Form\Model\BookingRequest;
use App\Repository\ServicePackageRepository;
use App\Service\BookingService;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cart')]
#[IsGranted(User::ROLE_CLIENT)]
final class CartController extends AbstractController
{
    use ChecksCsrfToken;

    private const LINE_ID = '[0-9a-f]{8}';

    public function __construct(private readonly CartService $cart)
    {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('client/cart/index.html.twig', [
            'changes' => $this->cart->acknowledgeChanges(),
            'lines' => $this->cart->lines(),
        ]);
    }

    #[Route('/add/{id}', name: 'app_cart_add', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    public function add(int $id, Request $request, ServicePackageRepository $offers): Response
    {
        $this->denyUnlessCsrfTokenIsValid('cart', $request);
        $offer = $offers->findVisibleByIds([$id])[$id] ?? throw $this->createNotFoundException();

        $lineId = $this->cart->add($offer);
        if (null === $lineId) {
            $this->addFlash('danger', sprintf('Your cart is full: %d audits at most. Book these first.', CartService::MAX_LINES));

            return $this->redirectToRoute('app_cart');
        }
        $this->addFlash('success', 'The audit is in your cart. Now tell us what to test.');

        return $this->redirectToRoute('app_cart_line', ['lineId' => $lineId]);
    }

    #[Route('/{lineId}', name: 'app_cart_line', requirements: ['lineId' => self::LINE_ID], methods: ['GET', 'POST'])]
    public function line(string $lineId, Request $request): Response
    {
        $line = $this->cart->find($lineId) ?? throw $this->createNotFoundException();
        $details = $line->details ?? new BookingRequest();
        if ([] === $details->scopes) {
            $details->scopes = [new Scope()];
        }

        $form = $this->createForm(BookingType::class, $details, ['offer' => $line->offer])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->cart->saveDetails($lineId, $details);
            $this->addFlash('success', 'The details are saved.');

            return $this->redirectToRoute('app_cart');
        }

        return $this->render('client/cart/line.html.twig', ['form' => $form, 'line' => $line]);
    }

    #[Route('/{lineId}/remove', name: 'app_cart_remove', requirements: ['lineId' => self::LINE_ID], methods: ['POST'])]
    public function remove(string $lineId, Request $request): Response
    {
        $this->denyUnlessCsrfTokenIsValid('cart', $request);
        $this->cart->remove($lineId);

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        $this->denyUnlessCsrfTokenIsValid('cart', $request);
        $this->cart->clear();

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/book', name: 'app_cart_book', methods: ['POST'])]
    public function book(Request $request, BookingService $booking, #[CurrentUser] User $user): Response
    {
        $this->denyUnlessCsrfTokenIsValid('cart', $request);

        $changes = $this->cart->acknowledgeChanges();
        foreach ($changes as $change) {
            $this->addFlash('warning', $change);
        }
        $lines = $this->cart->lines();
        $isComplete = [] !== $lines && [] === array_filter($lines, static fn ($line): bool => !$line->isReady);
        if (!$isComplete) {
            $this->addFlash('danger', 'Complete the details of each audit before booking.');
        }
        if ([] !== $changes || !$isComplete) {
            return $this->redirectToRoute('app_cart');
        }

        $booking->book($user, $lines);
        $this->cart->clear();
        $this->addFlash('success', 1 === \count($lines) ? 'Your mission is booked.' : sprintf('Your %d missions are booked.', \count($lines)));

        return $this->redirectToRoute('app_mission_index');
    }
}
