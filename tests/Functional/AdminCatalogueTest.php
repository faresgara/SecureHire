<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Engagement;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\StorageFolder;
use App\Service\FileStorage;
use App\Service\OfferManager;
use App\Tests\AppTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/** AD-01, SEC-03, SEC-04 and SEC-05 */
final class AdminCatalogueTest extends AppTestCase
{
    private const SAMPLES = __DIR__.'/../../fixtures-files/';

    protected function tearDown(): void
    {
        (new Filesystem())->remove((string) self::getContainer()->getParameter('app.storage_dir'));
        parent::tearDown();
    }

    #[DataProvider('provideAdminRequests')]
    public function testOnlyAdministratorsEnter(string $method, string $path): void
    {
        $offer = $this->createOffer();
        $path = str_replace(['{offer}', '{category}'], [(string) $offer->getId(), (string) $offer->getCategory()?->getId()], $path);

        $this->client->request($method, $path);
        self::assertResponseRedirects('/login');

        foreach ([User::ROLE_CLIENT, User::ROLE_RESEARCHER] as $role) {
            $this->client->loginUser($this->createUser(strtolower($role).'@example.com', [$role]));
            $this->client->request($method, $path);
            self::assertResponseStatusCodeSame(403);
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideAdminRequests(): iterable
    {
        yield 'dashboard' => ['GET', '/admin'];
        yield 'categories' => ['GET', '/admin/categories'];
        yield 'new category' => ['GET', '/admin/categories/new'];
        yield 'edit category' => ['GET', '/admin/categories/{category}/edit'];
        yield 'delete category' => ['POST', '/admin/categories/{category}/delete'];
        yield 'offers' => ['GET', '/admin/offers'];
        yield 'new offer' => ['GET', '/admin/offers/new'];
        yield 'edit offer' => ['GET', '/admin/offers/{offer}/edit'];
        yield 'toggle offer' => ['POST', '/admin/offers/{offer}/toggle'];
        yield 'delete offer' => ['POST', '/admin/offers/{offer}/delete'];
    }

    public function testCategoryUrlNameComesFromItsName(): void
    {
        $this->loginAdmin();
        $this->client->request('GET', '/admin/categories/new');
        $this->client->submitForm('Save', ['category[name]' => 'Réseaux & Wi-Fi']);

        self::assertResponseRedirects('/admin/categories');
        self::assertNotNull($this->entityManager->getRepository(Category::class)->findOneBy(['slug' => 'reseaux-and-wi-fi']));

        $this->client->request('GET', '/admin/categories/new');
        $this->client->submitForm('Save', ['category[name]' => 'reseaux and wi fi']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'already exists');
    }

    public function testACategoryWithOffersIsKept(): void
    {
        $id = $this->createOffer()->getCategory()?->getId();
        $this->loginAdmin();

        $this->submitDeletion("/admin/categories/$id/delete", '/admin/categories');

        self::assertSelectorTextContains('.alert-danger', 'still contains offers');
        self::assertNotNull($this->entityManager->getRepository(Category::class)->find($id));
    }

    public function testAnOfferNeedsBothFiles(): void
    {
        $this->loginAdmin();
        $this->submitOffer([]);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Please add a cover image.');
        self::assertAnySelectorTextContains('.invalid-feedback', 'Please add a brochure.');
    }

    public function testAnOfferIsCreatedThenShownByTheMediaController(): void
    {
        $this->loginAdmin();
        $this->submitOffer($this->goodFiles());
        self::assertResponseRedirects('/admin/offers');

        $offer = $this->entityManager->getRepository(ServicePackage::class)->findOneBy(['title' => 'Created offer']);
        self::assertNotNull($offer);
        self::assertSame('1450.500', $offer->getPrice());

        $this->client->request('GET', '/media/covers/'.$offer->getId());
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/jpeg');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');

        $this->client->request('GET', '/media/brochures/'.$offer->getId());
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=created-offer-brochure.pdf');
    }

    /** Demo D3 */
    #[DataProvider('provideDisguisedUploads')]
    public function testADisguisedScriptIsRefused(string $field, string $filename): void
    {
        $path = sys_get_temp_dir().'/'.$filename;
        file_put_contents($path, '<?php echo "hello";');

        $this->loginAdmin();
        $this->submitOffer([...$this->goodFiles(), $field => $path]);
        unlink($path);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->entityManager->getRepository(ServicePackage::class)->findOneBy(['title' => 'Created offer']));
        self::assertDirectoryDoesNotExist((string) self::getContainer()->getParameter('app.storage_dir'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideDisguisedUploads(): iterable
    {
        yield 'as an image' => ['offer[imageFile]', 'shell.jpg'];
        yield 'as a PDF' => ['offer[brochureFile]', 'shell.pdf'];
        yield 'not disguised' => ['offer[brochureFile]', 'shell.php'];
    }

    public function testReplacingACoverDeletesTheOldFile(): void
    {
        $offer = $this->createOffer();
        $storage = self::getContainer()->get(FileStorage::class);
        $oldCover = $storage->path(StorageFolder::Covers, (string) $offer->getImageFilename());
        $brochure = $storage->path(StorageFolder::Brochures, (string) $offer->getBrochureFilename());
        $this->loginAdmin();

        $this->client->request('GET', '/admin/offers/'.$offer->getId().'/edit');
        $this->client->submitForm('Save', ['offer[imageFile]' => self::SAMPLES.'cover-5.jpg']);

        self::assertResponseRedirects('/admin/offers');
        self::assertFileDoesNotExist($oldCover);
        self::assertFileExists($brochure);
    }

    public function testAnInactiveOfferHidesItsFilesFromVisitors(): void
    {
        $offer = $this->createOffer(active: false);

        foreach (['covers', 'brochures'] as $folder) {
            $this->client->request('GET', "/media/$folder/".$offer->getId());
            self::assertResponseStatusCodeSame(404);
        }

        $this->loginAdmin();
        $this->client->request('GET', '/media/covers/'.$offer->getId());
        self::assertResponseIsSuccessful();
    }

    public function testStoredFilesHaveNoDirectAddress(): void
    {
        $offer = $this->createOffer();

        foreach (['/storage/covers/', '/covers/', '/media/covers/', '/media/covers/..%2F..%2F.env?'] as $prefix) {
            $this->client->request('GET', $prefix.$offer->getImageFilename());
            self::assertResponseStatusCodeSame(404);
        }
    }

    public function testAnOfferWithMissionsIsKept(): void
    {
        $offer = $this->createOffer();
        $this->entityManager->persist(new Engagement($this->createUser(), $offer, new \DateTimeImmutable()));
        $this->entityManager->flush();
        $this->loginAdmin();

        $this->submitDeletion('/admin/offers/'.$offer->getId().'/delete', '/admin/offers');

        self::assertSelectorTextContains('.alert-danger', 'Deactivate it instead');
    }

    public function testDeletingAnOfferDeletesItsFiles(): void
    {
        $offer = $this->createOffer();
        $cover = self::getContainer()->get(FileStorage::class)->path(StorageFolder::Covers, (string) $offer->getImageFilename());
        $this->loginAdmin();

        $this->submitDeletion('/admin/offers/'.$offer->getId().'/delete', '/admin/offers');

        self::assertSelectorTextContains('.alert-success', 'deleted');
        self::assertFileDoesNotExist($cover);
    }

    #[DataProvider('provideProtectedActions')]
    public function testActionsWithoutCsrfTokenAreRefused(string $path): void
    {
        $offer = $this->createOffer();
        $this->loginAdmin();

        $this->client->request('POST', str_replace(['{offer}', '{category}'], [(string) $offer->getId(), (string) $offer->getCategory()?->getId()], $path));

        self::assertResponseStatusCodeSame(403);
    }

    /** @return iterable<string, array{string}> */
    public static function provideProtectedActions(): iterable
    {
        yield 'delete offer' => ['/admin/offers/{offer}/delete'];
        yield 'toggle offer' => ['/admin/offers/{offer}/toggle'];
        yield 'delete category' => ['/admin/categories/{category}/delete'];
    }

    public function testFiltersAreSafeAndSurvivePagination(): void
    {
        for ($i = 0; $i < 12; ++$i) {
            $this->createOffer("Filtered $i");
        }
        $this->loginAdmin();

        $this->client->request('GET', '/admin/offers?q=Filtered');
        self::assertSelectorCount(10, 'tbody tr');
        self::assertStringContainsString('q=Filtered', (string) $this->client->getCrawler()->filter('.pagination a')->last()->attr('href'));

        foreach (["' OR 1=1 --", '%', '_'] as $search) {
            $this->client->request('GET', '/admin/offers', ['q' => $search]);
            self::assertResponseIsSuccessful();
            self::assertSelectorNotExists('tbody tr');
        }
    }

    /** By default, the paginator lets the URL filter and sort by any column, even a hidden one. */
    #[DataProvider('provideForgedListParameters')]
    public function testTheUrlCannotControlTheList(string $query): void
    {
        $this->createOffer('Visible offer');
        $this->loginAdmin();

        $this->client->request('GET', '/admin/offers?'.$query);

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'tbody tr');
    }

    /** @return iterable<string, array{string}> */
    public static function provideForgedListParameters(): iterable
    {
        yield 'filter on a hidden column' => ['filterField=p.imageFilename&filterValue=nothing'];
        yield 'sort by an unknown column' => ['sort=p.unknown&direction=asc'];
        yield 'negative page' => ['page=-5'];
    }

    private function loginAdmin(): void
    {
        $this->client->loginUser($this->createUser('admin@example.com', [User::ROLE_ADMIN]));
    }

    private function createOffer(string $title = 'Test offer', bool $active = true): ServicePackage
    {
        $category = $this->entityManager->getRepository(Category::class)->findOneBy(['slug' => 'test'])
            ?? (new Category())->setName('Test')->setSlug('test');
        $this->entityManager->persist($category);
        $offer = (new ServicePackage())
            ->setCategory($category)->setTitle($title)->setDescription('Test')
            ->setPrice('100.000')->setDurationDays(2)->setIsActive($active);
        self::getContainer()->get(OfferManager::class)->save($offer, new File(self::SAMPLES.'cover-0.jpg'), new File(self::SAMPLES.'brochure-0.pdf'));

        return $offer;
    }

    /** @return array<string, string> */
    private function goodFiles(): array
    {
        return ['offer[imageFile]' => self::SAMPLES.'cover-0.jpg', 'offer[brochureFile]' => self::SAMPLES.'brochure-0.pdf'];
    }

    /** @param array<string, string> $files */
    private function submitOffer(array $files): void
    {
        $category = (new Category())->setName('Test')->setSlug('test');
        $this->entityManager->persist($category);
        $this->entityManager->flush();

        $this->client->request('GET', '/admin/offers/new');
        $this->client->submitForm('Save', [
            'offer[title]' => 'Created offer',
            'offer[category]' => (string) $category->getId(),
            'offer[description]' => 'Description',
            'offer[price]' => '1450.500',
            'offer[durationDays]' => '3',
            ...$files,
        ]);
    }

    private function submitDeletion(string $action, string $listPath): void
    {
        $this->client->request('GET', $listPath);
        $this->client->submit($this->client->getCrawler()->filter("form[action='$action']")->form());
        self::assertResponseRedirects($listPath);
        $this->client->followRedirect();
    }
}
