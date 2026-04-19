<?php

declare(strict_types=1);

namespace App\Service;

final class DifficultyRatingCalculator
{
    // Anchored to Lufia 2 data: Moth (weakest, DR=1) and No Core (final boss, DR=30)
    private const float LOG_MIN = 3.831;
    private const float LOG_MAX = 7.800;

    public static function compute(int $maxHp, int $atk, int $def, int $agi): int
    {
        $raw = $maxHp * 0.4 + $atk * 1.5 + $def * 1.0 + $agi * 0.5;

        if ($raw <= 0.0) {
            return 1;
        }

        $normalized = (\log($raw) - self::LOG_MIN) / (self::LOG_MAX - self::LOG_MIN);

        return max(1, (int) round(1 + $normalized * 29));
    }
}
