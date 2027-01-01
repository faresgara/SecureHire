<?php

namespace App\Controller\Security;

use App\Form\EmailRequestType;
use App\Repository\UserRepository;
use App\Service\AccountMailer;
use App\Service\EmailVerifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class EmailVerificationController extends AbstractController
{
    /** Opened from an email, so it must be a GET. The signature replaces the CSRF token. */
    #[Route('/verify-email', name: 'app_verify_email', methods: ['GET'])]
    public function verify(Request $request, EmailVerifier $verifier): Response
    {
        if (!$verifier->verify($request)) {
            $this->addFlash('danger', 'This link is not valid or has expired. Request a new one below.');

            return $this->redirectToRoute('app_verify_email_resend');
        }

        $this->addFlash('success', 'Your email address is confirmed. You can now log in.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/verify-email/resend', name: 'app_verify_email_resend', methods: ['GET', 'POST'])]
    public function resend(
        Request $request,
        UserRepository $users,
        AccountMailer $mailer,
        #[Target('email_request')]
        RateLimiterFactoryInterface $limiter,
    ): Response {
        $form = $this->createForm(EmailRequestType::class)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$limiter->create($request->getClientIp())->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException(3600);
            }
            $user = $users->findOneBy(['email' => mb_strtolower($form->getData()['email'])]);
            if (null !== $user && !$user->isVerified()) {
                $mailer->sendVerificationLink($user);
            }

            return $this->redirectToRoute('app_check_inbox');
        }

        return $this->render('security/email_request.html.twig', [
            'form' => $form,
            'title' => 'Get a new confirmation link',
            'text' => 'Enter the address you registered with. The previous link may have expired.',
        ]);
    }
}
