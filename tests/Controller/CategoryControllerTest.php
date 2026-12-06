<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Tests\DatabaseWebTestCase;

final class CategoryControllerTest extends DatabaseWebTestCase
{
    private string $path = '/category/';

    protected function setUp(): void
    {
        parent::setUp();

        // Toute l'administration des catégories est réservée aux ROLE_ADMIN.
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));
    }

    private function categoryCount(): int
    {
        $this->em->clear();

        return $this->em->getRepository(Category::class)->count([]);
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
    }

    public function testNew(): void
    {
        $this->client->request('GET', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'category[name]' => 'Testing',
        ]);

        self::assertResponseRedirects('/category');
        self::assertSame(1, $this->categoryCount());
    }

    public function testNewWithBlankNameIsRejected(): void
    {
        $this->client->request('GET', sprintf('%snew', $this->path));

        $this->client->submitForm('Save', [
            'category[name]' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'obligatoire');
        self::assertSame(0, $this->categoryCount());
    }

    public function testShow(): void
    {
        $category = $this->createCategory('My Title');

        $this->client->request('GET', sprintf('%s%s', $this->path, $category->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorTextContains('body', 'My Title');
    }

    public function testEdit(): void
    {
        $category = $this->createCategory('Value');
        $id = $category->getId();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $id));

        $this->client->submitForm('Update', [
            'category[name]' => 'Something New',
        ]);

        self::assertResponseRedirects('/category');

        $this->em->clear();
        self::assertSame('Something New', $this->em->getRepository(Category::class)->find($id)?->getName());
    }

    public function testRemove(): void
    {
        $category = $this->createCategory('Value');

        $this->client->request('GET', sprintf('%s%s', $this->path, $category->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/category');
        self::assertSame(0, $this->categoryCount());
    }

    public function testCategoryWithMoviesCannotBeRemoved(): void
    {
        $category = $this->createCategory('Action');
        $this->createMovie('Heat', $category);

        $this->client->request('GET', sprintf('%s%s', $this->path, $category->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/category');
        self::assertSame(1, $this->categoryCount());
    }
}
