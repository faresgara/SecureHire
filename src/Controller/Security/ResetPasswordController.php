<?php

namespace App\Controller\Security;

use App\Form\EmailRequestType;
use App\Form\ResetPasswordType;
use App\Service\PasswordManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ResetPasswordController extends AbstractController
{
    private const SESSION_KEY = 'reset_password_token';

    #[Route('/forgot-password', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        PasswordManager $passwordManager,
        #[Target('email_request')]
        RateLimiterFactoryInterface $limiter,
    ): Response {
        $form = $this->createForm(EmailRequestType::class)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$limiter->create($request->getClientIp())->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException(3600);
            }
            $passwordManager->requestReset($form->getData()['email']);

            return $this->redirectToRoute('app_check_inbox');
        }

        return $this->render('security/email_request.html.twig', [
            'form' => $form,
            'title' => 'Forgot your password?',
            'text' => 'Enter your address and we will send you a link to choose a new one.',
        ]);
    }

    /** Moves the token from the address bar to the session, so it does not stay in the browser history. */
    #[Route('/reset-password/{token}', name: 'app_reset_password_link', methods: ['GET'])]
    public function open(Request $request, string $token): Response
    {
        $request->getSession()->set(self::SESSION_KEY, $token);

        return $this->redirectToRoute('app_reset_password');
    }

    #[Route('/reset-password', name: 'app_reset_password', methods: ['GET', 'POST'])]
    public function reset(Request $request, PasswordManager $passwordManager): Response
    {
        $session = $request->getSession();
        $token = (string) $session->get(self::SESSION_KEY, '');
        $user = '' === $token ? null : $passwordManager->findUserByToken($token);
        if (null === $user) {
            $session->remove(self::SESSION_KEY);
            $this->addFlash('danger', 'This link is not valid or has expired. Request a new one below.');

            return $this->redirectToRoute('app_forgot_password');
        }

        $form = $this->createForm(ResetPasswordType::class)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $passwordManager->reset($user, $token, $form->getData()['newPassword']);
            $session->remove(self::SESSION_KEY);
            $this->addFlash('success', 'Your password was changed. You can now log in.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password.html.twig', ['form' => $form]);
    }
}
