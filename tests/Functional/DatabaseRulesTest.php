<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Engagement;
use App\Entity\Review;
use App\Entity\ServicePackage;
use App\Entity\User;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** The database must refuse bad data by itself, even if the PHP validation is skipped. */
final class DatabaseRulesTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testTwoAccountsCannotShareAnEmail(): void
    {
        $this->entityManager->persist($this->user('same@example.com'));
        $this->entityManager->persist($this->user('SAME@example.com'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testAMissionCannotHaveTwoReviews(): void
    {
        $engagement = $this->engagement();
        $this->entityManager->persist((new Review($engagement))->setRating(5)->setComment('First'));
        $this->entityManager->persist((new Review($engagement))->setRating(1)->setComment('Second'));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testACategoryWithOffersCannotBeDeleted(): void
    {
        $category = $this->engagement()->getPackage()->getCategory();
        $this->entityManager->flush();
        self::assertNotNull($category);

        $this->expectException(ForeignKeyConstraintViolationException::class);
        $this->entityManager->remove($category);
        $this->entityManager->flush();
    }

    public function testTooLongTextIsRefusedInsteadOfTruncated(): void
    {
        $this->entityManager->persist((new Category())->setName(str_repeat('a', 101))->setSlug('too-long'));

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('Data too long');
        $this->entityManager->flush();
    }

    private function user(string $email): User
    {
        return (new User())->setEmail($email)->setPassword('hash')->setFirstName('Test')->setLastName('User');
    }

    private function engagement(): Engagement
    {
        $category = (new Category())->setName('Test')->setSlug('test-category');
        $package = (new ServicePackage())
            ->setCategory($category)
            ->setTitle('Test offer')
            ->setDescription('Test')
            ->setPrice('100.000')
            ->setDurationDays(2)
            ->setImageFilename('a.jpg')
            ->setBrochureFilename('a.pdf');
        $client = $this->user('client@example.com');
        $engagement = new Engagement($client, $package, new \DateTimeImmutable());

        foreach ([$category, $package, $client, $engagement] as $entity) {
            $this->entityManager->persist($entity);
        }

        return $engagement;
    }
}
