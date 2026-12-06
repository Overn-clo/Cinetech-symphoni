<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\User;
use App\Entity\Movie;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}
    public function load(ObjectManager $manager): void
    {

        $admin = new User();
        $admin->setEmail('admin@cinetech.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'Admin123!')
        );
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@cinetech.fr');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'User123!')
        );
        $manager->persist($user);

        $faker = Factory::create('fr_FR');

        $categories = [];
        foreach (['Horreur', 'Action', 'Anime', 'Comédie', 'Drame'] as $name) {
            $category = new Category();
            $category->setName($name);
            $manager->persist($category);
            $categories[] = $category;
        }

        for ($i = 0; $i < 30; $i++) {
            $title = ucfirst($faker->words(3, true));
            $releaseDate = \DateTimeImmutable::createFromMutable(
                $faker->dateTimeBetween('-30 years', 'now')
            );

            $movie = new Movie();
            $movie
                ->setTitle($title)
                ->setSynopsis($faker->paragraphs(2, true))
                ->setReleaseDate($releaseDate)
                ->setRate($faker->randomFloat(1, 0, 5))
                ->setSlug(strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($title))))
                ->setCategory($faker->randomElement($categories));

            $manager->persist($movie);
        }

        $manager->flush();
    }
}
