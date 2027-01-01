<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Tests\AppTestCase;

/** SEC-06 and SEC-07 */
final class LoginTest extends AppTestCase
{
    private const GENERIC_ERROR = 'Invalid credentials.';

    public function testAClientCanLogInAndOut(): void
    {
        $this->createUser();

        $this->login();
        self::assertResponseRedirects('/account');
        $this->assertLoggedIn();

        $this->client->submitForm('Log out');
        $this->assertLoggedIn(false);
    }

    public function testUnknownEmailAndWrongPasswordGiveTheSameAnswer(): void
    {
        $this->createUser();

        self::assertSame(self::GENERIC_ERROR, $this->errorAfterLogin('client@example.com', 'wrong'));
        self::assertSame(self::GENERIC_ERROR, $this->errorAfterLogin('nobody@example.com', 'wrong'));
    }

    public function testUnverifiedAccountIsExplainedOnlyAfterTheRightPassword(): void
    {
        $this->createUser(verified: false);

        self::assertSame(self::GENERIC_ERROR, $this->errorAfterLogin('client@example.com', 'wrong'));
        self::assertStringContainsString('confirm your email', $this->errorAfterLogin('client@example.com', self::PASSWORD));
        $this->assertLoggedIn(false);
    }

    public function testBlockedAccountIsExplainedOnlyAfterTheRightPassword(): void
    {
        $this->createUser(active: false);

        self::assertSame(self::GENERIC_ERROR, $this->errorAfterLogin('client@example.com', 'wrong'));
        self::assertStringContainsString('not active', $this->errorAfterLogin('client@example.com', self::PASSWORD));
        $this->assertLoggedIn(false);
    }

    public function testSixthAttemptIsRefusedEvenWithTheRightPassword(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; ++$i) {
            self::assertSame(self::GENERIC_ERROR, $this->errorAfterLogin('client@example.com', 'wrong'));
        }

        self::assertStringContainsString('Too many failed login attempts', $this->errorAfterLogin('client@example.com', self::PASSWORD));
        $this->assertLoggedIn(false);
    }

    public function testBlockingAUserClosesTheirOpenSession(): void
    {
        $this->createUser();
        $this->login();
        $this->assertLoggedIn();

        $this->findUser('client@example.com')?->setIsActive(false);
        $this->entityManager->flush();

        $this->assertLoggedIn(false);
    }

    public function testChangingARoleClosesTheOpenSession(): void
    {
        $this->createUser(roles: [User::ROLE_ADMIN]);
        $this->login();
        $this->assertLoggedIn();

        $this->findUser('client@example.com')?->setRoles([User::ROLE_CLIENT]);
        $this->entityManager->flush();

        $this->assertLoggedIn(false);
    }

    public function testSessionIdChangesAtLogin(): void
    {
        $this->createUser();
        $this->client->request('GET', '/login');
        $before = $this->client->getRequest()->getSession()->getId();

        $this->client->submitForm('Log in', ['_username' => 'client@example.com', '_password' => self::PASSWORD]);

        self::assertNotSame($before, $this->client->getRequest()->getSession()->getId());
    }

    public function testLoginWithoutCsrfTokenIsRefused(): void
    {
        $this->createUser();

        $this->client->request('POST', '/login', ['_username' => 'client@example.com', '_password' => self::PASSWORD]);

        $this->assertLoggedIn(false);
    }

    public function testLogoutWithoutCsrfTokenIsRefused(): void
    {
        $this->createUser();
        $this->login();

        $this->client->request('POST', '/logout');

        $this->assertLoggedIn();
    }

    public function testSessionContainsNoSecret(): void
    {
        $user = $this->createUser()->setTotpSecret('TOTPSECRET');
        $serialized = serialize($user);

        self::assertStringNotContainsString((string) $user->getPassword(), $serialized);
        self::assertStringNotContainsString('TOTPSECRET', $serialized);
    }

    private function errorAfterLogin(string $email, string $password): string
    {
        $this->login($email, $password);
        $this->client->followRedirect();

        return $this->client->getCrawler()->filter('.alert-danger')->text();
    }
}
