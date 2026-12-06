<?php

declare(strict_types=1);

namespace App\Service;

final class LegacyBoxOfficeService
{
    public function formatBadge(array $entry): string
    {
        $rawTag = $entry['tag'] ?? null;
        $tag = is_string($rawTag) ? strtoupper(trim($rawTag)) : '';
        $badge = $tag !== '' ? $tag : 'STANDARD';

        return '[' . $badge . '] ' . $entry['title'];
    }

    /**
     * @param array<int, int|float|null> $ratings
     */
    public function calculateAverageRating(array $ratings): float
    {
        $validRatings = array_values(array_filter(
            $ratings,
            static fn (int|float|null $rating): bool => $rating !== null
        ));

        if ($validRatings === []) {
            return 0.0;
        }

        $average = array_sum($validRatings) / count($validRatings);

        return round($average, 1);
    }

    public function calculateTicketPrice(float $basePrice, int $age, bool $isMember): float
    {
        $price = $basePrice;

        if ($age < 18 || $age >= 65) {
            $price *= 0.75;
        }

        if ($isMember) {
            $price *= 0.80;
        }

        return round($price, 2);
    }
}