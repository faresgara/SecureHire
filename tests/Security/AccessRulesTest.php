<?php

namespace App\Tests\Security;

use App\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/** Each area is closed in security.yaml before its first page even exists. */
final class AccessRulesTest extends KernelTestCase
{
    /** @param list<string>|null $roles */
    #[DataProvider('provideAreas')]
    public function testAreaRequiresItsRole(string $path, ?array $roles): void
    {
        $accessMap = self::getContainer()->get('security.access_map');

        self::assertSame($roles, $accessMap->getPatterns(Request::create($path))[0]);
    }

    /** @return iterable<string, array{string, list<string>|null}> */
    public static function provideAreas(): iterable
    {
        yield 'admin home' => ['/admin', [User::ROLE_ADMIN]];
        yield 'admin page' => ['/admin/offers/1', [User::ROLE_ADMIN]];
        yield 'researcher space' => ['/researcher/missions', [User::ROLE_RESEARCHER]];
        yield 'public researcher profile' => ['/researchers/1', null];
        yield 'cart' => ['/cart', [User::ROLE_CLIENT]];
        yield 'mission' => ['/missions/1', [User::ROLE_CLIENT]];
        yield 'account' => ['/account/password', ['ROLE_USER']];
        yield 'home' => ['/', null];
    }
}
