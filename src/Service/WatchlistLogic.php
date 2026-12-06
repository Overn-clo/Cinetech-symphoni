<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\WatchlistItem;

/**
 * Logique métier de la Watchlist : statut automatique et taux de complétion.
 */
final class WatchlistLogic
{
    /**
     * Règle : 0 % = à voir, 100 % ou plus = vu, entre les deux = en cours.
     */
    public function resolveStatus(int $progress): string
    {
        return match (true) {
            $progress <= 0 => WatchlistItem::STATUS_TO_WATCH,
            $progress >= 100 => WatchlistItem::STATUS_WATCHED,
            default => WatchlistItem::STATUS_WATCHING,
        };
    }

    /**
     * Pourcentage de films "vus" dans la liste (arrondi à 1 décimale), 0.0 si la liste est vide.
     *
     * @param list<string> $statuses
     */
    public function completionRate(array $statuses): float
    {
        if ($statuses === []) {
            return 0.0;
        }

        $watched = count(array_filter(
            $statuses,
            static fn (string $status): bool => $status === WatchlistItem::STATUS_WATCHED
        ));

        return round($watched / count($statuses) * 100, 1);
    }
}
