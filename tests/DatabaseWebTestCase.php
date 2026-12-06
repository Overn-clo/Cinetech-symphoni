<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base commune des tests fonctionnels : base _test vidée avant chaque test
 * et petites fabriques d'entités.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get('doctrine')->getManager();
        $this->purgeDatabase();
    }

    private function purgeDatabase(): void
    {
        // Ordre important : on supprime d'abord les tables qui référencent les autres.
        foreach ([WatchlistItem::class, Movie::class, Category::class, User::class] as $entityClass) {
            $this->em->createQuery('DELETE FROM ' . $entityClass)->execute();
        }

        $this->em->clear();
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(array $roles = []): User
    {
        $user = (new User())
            ->setEmail('user_' . uniqid('', true) . '@test.fr')
            ->setRoles($roles)
            ->setPassword('x');

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createCategory(string $name = 'Drame'): Category
    {
        $category = (new Category())->setName($name);

        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    protected function createMovie(string $title = 'Inception', ?Category $category = null): Movie
    {
        $movie = (new Movie())
            ->setTitle($title)
            ->setSynopsis('Synopsis de test')
            ->setReleaseDate(new \DateTimeImmutable('2010-07-16'))
            ->setRate(4.5)
            ->setCategory($category ?? $this->createCategory());

        $this->em->persist($movie);
        $this->em->flush();

        return $movie;
    }
}
