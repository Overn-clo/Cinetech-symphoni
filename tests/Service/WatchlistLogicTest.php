<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\WatchlistItem;
use App\Service\WatchlistLogic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WatchlistLogicTest extends TestCase
{
    private WatchlistLogic $logic;

    protected function setUp(): void
    {
        $this->logic = new WatchlistLogic();
    }

    #[DataProvider('statusProvider')]
    public function testResolveStatus(int $progress, string $expected): void
    {
        $this->assertSame($expected, $this->logic->resolveStatus($progress));
    }

    public static function statusProvider(): array
    {
        return [
            'négatif' => [-5, WatchlistItem::STATUS_TO_WATCH],
            'zéro' => [0, WatchlistItem::STATUS_TO_WATCH],
            'un pour cent' => [1, WatchlistItem::STATUS_WATCHING],
            'moitié' => [50, WatchlistItem::STATUS_WATCHING],
            '99 pour cent' => [99, WatchlistItem::STATUS_WATCHING],
            'cent' => [100, WatchlistItem::STATUS_WATCHED],
            'au-delà de cent' => [150, WatchlistItem::STATUS_WATCHED],
        ];
    }

    /**
     * @param list<string> $statuses
     */
    #[DataProvider('rateProvider')]
    public function testCompletionRate(array $statuses, float $expected): void
    {
        $this->assertSame($expected, $this->logic->completionRate($statuses));
    }

    public static function rateProvider(): array
    {
        return [
            'liste vide' => [[], 0.0],
            'aucun vu' => [['to_watch', 'watching'], 0.0],
            'moitié vue' => [['watched', 'to_watch'], 50.0],
            'un sur trois' => [['watched', 'watching', 'to_watch'], 33.3],
            'deux sur trois' => [['watched', 'watched', 'to_watch'], 66.7],
            'tout vu' => [['watched', 'watched'], 100.0],
        ];
    }
}
