<?php

namespace App\Tests\Controller;

use App\Entity\Movie;
use App\Tests\DatabaseWebTestCase;

final class MovieControllerTest extends DatabaseWebTestCase
{
    public function testCatalogueIsPublic(): void
    {
        $this->createMovie('Inception');

        $this->client->request('GET', '/catalogue');

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'Inception');
    }

    public function testSearchFiltersByTitleIgnoringCase(): void
    {
        $category = $this->createCategory('SF');
        $this->createMovie('Inception', $category);
        $this->createMovie('Parasite', $category);

        $this->client->request('GET', '/catalogue', ['search' => 'INCEP']);

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'Inception');
        self::assertStringNotContainsString('Parasite', $this->client->getResponse()->getContent());
    }

    public function testDeleteButtonIsHiddenForRoleUser(): void
    {
        $movie = $this->createMovie();

        $this->client->loginUser($this->createUser(['ROLE_USER']));
        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertStringNotContainsString('Supprimer', $this->client->getResponse()->getContent());
    }

    public function testAdminCanDeleteMovie(): void
    {
        $movie = $this->createMovie();

        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));
        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        $this->client->submitForm('Supprimer');

        self::assertResponseRedirects('/catalogue');

        $this->em->clear();
        self::assertSame(0, $this->em->getRepository(Movie::class)->count([]));
    }
}
