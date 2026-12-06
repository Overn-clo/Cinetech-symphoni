<?php

namespace App\Tests\Controller;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Tests\DatabaseWebTestCase;

final class WatchlistControllerTest extends DatabaseWebTestCase
{
    private User $owner;
    private User $other;
    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createUser(['ROLE_USER']);
        $this->other = $this->createUser(['ROLE_USER']);
        $this->movie = $this->createMovie('Inception');
    }

    private function createItem(User $owner, Movie $movie, int $progress = 0, ?string $note = null): WatchlistItem
    {
        $item = (new WatchlistItem())
            ->setOwner($owner)
            ->setMovie($movie)
            ->setProgress($progress)
            ->setNote($note);

        $this->em->persist($item);
        $this->em->flush();

        return $item;
    }

    private function reload(int $id): ?WatchlistItem
    {
        $this->em->clear();

        return $this->em->getRepository(WatchlistItem::class)->find($id);
    }

    public function testIndexIsOkForLoggedUser(): void
    {
        $this->createItem($this->owner, $this->movie);

        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist');

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'Inception');
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/watchlist');

        self::assertResponseRedirects('/login');
    }

    public function testIndexOnlyShowsOwnItems(): void
    {
        $this->createItem($this->other, $this->createMovie('Parasite'));

        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist');

        self::assertResponseStatusCodeSame(200);
        self::assertStringNotContainsString('Parasite', $this->client->getResponse()->getContent());
    }

    public function testDeleteViaGetIs405(): void
    {
        $item = $this->createItem($this->owner, $this->movie);

        $this->client->loginUser($this->owner);
        $this->client->request('GET', sprintf('/watchlist/%d/delete', $item->getId()));

        self::assertResponseStatusCodeSame(405);
    }

    public function testOtherUserCannotEditItem(): void
    {
        $item = $this->createItem($this->owner, $this->movie);

        $this->client->loginUser($this->other);
        $this->client->request('GET', sprintf('/watchlist/%d/edit', $item->getId()));

        self::assertResponseStatusCodeSame(403);
    }

    public function testOtherUserCannotDeleteItem(): void
    {
        $item = $this->createItem($this->owner, $this->movie);
        $id = $item->getId();

        $this->client->loginUser($this->other);
        $this->client->request('POST', sprintf('/watchlist/%d/delete', $id), ['_token' => 'invalide']);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->reload($id));
    }

    public function testOwnerCanAddMovieAndStatusIsComputed(): void
    {
        $second = $this->createMovie('Parasite');

        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist/new');

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Ajouter', [
            'watchlist_item[movie]' => (string) $second->getId(),
            'watchlist_item[progress]' => '100',
            'watchlist_item[note]' => 'Chef-d\'oeuvre',
        ]);

        self::assertResponseRedirects('/watchlist');

        $this->em->clear();
        $items = $this->em->getRepository(WatchlistItem::class)->findAll();
        self::assertCount(1, $items);
        self::assertSame(WatchlistItem::STATUS_WATCHED, $items[0]->getStatus());
    }

    public function testOwnerCanEditProgressAndStatusFollows(): void
    {
        $item = $this->createItem($this->owner, $this->movie);
        $id = $item->getId();

        $this->client->loginUser($this->owner);
        $this->client->request('GET', sprintf('/watchlist/%d/edit', $id));
        $this->client->submitForm('Mettre à jour', [
            'watchlist_item[progress]' => '50',
        ]);

        self::assertResponseRedirects('/watchlist');
        self::assertSame(WatchlistItem::STATUS_WATCHING, $this->reload($id)?->getStatus());
    }

    public function testOwnerCanDeleteOwnItem(): void
    {
        $item = $this->createItem($this->owner, $this->movie);
        $id = $item->getId();

        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist');
        $this->client->submitForm('Retirer');

        self::assertResponseRedirects('/watchlist');
        self::assertNull($this->reload($id));
    }

    public function testInvalidProgressIsRejected(): void
    {
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist/new');

        $this->client->submitForm('Ajouter', [
            'watchlist_item[movie]' => (string) $this->movie->getId(),
            'watchlist_item[progress]' => '150',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(WatchlistItem::class)->count([]));
    }

    public function testNoteIsEscapedAgainstXss(): void
    {
        $this->createItem($this->owner, $this->movie, 10, "<script>alert('XSS')</script>");

        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/watchlist');

        $content = $this->client->getResponse()->getContent();

        self::assertResponseStatusCodeSame(200);
        self::assertStringNotContainsString('<script>alert', $content);
        self::assertStringContainsString('&lt;script&gt;alert(', $content);
    }
}
