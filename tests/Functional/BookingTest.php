<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Engagement;
use App\Entity\Finding;
use App\Entity\Researcher;
use App\Entity\Scope;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\EngagementStatus;
use App\Enum\ResearcherStatus;
use App\Enum\ScopeType;
use App\Enum\Severity;
use App\Service\CartService;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** CL-05 to CL-09, SEC-03 and SEC-04 */
final class BookingTest extends AppTestCase
{
    private ServicePackage $offer;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->offer = $this->createOffer('Portal audit', '4500.000');
        $this->owner = $this->createUser();
        $this->client->loginUser($this->owner);
    }

    public function testFromTheCartToTheMission(): void
    {
        $researcher = $this->createResearcher('ines@example.com', $this->offer);
        $this->fillLine($this->addToCart(), ['booking[researcher]' => (string) $researcher->getId()]);
        self::assertResponseRedirects('/cart');

        $this->bookCart();

        self::assertResponseRedirects('/missions');
        $mission = $this->onlyMission();
        self::assertSame('4500.000', $mission->getTotalPrice());
        self::assertSame(EngagementStatus::Pending, $mission->getStatus());
        self::assertSame($this->owner->getId(), $mission->getClient()->getId());
        self::assertSame($researcher->getId(), $mission->getResearcher()?->getId());
        self::assertSame('https://shop.example.com', $mission->getScopes()->first() ? $mission->getScopes()->first()->getValue() : null);
        self::assertTrue($mission->isAuthorizationAccepted());

        $this->client->request('GET', '/cart');
        self::assertSelectorTextContains('.empty-state', 'Your cart is empty.');
    }

    public function testForgedPriceStatusAndClientAreRefused(): void
    {
        $line = $this->addToCart();
        $form = $this->lineForm($line);
        $values = $form->getPhpValues();
        $values['booking'] += ['totalPrice' => '1.000', 'price' => '1.000', 'status' => 'closed', 'client' => '1'];
        $this->client->request('POST', "/cart/$line", $values);
        self::assertResponseIsUnprocessable();

        // Sent next to the form instead of inside it, the price is simply never read.
        $this->fillLine($line);
        $token = $this->cartToken();
        $this->client->request('POST', '/cart/book', ['_token' => $token, 'price' => '1.000', 'totalPrice' => '1.000']);
        self::assertSame('4500.000', $this->onlyMission()->getTotalPrice());
    }

    public function testAPriceChangeIsShownBeforeBooking(): void
    {
        $this->fillLine($this->addToCart());
        $token = $this->cartToken();
        $this->entityManager->find(ServicePackage::class, $this->offer->getId())?->setPrice('5000.000');
        $this->entityManager->flush();

        $this->client->request('POST', '/cart/book', ['_token' => $token]);
        self::assertResponseRedirects('/cart');
        self::assertSame(0, $this->entityManager->getRepository(Engagement::class)->count());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-warning', 'changed from 4500.000 to 5000.000 TND');

        $this->client->request('POST', '/cart/book', ['_token' => $token]);
        self::assertSame('5000.000', $this->onlyMission()->getTotalPrice());
    }

    public function testAHiddenOfferLeavesTheCart(): void
    {
        $this->fillLine($this->addToCart());
        $token = $this->cartToken();
        $this->entityManager->find(ServicePackage::class, $this->offer->getId())?->setIsActive(false);
        $this->entityManager->flush();

        $this->client->request('POST', '/cart/book', ['_token' => $token]);

        self::assertSame(0, $this->entityManager->getRepository(Engagement::class)->count());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-warning', 'no longer available');
    }

    public function testNothingIsBookedWhileALineIsIncomplete(): void
    {
        $this->fillLine($this->addToCart());
        $this->addToCart();

        $this->client->request('POST', '/cart/book', ['_token' => $this->cartToken()]);

        self::assertResponseRedirects('/cart');
        self::assertSame(0, $this->entityManager->getRepository(Engagement::class)->count());
    }

    public function testASuspendedResearcherMustBeReplaced(): void
    {
        $researcher = $this->createResearcher('ines@example.com', $this->offer);
        $this->fillLine($this->addToCart(), ['booking[researcher]' => (string) $researcher->getId()]);
        $this->entityManager->find(Researcher::class, $researcher->getId())?->setStatus(ResearcherStatus::Suspended);
        $this->entityManager->flush();

        $this->client->request('GET', '/cart');

        self::assertSelectorTextContains('.cart-line', 'Details to check');
    }

    public function testTheCartIsLimitedAndCanBeEmptied(): void
    {
        for ($i = 0; $i < CartService::MAX_LINES; ++$i) {
            $line = $this->addToCart();
        }
        $token = $this->cartToken();
        $this->client->request('POST', '/cart/add/'.$this->offer->getId(), ['_token' => $token]);
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Your cart is full');
        self::assertCount(CartService::MAX_LINES, $crawler->filter('.cart-line'));

        $this->client->request('POST', "/cart/$line/remove", ['_token' => $token]);
        self::assertCount(CartService::MAX_LINES - 1, $this->client->followRedirect()->filter('.cart-line'));
        $this->client->request('POST', '/cart/clear', ['_token' => $token]);
        self::assertCount(0, $this->client->followRedirect()->filter('.cart-line'));
    }

    /** @param array<string, string> $values */
    #[DataProvider('provideInvalidDetails')]
    public function testInvalidDetailsAreRefused(array $values, string $message): void
    {
        $form = $this->lineForm($this->addToCart());
        if (isset($values['booking[authorizationAccepted]'])) {
            unset($values['booking[authorizationAccepted]']);
            $fields = $form->getPhpValues();
            unset($fields['booking']['authorizationAccepted']);
            $this->client->request('POST', $form->getUri(), $fields);
        } else {
            $this->client->submit($form, $values);
        }

        self::assertResponseIsUnprocessable();
        self::assertAnySelectorTextContains('.invalid-feedback', $message);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function provideInvalidDetails(): iterable
    {
        yield 'too soon' => [['booking[startDate]' => date('Y-m-d', strtotime('+6 days'))], 'between 7 and 180 days'];
        yield 'too late' => [['booking[startDate]' => date('Y-m-d', strtotime('+181 days'))], 'between 7 and 180 days'];
        yield 'no authorisation' => [['booking[authorizationAccepted]' => '0'], 'You must confirm'];
        yield 'target in the wrong format' => [['booking[scopes][0][value]' => 'javascript:alert(1)'], 'Enter a full address'];
    }

    public function testAResearcherWhoDoesNotOfferTheAuditIsRefused(): void
    {
        $other = $this->createResearcher('other@example.com', $this->createOffer('Other audit'));
        $form = $this->lineForm($this->addToCart());
        $fields = $form->getPhpValues();
        $fields['booking']['researcher'] = (string) $other->getId();

        $this->client->request('POST', $form->getUri(), $fields);

        self::assertResponseIsUnprocessable();
    }

    /** SEC-04, demo D2 */
    public function testAnotherClientGetsNothing(): void
    {
        $mission = $this->createMission(EngagementStatus::Pending);
        $this->client->loginUser($this->createUser('other@example.com'));
        $token = $this->cartToken();

        foreach ([['GET', ''], ['GET', '/edit'], ['POST', '/edit'], ['POST', '/cancel']] as [$method, $suffix]) {
            $this->client->request($method, '/missions/'.$mission->getId().$suffix, ['_token' => $token]);
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->request('GET', '/missions');
        self::assertSelectorNotExists('tbody tr');
    }

    public function testOtherRolesHaveNoCartAndNoMissions(): void
    {
        $mission = $this->createMission(EngagementStatus::Pending);
        foreach ([User::ROLE_RESEARCHER, User::ROLE_ADMIN] as $role) {
            $this->client->loginUser($this->createUser(strtolower($role).'@example.com', [$role]));
            foreach (['/cart', '/missions', '/missions/'.$mission->getId(), '/offers/'.$this->offer->getId().'/book'] as $path) {
                $this->client->request('GET', $path);
                self::assertResponseStatusCodeSame(403);
            }
        }
    }

    public function testEachChangeNeedsItsCsrfToken(): void
    {
        $mission = $this->createMission(EngagementStatus::Pending);
        $line = $this->addToCart();

        foreach (['/cart/add/'.$this->offer->getId(), "/cart/$line/remove", '/cart/clear', '/cart/book', '/missions/'.$mission->getId().'/cancel'] as $path) {
            $this->client->request('POST', $path);
            self::assertResponseStatusCodeSame(403, $path);
        }
    }

    #[DataProvider('provideStatuses')]
    public function testCancellingDependsOnTheStatus(EngagementStatus $status, bool $allowed): void
    {
        $pending = $this->createMission(EngagementStatus::Pending);
        $mission = $this->createMission($status);
        // The button of another mission gives a valid token: only the status can stop the request.
        $crawler = $this->client->request('GET', '/missions/'.$pending->getId());
        $token = $crawler->filter('form[action$="/cancel"] input[name=_token]')->attr('value');

        $this->client->request('POST', '/missions/'.$mission->getId().'/cancel', ['_token' => $token]);

        $this->client->followRedirect();
        self::assertSelectorExists($allowed ? '.alert-success' : '.alert-danger');
        $this->entityManager->clear();
        $expected = $allowed ? EngagementStatus::Cancelled : $status;
        self::assertSame($expected, $this->entityManager->find(Engagement::class, $mission->getId())?->getStatus());
    }

    /** @return iterable<string, array{EngagementStatus, bool}> */
    public static function provideStatuses(): iterable
    {
        foreach (EngagementStatus::cases() as $status) {
            yield $status->value => [$status, \in_array($status, [EngagementStatus::Pending, EngagementStatus::Accepted], true)];
        }
    }

    public function testAPendingMissionCanBeEdited(): void
    {
        // Booked some time ago: its date is now closer than what a new booking accepts.
        $mission = $this->createMission(EngagementStatus::Pending, '+3 days');
        $this->client->request('GET', '/missions/'.$mission->getId().'/edit');
        $this->client->submitForm('Save changes', ['booking[scopes][0][value]' => 'https://new.example.com']);
        self::assertResponseIsUnprocessable();
        self::assertAnySelectorTextContains('.invalid-feedback', 'You must confirm');

        $this->client->submitForm('Save changes', ['booking[scopes][0][value]' => 'https://new.example.com', 'booking[authorizationAccepted]' => '1']);

        self::assertResponseRedirects('/missions/'.$mission->getId());
        $this->entityManager->clear();
        $targets = $this->entityManager->getRepository(Scope::class)->findBy(['engagement' => $mission->getId()]);
        self::assertSame(['https://new.example.com'], array_map(static fn (Scope $scope): ?string => $scope->getValue(), $targets));
    }

    public function testAnAcceptedMissionCannotBeEdited(): void
    {
        $mission = $this->createMission(EngagementStatus::Pending);
        $this->client->request('GET', '/missions/'.$mission->getId().'/edit');
        // The researcher accepts while the client is still typing.
        $this->entityManager->find(Engagement::class, $mission->getId())?->setStatus(EngagementStatus::Accepted);
        $this->entityManager->flush();

        $this->client->submitForm('Save changes', ['booking[scopes][0][value]' => 'https://new.example.com', 'booking[authorizationAccepted]' => '1']);

        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'can no longer be edited');
        self::assertSelectorTextContains('.target-value', 'https://old.example.com');
    }

    public function testTheClientReadsOnlyPublishedFindings(): void
    {
        $mission = $this->createMission(EngagementStatus::Delivered);
        foreach (['Visible weakness' => true, 'Draft weakness' => false] as $title => $published) {
            $mission->addFinding((new Finding())->setTitle($title)->setSeverity(Severity::High)->setCvssScore('7.5')
                ->setDescription('<script>alert(1)</script>')->setRecommendation('Fix it')->setIsPublished($published));
        }
        $this->entityManager->flush();

        $this->client->request('GET', '/missions/'.$mission->getId());

        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Visible weakness', $html);
        self::assertStringNotContainsString('Draft weakness', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function testTheListIsFilteredByStatus(): void
    {
        $this->createMission(EngagementStatus::Pending);
        $this->createMission(EngagementStatus::Closed);

        $this->client->request('GET', '/missions?status=closed');
        self::assertSelectorCount(1, 'tbody tr');
        $this->client->request('GET', "/missions?status=' OR 1=1 --");
        self::assertSelectorCount(2, 'tbody tr');
    }

    public function testAVisitorComesBackToTheOfferAfterLogin(): void
    {
        $this->client->request('GET', '/offers/'.$this->offer->getId());
        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/offers/'.$this->offer->getId());
        $this->client->clickLink('Log in to book');
        $this->client->followRedirect();
        $this->client->submitForm('Log in', ['_username' => 'client@example.com', '_password' => self::PASSWORD]);
        $this->client->followRedirect();

        self::assertResponseRedirects('/offers/'.$this->offer->getId());
    }

    private function addToCart(): string
    {
        $this->client->request('GET', '/offers/'.$this->offer->getId());
        $this->client->submitForm('Add to cart');
        self::assertResponseRedirects();

        return basename((string) $this->client->getResponse()->headers->get('Location'));
    }

    private function lineForm(string $line): \Symfony\Component\DomCrawler\Form
    {
        return $this->client->request('GET', "/cart/$line")->selectButton('Save the details')->form([
            'booking[startDate]' => date('Y-m-d', strtotime('+10 days')),
            'booking[scopes][0][type]' => 'url',
            'booking[scopes][0][value]' => 'https://shop.example.com',
            'booking[authorizationAccepted]' => '1',
        ]);
    }

    /** @param array<string, string> $values */
    private function fillLine(string $line, array $values = []): void
    {
        $this->client->submit($this->lineForm($line), $values);
        self::assertResponseRedirects('/cart');
    }

    private function bookCart(): void
    {
        $this->client->request('GET', '/cart');
        $this->client->submitForm('Book this mission');
    }

    private function cartToken(): string
    {
        return (string) $this->client->request('GET', '/offers/'.$this->offer->getId())->filter('form[action^="/cart/add"] input[name=_token]')->attr('value');
    }

    private function onlyMission(): Engagement
    {
        $this->entityManager->clear();
        $missions = $this->entityManager->getRepository(Engagement::class)->findAll();
        self::assertCount(1, $missions);

        return $missions[0];
    }

    private function createOffer(string $title, string $price = '1000.000'): ServicePackage
    {
        $slug = bin2hex(random_bytes(4));
        $category = (new Category())->setName($slug)->setSlug($slug);
        $offer = (new ServicePackage())->setCategory($category)->setTitle($title)->setDescription('Test')->setPrice($price)
            ->setDurationDays(5)->setImageFilename('cover.jpg')->setBrochureFilename('brochure.pdf');
        $this->entityManager->persist($category);
        $this->entityManager->persist($offer);
        $this->entityManager->flush();

        return $offer;
    }

    private function createResearcher(string $email, ServicePackage $offer): Researcher
    {
        $researcher = (new Researcher($this->createUser($email, [User::ROLE_RESEARCHER])))->setBio('Bio')->setSkills('Web')
            ->setCvFilename('cv.pdf')->setStatus(ResearcherStatus::Approved)->addPackage($offer);
        $this->entityManager->persist($researcher);
        $this->entityManager->flush();

        return $researcher;
    }

    private function createMission(EngagementStatus $status, string $start = '+10 days'): Engagement
    {
        $mission = (new Engagement($this->owner, $this->offer, new \DateTimeImmutable($start)))->setStatus($status)->setAuthorizationAccepted(true)
            ->addScope((new Scope())->setType(ScopeType::Url)->setValue('https://old.example.com'));
        $this->entityManager->persist($mission);
        $this->entityManager->flush();

        return $mission;
    }
}
