<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Engagement;
use App\Entity\Researcher;
use App\Entity\Review;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\ResearcherStatus;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** CL-03, CL-04 and SEC-02 */
final class CatalogueTest extends AppTestCase
{
    /** @param list<string> $expected */
    #[DataProvider('provideSearches')]
    public function testFiltersAndSorting(string $query, array $expected): void
    {
        $web = $this->createCategory('web');
        $cloud = $this->createCategory('cloud');
        $this->review($this->createOffer('Portal audit', $web, '4500.000', 10), 5);
        $this->review($this->createOffer('Shop audit', $web, '1450.500', 3), 3);
        $this->createOffer('Cloud review 100%', $cloud, '3600.000', 5);
        $this->createOffer('Hidden audit', $web, '100.000', 1, active: false);

        $this->client->request('GET', '/offers?'.$query);

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $this->titles());
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function provideSearches(): iterable
    {
        yield 'everything visible' => ['', ['Cloud review 100%', 'Portal audit', 'Shop audit']];
        yield 'empty form' => ['keyword=&category=&maxPrice=&maxDays=&minRating=&sort=title', ['Cloud review 100%', 'Portal audit', 'Shop audit']];
        yield 'keyword' => ['keyword=audit', ['Portal audit', 'Shop audit']];
        yield 'wildcard is an ordinary character' => ['keyword=%25', ['Cloud review 100%']];
        yield 'category' => ['category=cloud', ['Cloud review 100%']];
        yield 'price, to the last digit' => ['maxPrice=1450', []];
        yield 'duration' => ['maxDays=5', ['Cloud review 100%', 'Shop audit']];
        yield 'rating' => ['minRating=4', ['Portal audit']];
        yield 'combined' => ['keyword=audit&category=web&maxPrice=2000&maxDays=3&minRating=3', ['Shop audit']];
        yield 'combined without result' => ['category=web&maxPrice=2000&minRating=4', []];
        yield 'cheapest first' => ['sort=price-asc', ['Shop audit', 'Cloud review 100%', 'Portal audit']];
        yield 'best rated first' => ['sort=rating', ['Portal audit', 'Shop audit', 'Cloud review 100%']];
    }

    public function testAnInjectionInTheKeywordFindsNothing(): void
    {
        $this->createOffer();

        foreach (["' OR 1=1 --", "') OR 1=1 #", "%' UNION SELECT password FROM users --"] as $attack) {
            $this->client->request('GET', '/offers', ['keyword' => $attack]);
            self::assertResponseIsSuccessful();
            self::assertSame([], $this->titles());
            self::assertSelectorTextContains('.empty-state', 'No audit matches');
        }
    }

    /** The forged value is ignored with a message. It never reaches the query. */
    #[DataProvider('provideForgedFilters')]
    public function testForgedFiltersAreRefused(string $field, string $value): void
    {
        $this->createOffer();

        $this->client->request('GET', '/offers', [$field => $value]);

        self::assertResponseIsUnprocessable();
        self::assertSelectorExists('.invalid-feedback');
        self::assertSame(['Test offer'], $this->titles());
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideForgedFilters(): iterable
    {
        foreach (['category', 'maxPrice', 'maxDays', 'minRating', 'sort'] as $field) {
            yield $field => [$field, "1' OR 1=1 --"];
        }
        yield 'sort by a hidden column' => ['sort', 'p.brochureFilename'];
        yield 'price out of range' => ['maxPrice', '99999999999999999999'];
    }

    #[DataProvider('provideBrokenRequests')]
    public function testBrokenAddressesNeverCauseAServerError(string $query): void
    {
        $this->createOffer();

        $this->client->request('GET', '/offers?'.$query);

        self::assertLessThan(500, $this->client->getResponse()->getStatusCode());
    }

    /** @return iterable<string, array{string}> */
    public static function provideBrokenRequests(): iterable
    {
        yield 'list instead of a text' => ['keyword[]=a&sort[]=b&category[]=c'];
        yield 'invalid characters' => ['keyword=%FF%00'];
        yield 'page that is not a number' => ['page=abc'];
        yield 'negative page' => ['page=-1'];
        yield 'page after the last one' => ['page=9999'];
    }

    public function testFiltersSurvivePagination(): void
    {
        $category = $this->createCategory();
        for ($i = 1; $i <= 12; ++$i) {
            $this->createOffer("Audit $i", $category);
        }
        $this->createOffer('Something else', $category);

        $crawler = $this->client->request('GET', '/offers?keyword=Audit&sort=price-asc');
        self::assertCount(9, $this->titles());
        $firstPage = $this->titles();

        $this->client->click($crawler->filter('.pagination a')->last()->link());
        self::assertCount(3, $this->titles());
        self::assertSame([], array_intersect($firstPage, $this->titles()));
        self::assertNotContains('Something else', $this->titles());
    }

    public function testTheNumberOfQueriesDoesNotDependOnTheNumberOfOffers(): void
    {
        $offer = $this->createOffer('First');
        $this->review($offer, 4);
        $researcher = $this->createResearcher($offer, ResearcherStatus::Approved);
        $profile = '/researchers/'.$researcher->getId();
        $withOne = [$this->countQueries('/offers'), $this->countQueries($profile)];

        $researcher = $this->entityManager->find(Researcher::class, $researcher->getId());
        self::assertNotNull($researcher);
        for ($i = 0; $i < 7; ++$i) {
            $offer = $this->createOffer("Offer $i", $this->createCategory("category-$i"));
            $this->review($offer, 4);
            $researcher->addPackage($offer);
        }
        $this->entityManager->flush();

        self::assertSame($withOne, [$this->countQueries('/offers'), $this->countQueries($profile)]);
        self::assertCount(8, $this->titles());
    }

    public function testAHiddenOfferDoesNotExistForAnyone(): void
    {
        $path = '/offers/'.$this->createOffer(active: false)->getId();

        $this->client->request('GET', $path);
        self::assertResponseStatusCodeSame(404);

        $this->client->loginUser($this->createUser());
        $this->client->request('GET', $path);
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheOfferPageShowsOnlyPublishedReviewsWithoutNamingTheClient(): void
    {
        $offer = $this->createOffer();
        $this->review($offer, 5, 'Very useful <script>alert(1)</script>');
        $this->review($offer, 1, 'Waiting for moderation', published: false);

        $crawler = $this->client->request('GET', '/offers/'.$offer->getId());

        self::assertResponseIsSuccessful();
        $page = $crawler->filter('main')->text();
        self::assertStringContainsString('5.0 out of 5, (1 review)', $page);
        self::assertStringContainsString('Very useful <script>alert(1)</script>', $page);
        self::assertStringNotContainsString('Waiting for moderation', $page);
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringNotContainsString('Test Company', $html);
        self::assertStringNotContainsString('@example.com', $html);
    }

    #[DataProvider('provideInvisibleResearchers')]
    public function testOnlyApprovedResearchersAreVisible(ResearcherStatus $status, bool $active): void
    {
        $offer = $this->createOffer();
        $researcher = $this->createResearcher($offer, $status, $active);

        $this->client->request('GET', '/offers/'.$offer->getId());
        self::assertSelectorNotExists('.person-card');
        $this->client->request('GET', '/researchers/'.$researcher->getId());
        self::assertResponseStatusCodeSame(404);
    }

    /** @return iterable<string, array{ResearcherStatus, bool}> */
    public static function provideInvisibleResearchers(): iterable
    {
        yield 'pending' => [ResearcherStatus::Pending, true];
        yield 'rejected' => [ResearcherStatus::Rejected, true];
        yield 'suspended' => [ResearcherStatus::Suspended, true];
        yield 'approved but blocked' => [ResearcherStatus::Approved, false];
    }

    public function testAResearcherProfileKeepsPrivateDataPrivate(): void
    {
        $offer = $this->createOffer();
        $researcher = $this->createResearcher($offer, ResearcherStatus::Approved);
        $researcher->addPackage($this->createOffer('Hidden audit', active: false));
        $this->entityManager->flush();

        $this->client->request('GET', '/offers/'.$offer->getId());
        $this->client->clickLink('Ines G.');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Ines G.');
        self::assertSame(['Test offer'], $this->titles());
        $html = (string) $this->client->getResponse()->getContent();
        foreach (['Gharbi', 'researcher@example.com', 'cv-file.pdf', '+216 71 000 000'] as $private) {
            self::assertStringNotContainsString($private, $html);
        }
    }

    /**
     * Reads the current page, so the result changes after each request.
     *
     * @return list<string>
     *
     * @phpstan-impure
     */
    private function titles(): array
    {
        return $this->client->getCrawler()->filter('.offer-card h3')->each(static fn ($title): string => $title->text());
    }

    private function countQueries(string $path): int
    {
        $this->entityManager->clear();
        $log = self::getContainer()->get('doctrine.debug_data_holder');
        // Forget the queries that prepared the test.
        $log->reset();
        $this->client->request('GET', $path);
        $count = \count($log->getData()['default'] ?? []);
        self::assertGreaterThan(0, $count);

        return $count;
    }

    private function createCategory(string $slug = 'test'): Category
    {
        $category = (new Category())->setName(ucfirst($slug))->setSlug($slug);
        $this->entityManager->persist($category);

        return $category;
    }

    private function createOffer(
        string $title = 'Test offer',
        ?Category $category = null,
        string $price = '1000.000',
        int $days = 5,
        bool $active = true,
    ): ServicePackage {
        $offer = (new ServicePackage())
            ->setCategory($category ?? $this->createCategory(bin2hex(random_bytes(4))))
            ->setTitle($title)
            ->setDescription('Test description')
            ->setPrice($price)
            ->setDurationDays($days)
            ->setIsActive($active)
            ->setImageFilename('cover.jpg')
            ->setBrochureFilename('brochure.pdf');
        $this->entityManager->persist($offer);
        $this->entityManager->flush();

        return $offer;
    }

    private function review(ServicePackage $offer, int $rating, string $comment = 'Good work', bool $published = true): void
    {
        $client = $this->createUser(bin2hex(random_bytes(4)).'@example.com');
        // The entity manager may have been cleared since the offer was created.
        $offer = $this->entityManager->getReference(ServicePackage::class, $offer->getId()) ?? $offer;
        $engagement = (new Engagement($client, $offer, new \DateTimeImmutable()))->setAuthorizationAccepted(true);
        $this->entityManager->persist($engagement);
        $this->entityManager->persist((new Review($engagement))->setRating($rating)->setComment($comment)->setIsPublished($published));
        $this->entityManager->flush();
    }

    private function createResearcher(ServicePackage $offer, ResearcherStatus $status, bool $active = true): Researcher
    {
        $user = $this->createUser('researcher@example.com', [User::ROLE_RESEARCHER], active: $active)
            ->setFirstName('Ines')
            ->setLastName('Gharbi')
            ->setPhone('+216 71 000 000');
        $researcher = (new Researcher($user))
            ->setBio('Ten years of audits.')
            ->setSkills('Web, APIs')
            ->setCvFilename('cv-file.pdf')
            ->setStatus($status)
            ->addPackage($offer);
        $this->entityManager->persist($researcher);
        $this->entityManager->flush();

        return $researcher;
    }
}
