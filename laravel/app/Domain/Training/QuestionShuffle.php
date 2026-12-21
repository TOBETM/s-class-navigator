<?php

namespace App\Domain\Training;

class QuestionShuffle
{
    public static function order(array $questions): array
    {
        $copy = array_values($questions);
        shuffle($copy);

        return $copy;
    }

    public static function score(array $questions, array $answers): array
    {
        $total = count($questions);

        if ($total === 0) {
            return ['score' => 0, 'right' => 0, 'total' => 0];
        }

        $right = 0;

        foreach ($questions as $question) {
            $chosen = $answers[(string) $question['id']] ?? null;

            if ($chosen !== null && (int) $chosen === (int) $question['correct_index']) {
                $right++;
            }
        }

        return [
            'score' => (int) round($right / $total * 100),
            'right' => $right,
            'total' => $total,
        ];
    }
}
