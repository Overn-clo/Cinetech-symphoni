<?php

namespace App\Tests\Controller;

use App\Entity\Movie;
use App\Tests\DatabaseWebTestCase;

/**
 * Vérifications OWASP : contrôle d'accès (401/403), méthode interdite (405).
 */
final class AccessControlTest extends DatabaseWebTestCase
{
    public function testAnonymousIsRedirectedToLoginOnAdminRoute(): void
    {
        $this->client->request('GET', '/category');

        self::assertResponseRedirects('/login');
    }

    public function testRoleUserGets403OnAdminCategoryIndex(): void
    {
        $this->client->loginUser($this->createUser(['ROLE_USER']));
        $this->client->request('GET', '/category');

        self::assertResponseStatusCodeSame(403);
    }

    public function testRoleUserGets403OnAdminCategoryNew(): void
    {
        $this->client->loginUser($this->createUser(['ROLE_USER']));
        $this->client->request('GET', '/category/new');

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteMovieViaGetIs405(): void
    {
        $movie = $this->createMovie();

        $this->client->request('GET', sprintf('/catalogue/%d/delete', $movie->getId()));

        self::assertResponseStatusCodeSame(405);
    }

    public function testRoleUserCannotDeleteMovie(): void
    {
        $movie = $this->createMovie();
        $id = $movie->getId();

        $this->client->loginUser($this->createUser(['ROLE_USER']));
        $this->client->request('POST', sprintf('/catalogue/%d/delete', $id), ['_token' => 'invalide']);

        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertNotNull($this->em->getRepository(Movie::class)->find($id));
    }

    public function testAnonymousCannotDeleteMovie(): void
    {
        $movie = $this->createMovie();
        $id = $movie->getId();

        $this->client->request('POST', sprintf('/catalogue/%d/delete', $id), ['_token' => 'invalide']);

        self::assertResponseRedirects('/login');

        $this->em->clear();
        self::assertNotNull($this->em->getRepository(Movie::class)->find($id));
    }
}
