<?php

namespace App\Domain\Achievement;

class AchievementScoring
{
    private const BASE_POINTS = [
        'competition' => [
            'partisipan' => 3,
            'semifinalis' => 6,
            'finalis' => 10,
            'juara 3' => 15,
            'juara 2' => 20,
            'juara 1' => 25,
            'others' => 3,
        ],
        'paper' => [
            'submitted' => 5,
            'accepted' => 15,
            'presented' => 25,
        ],
        'product' => [
            'draft' => 5,
            'selesai' => 12,
            'dirilis' => 25,
        ],
    ];

    private const SCALE_MULTIPLIER = [
        'internal' => 1,
        'nasional' => 2,
        'internasional' => 3,
    ];

    public static function basePoints(string $type, string $status): int
    {
        return self::BASE_POINTS[$type][$status] ?? 0;
    }

    public static function scaleMultiplier(string $type, ?string $scale): int
    {
        if ($type === 'product') {
            return 1;
        }

        return self::SCALE_MULTIPLIER[$scale ?? ''] ?? 1;
    }

    public static function suggest(string $type, string $status, ?string $scale): int
    {
        return self::basePoints($type, $status) *
        self::scaleMultiplier($type, $scale);
    }

    public static function validateReview(int $points, string $note, int $suggested, bool $isReject): array
    {
        $note = trim($note);

        if ($isReject && $note === '') {
            return [false, 'Reject wajib mengisi catatan.'];
        }

        if (! $isReject && $points !== $suggested && $note === '') {
            return [false, 'Override poin wajib mengisi alasan (catatan)'];
        }

        return [true, null];
    }
}
