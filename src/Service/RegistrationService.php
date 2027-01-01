<?php

namespace App\Service;

use App\Entity\User;
use App\Form\Model\Registration;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class RegistrationService
{
    public function __construct(
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
        private EntityManagerInterface $entityManager,
        private AccountMailer $mailer,
    ) {
    }

    /**
     * Returns nothing on purpose: the visitor must get the same answer whether the address was
     * already registered or not. Only the owner of the inbox learns the truth.
     */
    public function register(Registration $data): void
    {
        $existing = $this->users->findOneBy(['email' => mb_strtolower(trim((string) $data->email))]);
        // Hashed in every case, so the response time does not give the answer away either.
        $user = $existing ?? new User();
        $hash = $this->hasher->hashPassword($user, (string) $data->password);

        if ($existing?->isVerified()) {
            $this->mailer->sendAlreadyRegistered($existing);

            return;
        }

        // A pending registration is replaced. Otherwise, someone could register another person's
        // address first, wait for them to confirm it, and keep a working password.
        $user
            ->setEmail($data->email)
            ->setFirstName($data->firstName)
            ->setLastName($data->lastName)
            ->setCompanyName($data->companyName)
            ->setPassword($hash);
        if (null === $existing) {
            $user->setRoles([User::ROLE_CLIENT]);
            $this->entityManager->persist($user);
        }

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // The same form was sent twice at the same moment: the other request did the work.
            return;
        }

        $this->mailer->sendVerificationLink($user);
    }
}
