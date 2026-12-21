<?php

namespace App\Domain\Ranking;

use App\Models\Club;
use App\Models\User;
use Illuminate\Support\Collection;

class StudentRanking
{
    /**
     * Ranked students by accepted points (competition ranking: ties share rank).
     *
     * @return Collection<int, array{rank: int, user: User, points: int}>
     */
    public static function students(?int $angkatanId = null): Collection
    {
        $query = User::query()
            ->where('role', 'student')
            ->with(['angkatan', 'club'])
            ->withSum(['achievements' => fn ($q) => $q->where('state', 'accepted')], 'points');

        if ($angkatanId !== null) {
            $query->where('angkatan_id', $angkatanId);
        }

        $rows = $query->get()
            ->map(fn (User $u) => [
                'user' => $u,
                'points' => (int) ($u->achievements_sum_points ?? 0),
            ])
            ->sortBy([
                ['points', 'desc'],
                ['user.name', 'asc'],
            ])
            ->values();

        return self::assignRanks($rows, 'points', 'user.name');
    }

    /**
     * Ranked clubs by sum of member accepted points.
     *
     * @return Collection<int, array{rank: int, club: Club, points: int}>
     */
    public static function clubs(?int $angkatanId = null): Collection
    {
        $query = Club::query()->with('angkatan');

        if ($angkatanId !== null) {
            $query->where('angkatan_id', $angkatanId);
        }

        $clubIds = $query->pluck('id');

        $pointByClub = User::query()
            ->where('role', 'student')
            ->whereIn('club_id', $clubIds)
            ->withSum(['achievements' => fn ($q) => $q->where('state', 'accepted')], 'points')
            ->get()
            ->groupBy('club_id')
            ->map(fn ($users) => (int) $users->sum('achievements_sum_points'));

        $rows = Club::query()
            ->with('angkatan')
            ->whereIn('id', $clubIds)
            ->get()
            ->map(fn (Club $c) => [
                'club' => $c,
                'points' => (int) ($pointByClub[$c->id] ?? 0),
            ])
            ->sortBy([
                ['points', 'desc'],
                ['club.name', 'asc'],
            ])
            ->values();

        return self::assignRanks($rows, 'points', 'club.name');
    }

    public static function pointsFor(User $user): int
    {
        return (int) $user->achievements()
            ->where('state', 'accepted')
            ->sum('points');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  Collection<int, array<string, mixed>>
     * @return Collection<int, array<string, mixed>>
     */
    private static function assignRanks(Collection $rows, string $pointsKey, string $nameKey): Collection
    {
        $rank = 0;
        $previousPoints = null;

        return $rows->map(function (array $row, int $index) use (&$rank, &$previousPoints, $pointsKey) {
            $points = $row[$pointsKey];

            if ($index === 0 || $points !== $previousPoints) {
                $rank = $index + 1;
            }

            $previousPoints = $points;

            return ['rank' => $rank] + $row;
        })->values();
    }
}
