<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RegistrationTest extends AppTestCase
{
    public function testFullJourneyFromRegistrationToLogin(): void
    {
        $this->register('new@example.com');
        self::assertResponseRedirects('/check-your-inbox');
        self::assertEmailCount(1);
        $link = $this->linkFromEmail();

        $user = $this->findUser('new@example.com');
        self::assertNotNull($user);
        self::assertSame([User::ROLE_CLIENT, 'ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isVerified());
        self::assertNotSame(self::PASSWORD, $user->getPassword());

        $this->login('new@example.com');
        $this->assertLoggedIn(false);

        $this->client->request('GET', $link);
        self::assertResponseRedirects('/login');
        $this->login('new@example.com');
        $this->assertLoggedIn();
    }

    public function testAVisitorCannotChooseTheirRole(): void
    {
        $this->client->request('GET', '/register');
        $form = $this->client->getCrawler()->selectButton('Create an account')->form($this->fields('hacker@example.com'));
        $values = $form->getPhpValues();
        $values['registration']['roles'] = [User::ROLE_ADMIN];
        $values['registration']['isVerified'] = '1';

        $this->client->request('POST', '/register', $values);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findUser('hacker@example.com'));
    }

    public function testAnExistingAddressGetsTheSameAnswerAndOnlyItsOwnerIsTold(): void
    {
        $hash = $this->createUser('taken@example.com')->getPassword();

        $this->register('taken@example.com');

        self::assertResponseRedirects('/check-your-inbox');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailSubjectContains($email, 'already have');
        self::assertSame($hash, $this->findUser('taken@example.com')?->getPassword());
    }

    public function testASecondRegistrationCancelsThePendingOne(): void
    {
        $this->register('victim@example.com', 'Attacker-Knows-This-1');
        $attackerLink = $this->linkFromEmail();

        $this->register('victim@example.com');
        $ownerLink = $this->linkFromEmail();

        $this->client->request('GET', $attackerLink);
        self::assertFalse($this->findUser('victim@example.com')?->isVerified());

        $this->client->request('GET', $ownerLink);
        $this->login('victim@example.com', 'Attacker-Knows-This-1');
        $this->assertLoggedIn(false);
        $this->login('victim@example.com');
        $this->assertLoggedIn();
    }

    public function testAModifiedVerificationLinkIsRefused(): void
    {
        $other = $this->createUser('other@example.com', verified: false);
        $this->register('new@example.com');
        $link = $this->linkFromEmail();

        $this->client->request('GET', (string) preg_replace('/id=\d+/', 'id='.$other->getId(), $link));

        self::assertResponseRedirects('/verify-email/resend');
        self::assertFalse($this->findUser('other@example.com')?->isVerified());
    }

    #[DataProvider('provideWeakPasswords')]
    public function testWeakPasswordsAreRefused(string $password): void
    {
        $this->register('weak@example.com', $password);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findUser('weak@example.com'));
    }

    /** @return iterable<string, array{string}> */
    public static function provideWeakPasswords(): iterable
    {
        yield 'too short' => ['Ab1!xyz'];
        yield 'repeated characters' => ['aaaaaaaaaaaa'];
    }

    public function testRegistrationWithoutCsrfTokenIsRefused(): void
    {
        $this->client->request('POST', '/register', ['registration' => [
            'firstName' => 'A', 'lastName' => 'B', 'companyName' => 'C', 'email' => 'csrf@example.com',
            'password' => ['first' => self::PASSWORD, 'second' => self::PASSWORD],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->findUser('csrf@example.com'));
    }

    public function testMassRegistrationIsLimited(): void
    {
        for ($i = 0; $i < 10; ++$i) {
            $this->register("bulk$i@example.com");
            self::assertResponseRedirects('/check-your-inbox');
        }

        $this->register('bulk10@example.com');
        self::assertResponseStatusCodeSame(429);
    }

    private function register(string $email, string $password = self::PASSWORD): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Create an account', $this->fields($email, $password));
    }

    /** @return array<string, string> */
    private function fields(string $email, string $password = self::PASSWORD): array
    {
        return [
            'registration[firstName]' => 'New',
            'registration[lastName]' => 'Client',
            'registration[companyName]' => 'New Company',
            'registration[email]' => $email,
            'registration[password][first]' => $password,
            'registration[password][second]' => $password,
        ];
    }
}
