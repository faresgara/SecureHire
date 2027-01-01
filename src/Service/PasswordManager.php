<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final readonly class PasswordManager
{
    public function __construct(
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
        private EntityManagerInterface $entityManager,
        private ResetPasswordHelperInterface $resetHelper,
        private AccountMailer $mailer,
    ) {
    }

    /** Silent when the address is unknown, so the page cannot be used to test addresses. */
    public function requestReset(string $email): void
    {
        $user = $this->users->findOneBy(['email' => mb_strtolower(trim($email))]);
        if (null === $user || !$user->isActive()) {
            return;
        }

        try {
            $token = $this->resetHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface) {
            return; // A link was sent a moment ago.
        }

        $this->mailer->sendPasswordReset($user, $token);
    }

    /** Returns null when the token is unknown, already used or expired. */
    public function findUserByToken(#[\SensitiveParameter] string $token): ?User
    {
        try {
            $user = $this->resetHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface) {
            return null;
        }

        return $user instanceof User && $user->isActive() ? $user : null;
    }

    public function reset(User $user, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $newPassword): void
    {
        $this->resetHelper->removeResetRequest($token);
        // The link arrived in this inbox, which also proves that the address is theirs.
        $user->setIsVerified(true);
        $this->change($user, $newPassword);
    }

    /** Every other open session of this user is closed, see User::isEqualTo(). */
    public function change(User $user, #[\SensitiveParameter] string $newPassword): void
    {
        $user->setPassword($this->hasher->hashPassword($user, $newPassword));
        $this->entityManager->flush();
        $this->mailer->sendPasswordChanged($user);
    }
}
