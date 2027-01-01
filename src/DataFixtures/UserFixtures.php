<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Fictional accounts for the demo. They must never exist on a hosted site. */
final class UserFixtures extends Fixture
{
    public const DEMO_PASSWORD = 'Demo-SecureHire-2027!';

    /** First name, last name, company */
    public const CLIENTS = [
        ['Amira', 'Belhadj', 'Medina Pay'],
        ['Karim', 'Trabelsi', 'Jasmin Travel'],
        ['Leila', 'Mansouri', 'Carthage Health'],
        ['Youssef', 'Karray', 'Atlas Logistics'],
        ['Nadia', 'Ferchichi', 'Olive Market'],
        ['Hichem', 'Jaziri', 'Sahel Insurance'],
        ['Rim', 'Chaabane', 'Zitouna Learning'],
        ['Walid', 'Mejri', 'Dune Energy'],
    ];

    /** First name, last name */
    public const RESEARCHERS = [
        ['Ines', 'Gharbi'],
        ['Mehdi', 'Ayari'],
        ['Selma', 'Bouzid'],
        ['Omar', 'Khelifi'],
        ['Farah', 'Dridi'],
        ['Nizar', 'Hamdi'],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $manager->persist($this->createUser('admin@securehire.test', 'Platform', 'Admin', User::ROLE_ADMIN));

        foreach (self::CLIENTS as $i => [$firstName, $lastName, $company]) {
            $client = $this->createUser(sprintf('client%d@securehire.test', $i + 1), $firstName, $lastName, User::ROLE_CLIENT);
            $client->setCompanyName($company)->setPhone(sprintf('+216 71 000 %03d', $i + 1));
            $manager->persist($client);
            $this->addReference('client-'.$i, $client);
        }

        foreach (self::RESEARCHERS as $i => [$firstName, $lastName]) {
            $researcher = $this->createUser(sprintf('researcher%d@securehire.test', $i + 1), $firstName, $lastName, User::ROLE_RESEARCHER);
            $manager->persist($researcher);
            $this->addReference('researcher-user-'.$i, $researcher);
        }

        $manager->flush();
    }

    private function createUser(string $email, string $firstName, string $lastName, string $role): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles([$role])
            ->setIsVerified(true);

        return $user->setPassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));
    }
}
