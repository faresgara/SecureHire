<?php

namespace App\Tests\Security;

use App\Tests\AppTestCase;

final class ResetPasswordTest extends AppTestCase
{
    private const NEW_PASSWORD = 'Another-Good-Sentence-7';

    public function testAUserCanChooseANewPasswordOnce(): void
    {
        $this->createUser();
        $this->request('client@example.com');
        self::assertEmailCount(1);
        $link = $this->linkFromEmail();

        $this->client->request('GET', $link);
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        $this->client->submitForm('Change my password', [
            'reset_password[newPassword][first]' => self::NEW_PASSWORD,
            'reset_password[newPassword][second]' => self::NEW_PASSWORD,
        ]);
        self::assertResponseRedirects('/login');

        $this->login();
        $this->assertLoggedIn(false);
        $this->login(password: self::NEW_PASSWORD);
        $this->assertLoggedIn();

        $this->assertLinkIsRefused($link);
    }

    public function testAnExpiredLinkIsRefused(): void
    {
        $this->createUser();
        $this->request('client@example.com');
        $link = $this->linkFromEmail();

        $this->entityManager->getConnection()->executeStatement('UPDATE reset_password_request SET expires_at = ?', ['2020-01-01 00:00:00']);

        $this->assertLinkIsRefused($link);
    }

    public function testAnInventedLinkIsRefused(): void
    {
        $this->assertLinkIsRefused('/reset-password/'.str_repeat('a', 40));
    }

    public function testThePageDoesNotRevealWhetherAnAccountExists(): void
    {
        $this->createUser('blocked@example.com', active: false);

        foreach (['nobody@example.com', 'blocked@example.com'] as $email) {
            $this->request($email);
            self::assertResponseRedirects('/check-your-inbox');
            self::assertEmailCount(0);
        }
    }

    public function testTheTokenIsStoredHashed(): void
    {
        $this->createUser();
        $this->request('client@example.com');
        $token = basename($this->linkFromEmail());

        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT selector, hashed_token FROM reset_password_request');
        self::assertIsArray($row);
        self::assertStringStartsWith((string) $row['selector'], $token);
        self::assertStringNotContainsString(substr($token, 20), (string) $row['hashed_token']);
    }

    public function testAForgedHostCannotReachTheEmail(): void
    {
        $this->createUser();

        $this->client->request('GET', '/forgot-password', server: ['HTTP_HOST' => 'evil.example']);

        self::assertResponseStatusCodeSame(400);
    }

    private function request(string $email): void
    {
        $this->client->request('GET', '/forgot-password');
        $this->client->submitForm('Send the link', ['email_request[email]' => $email]);
    }

    private function assertLinkIsRefused(string $link): void
    {
        $this->client->request('GET', $link);
        $this->client->followRedirect();
        self::assertResponseRedirects('/forgot-password');
    }
}
