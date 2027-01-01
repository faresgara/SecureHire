<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use App\Service\PasswordManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Always works on the logged-in user. No identifier in the address means nothing to tamper with. */
#[Route('/account')]
#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    #[Route('', name: 'app_account', methods: ['GET', 'POST'])]
    public function profile(Request $request, #[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProfileType::class, $user, [
            'with_company' => $this->isGranted(User::ROLE_CLIENT),
        ])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Your profile was updated.');

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/profile.html.twig', ['form' => $form]);
    }

    #[Route('/password', name: 'app_account_password', methods: ['GET', 'POST'])]
    public function password(Request $request, #[CurrentUser] User $user, PasswordManager $passwordManager): Response
    {
        $form = $this->createForm(ChangePasswordType::class)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $passwordManager->change($user, $form->getData()['newPassword']);
            $this->addFlash('success', 'Your password was changed. Your other devices were logged out.');

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/password.html.twig', ['form' => $form]);
    }
}
