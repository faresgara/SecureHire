<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\AppTestCase;

final class AccountTest extends AppTestCase
{
    public function testAClientUpdatesTheirProfile(): void
    {
        $this->createUser();
        $this->login();
        $this->client->request('GET', '/account');

        $this->client->submitForm('Save changes', ['profile[companyName]' => 'Renamed Company', 'profile[phone]' => '+216 71 000 000']);

        self::assertResponseRedirects('/account');
        self::assertSame('Renamed Company', $this->findUser('client@example.com')?->getCompanyName());
    }

    public function testProfileRefusesFieldsItDoesNotShow(): void
    {
        $this->createUser();
        $this->login();
        $this->client->request('GET', '/account');
        $values = $this->client->getCrawler()->selectButton('Save changes')->form()->getPhpValues();
        $values['profile']['roles'] = [User::ROLE_ADMIN];
        $values['profile']['email'] = 'other@example.com';

        $this->client->request('POST', '/account', $values);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([User::ROLE_CLIENT, 'ROLE_USER'], $this->findUser('client@example.com')?->getRoles());
    }

    public function testAScriptInTheProfileIsDisplayedAsText(): void
    {
        $this->createUser();
        $this->login();
        $this->client->request('GET', '/account');
        $this->client->submitForm('Save changes', ['profile[companyName]' => '"><script>alert(1)</script>']);

        $this->client->followRedirect();

        self::assertStringNotContainsString('<script>alert(1)', (string) $this->client->getResponse()->getContent());
    }

    public function testChangingThePasswordRequiresTheCurrentOne(): void
    {
        $this->createUser();
        $this->login();

        $this->changePassword('wrong');
        self::assertResponseStatusCodeSame(422);

        $this->changePassword(self::PASSWORD);
        self::assertResponseRedirects('/account');
        self::assertEmailCount(1);
        $this->assertLoggedIn();
    }

    private function changePassword(string $current): void
    {
        $this->client->request('GET', '/account/password');
        $this->client->submitForm('Change my password', [
            'change_password[currentPassword]' => $current,
            'change_password[newPassword][first]' => 'Another-Good-Sentence-7',
            'change_password[newPassword][second]' => 'Another-Good-Sentence-7',
        ]);
    }
}
