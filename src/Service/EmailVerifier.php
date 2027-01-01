<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final readonly class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $helper,
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function createLink(User $user): string
    {
        $id = (string) $user->getId();

        return $this->helper->generateSignature('app_verify_email', $id, $this->signedIdentity($user), ['id' => $id])->getSignedUrl();
    }

    /** Returns false when the link is unknown, modified or expired. */
    public function verify(Request $request): bool
    {
        $user = $this->users->find($request->query->getInt('id'));
        if (null === $user) {
            return false;
        }

        try {
            $this->helper->validateEmailConfirmationFromRequest($request, (string) $user->getId(), $this->signedIdentity($user));
        } catch (VerifyEmailExceptionInterface) {
            return false;
        }

        $user->setIsVerified(true);
        $this->entityManager->flush();

        return true;
    }

    /** The password is part of the signature, so replacing a pending registration cancels its older links. */
    private function signedIdentity(User $user): string
    {
        return $user->getUserIdentifier().'|'.$user->getPassword();
    }
}
