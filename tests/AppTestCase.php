<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Runs each test in a transaction that is cancelled at the end, so tests never affect each other. */
abstract class AppTestCase extends WebTestCase
{
    protected const PASSWORD = 'Correct-Horse-42-Battery';

    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Same kernel for every request, otherwise the transaction would be lost.
        $this->client->disableReboot();
        self::getContainer()->get('cache.rate_limiter')->clear();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    /** @param list<string> $roles */
    protected function createUser(
        string $email = 'client@example.com',
        array $roles = [User::ROLE_CLIENT],
        bool $verified = true,
        bool $active = true,
    ): User {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Test')
            ->setLastName('User')
            ->setCompanyName('Test Company')
            ->setRoles($roles)
            ->setIsVerified($verified)
            ->setIsActive($active);
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    protected function findUser(string $email): ?User
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    protected function login(string $email = 'client@example.com', string $password = self::PASSWORD): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Log in', ['_username' => $email, '_password' => $password]);
    }

    protected function assertLoggedIn(bool $expected = true): void
    {
        $this->client->request('GET', '/account');
        $expected ? self::assertResponseIsSuccessful() : self::assertResponseRedirects('/login');
    }

    /** The first link of the last email, without the host. */
    protected function linkFromEmail(): string
    {
        $email = self::getMailerMessage();
        self::assertInstanceOf(\Symfony\Bridge\Twig\Mime\TemplatedEmail::class, $email);
        self::assertSame(1, preg_match('/href="([^"]+)"/', (string) $email->getHtmlBody(), $matches));
        $url = parse_url(html_entity_decode($matches[1]));
        self::assertIsArray($url);

        return ($url['path'] ?? '').(isset($url['query']) ? '?'.$url['query'] : '');
    }
}
