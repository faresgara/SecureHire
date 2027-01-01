<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Finding;
use App\Entity\Review;
use App\Entity\ServicePackage;
use App\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class EntityValidationTest extends KernelTestCase
{
    /** @param class-string $class */
    #[DataProvider('provideValues')]
    public function testPropertyRules(string $class, string $property, mixed $value, bool $valid): void
    {
        $violations = self::getContainer()->get(ValidatorInterface::class)->validatePropertyValue($class, $property, $value);

        self::assertSame($valid, 0 === \count($violations), (string) $violations);
    }

    /** @return iterable<string, array{class-string, string, mixed, bool}> */
    public static function provideValues(): iterable
    {
        yield 'valid email' => [User::class, 'email', 'client@example.com', true];
        yield 'invalid email' => [User::class, 'email', 'not-an-email', false];
        yield 'phone with a script' => [User::class, 'phone', '<script>', false];
        yield 'valid slug' => [Category::class, 'slug', 'social-engineering', true];
        yield 'slug with a path' => [Category::class, 'slug', '../admin', false];
        yield 'valid price' => [ServicePackage::class, 'price', '1450.500', true];
        yield 'free offer' => [ServicePackage::class, 'price', '0', false];
        yield 'negative price' => [ServicePackage::class, 'price', '-10', false];
        yield 'price with four decimals' => [ServicePackage::class, 'price', '10.1234', false];
        yield 'zero-day offer' => [ServicePackage::class, 'durationDays', 0, false];
        yield 'highest rating' => [Review::class, 'rating', 5, true];
        yield 'rating too high' => [Review::class, 'rating', 6, false];
        yield 'rating too low' => [Review::class, 'rating', 0, false];
        yield 'highest CVSS score' => [Finding::class, 'cvssScore', '10.0', true];
        yield 'CVSS score too high' => [Finding::class, 'cvssScore', '10.1', false];
    }
}
