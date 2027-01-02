<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Researcher;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\ResearcherStatus;
use App\Enum\StorageFolder;
use App\Service\FileStorage;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

final class CatalogueFixtures extends Fixture implements DependentFixtureInterface
{
    /** Name, slug, description, then offers: title, description, price in TND, days, active */
    private const CATEGORIES = [
        ['Web', 'web', 'Websites, portals and web APIs.', [
            ['Web application audit', 'Manual test of a web application against the OWASP Top 10, with and without an account.', '4500.000', 10, true],
            ['REST API audit', 'Review of authentication, access control and input handling on every documented endpoint.', '3200.000', 7, true],
            ['Online shop express check', 'Short review of the cart, the payment journey and customer accounts.', '1450.500', 3, true],
        ]],
        ['Mobile', 'mobile', 'Android and iOS applications.', [
            ['Android application audit', 'Analysis of the application, its local storage and its exchanges with the server.', '3900.000', 8, true],
            ['iOS application audit', 'Analysis of the application, its keychain use and its exchanges with the server.', '4100.000', 8, true],
        ]],
        ['Network', 'network', 'Internal and exposed infrastructure.', [
            ['External perimeter audit', 'Search for weaknesses in the servers and services visible from the Internet.', '2800.000', 5, true],
            ['Internal network audit', 'Simulation of an attacker who already has access to the office network.', '5200.000', 12, true],
            ['Wi-Fi audit', 'Review of wireless coverage, encryption and guest isolation on one site.', '1800.000', 3, true],
        ]],
        ['Cloud', 'cloud', 'Hosted environments and their configuration.', [
            ['Cloud configuration review', 'Review of identities, permissions, storage and logging in a cloud account.', '3600.000', 6, true],
            ['Container platform audit', 'Review of images, secrets and isolation on a container platform.', '4800.000', 9, true],
        ]],
        ['Social engineering', 'social-engineering', 'How people react to manipulation.', [
            ['Phishing simulation', 'Controlled email campaign with anonymous results and staff feedback.', '2100.000', 5, true],
            ['Phone fraud simulation', 'Controlled phone calls to measure how well procedures are followed.', '2400.000', 5, false],
        ]],
    ];

    /** Status, skills, certifications, indexes of the packages offered */
    private const RESEARCHERS = [
        [ResearcherStatus::Approved, 'Web applications, APIs, mobile', 'OSCP, OSWE', [0, 1, 2, 3, 4]],
        [ResearcherStatus::Approved, 'Networks, Active Directory, cloud', 'OSCP, CRTP', [5, 6, 7, 8, 9]],
        [ResearcherStatus::Approved, 'Social engineering, web applications', 'CEH', [0, 2, 10, 11]],
        [ResearcherStatus::Pending, 'Mobile applications, reverse engineering', null, [3, 4]],
        [ResearcherStatus::Rejected, 'General IT support', null, []],
        [ResearcherStatus::Suspended, 'Web applications, networks', 'CEH', [1, 5]],
    ];

    public function __construct(
        private readonly FileStorage $storage,
        private readonly Filesystem $filesystem,
        #[Autowire('%app.storage_dir%')]
        private readonly string $storageDir,
        #[Autowire('%kernel.project_dir%/fixtures-files')]
        private readonly string $samplesDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // The database was just emptied, so the files of the previous demo belong to nobody.
        $this->filesystem->remove($this->storageDir);

        $packages = [];
        foreach (self::CATEGORIES as [$name, $slug, $description, $offers]) {
            $category = (new Category())->setName($name)->setSlug($slug)->setDescription($description);
            $manager->persist($category);

            foreach ($offers as [$title, $text, $price, $days, $active]) {
                $number = \count($packages);
                $package = (new ServicePackage())
                    ->setCategory($category)
                    ->setTitle($title)
                    ->setDescription($text)
                    ->setPrice($price)
                    ->setDurationDays($days)
                    ->setIsActive($active)
                    ->setImageFilename($this->storage->storeImage($this->sample("cover-$number.jpg"), StorageFolder::Covers)->filename)
                    ->setBrochureFilename($this->storage->storePdf($this->sample("brochure-$number.pdf"), StorageFolder::Brochures)->filename);
                $manager->persist($package);
                $this->addReference('package-'.$number, $package);
                $packages[] = $package;
            }
        }

        foreach (self::RESEARCHERS as $i => [$status, $skills, $certifications, $offered]) {
            $user = $this->getReference('researcher-user-'.$i, User::class);
            $user->setIsActive(ResearcherStatus::Approved === $status);

            $researcher = (new Researcher($user))
                ->setBio(sprintf('%s is a security researcher. Main areas: %s.', $user->getFirstName(), lcfirst($skills)))
                ->setSkills($skills)
                ->setCertifications($certifications)
                ->setCvFilename($this->storage->storePdf($this->sample('cv.pdf'), StorageFolder::Cvs)->filename)
                ->setStatus($status);
            foreach ($offered as $index) {
                $researcher->addPackage($packages[$index]);
            }
            $manager->persist($researcher);
            $this->addReference('researcher-'.$i, $researcher);
        }

        $manager->flush();
    }

    private function sample(string $name): File
    {
        return new File($this->samplesDir.'/'.$name);
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }
}
