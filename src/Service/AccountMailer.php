<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;

/** Every email about an account. Requested emails are limited per recipient, so nobody can flood an inbox. */
final readonly class AccountMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private EmailVerifier $emailVerifier,
        #[Target('email_recipient')]
        private RateLimiterFactoryInterface $recipientLimiter,
    ) {
    }

    public function sendVerificationLink(User $user): void
    {
        $this->sendIfAllowed($user, 'Confirm your email address', 'emails/verify_email.html.twig', [
            'url' => $this->emailVerifier->createLink($user),
        ]);
    }

    public function sendAlreadyRegistered(User $user): void
    {
        $this->sendIfAllowed($user, 'You already have a SecureHire account', 'emails/already_registered.html.twig');
    }

    public function sendPasswordReset(User $user, ResetPasswordToken $token): void
    {
        $this->sendIfAllowed($user, 'Reset your password', 'emails/reset_password.html.twig', ['token' => $token->getToken()]);
    }

    /** A security notice: always sent, so an attacker cannot use up the limit to hide a change. */
    public function sendPasswordChanged(User $user): void
    {
        $this->send($user, 'Your password was changed', 'emails/password_changed.html.twig');
    }

    /** @param array<string, mixed> $context */
    private function sendIfAllowed(User $user, string $subject, string $template, array $context = []): void
    {
        if ($this->recipientLimiter->create($user->getUserIdentifier())->consume()->isAccepted()) {
            $this->send($user, $subject, $template, $context);
        }
    }

    /** @param array<string, mixed> $context */
    private function send(User $user, string $subject, string $template, array $context = []): void
    {
        $this->mailer->send((new TemplatedEmail())
            ->to(new Address($user->getUserIdentifier(), $user->getFullName()))
            ->subject($subject)
            ->htmlTemplate($template)
            ->context(['name' => $user->getFirstName(), ...$context]));
    }
}
