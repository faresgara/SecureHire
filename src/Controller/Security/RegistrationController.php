<?php

namespace App\Controller\Security;

use App\Form\Model\Registration;
use App\Form\RegistrationType;
use App\Service\RegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        RegistrationService $registrationService,
        #[Target('registration')]
        RateLimiterFactoryInterface $limiter,
    ): Response {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_account');
        }

        $registration = new Registration();
        $form = $this->createForm(RegistrationType::class, $registration)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$limiter->create($request->getClientIp())->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException(3600);
            }
            $registrationService->register($registration);

            return $this->redirectToRoute('app_check_inbox');
        }

        return $this->render('security/register.html.twig', ['form' => $form]);
    }

    /** One page for registration, verification and reset: it never says whether an account exists. */
    #[Route('/check-your-inbox', name: 'app_check_inbox', methods: ['GET'])]
    public function checkInbox(): Response
    {
        return $this->render('security/check_inbox.html.twig');
    }
}
