<?php

namespace App\Domain\Master;

use App\Models\Achievement;
use App\Models\Angkatan;
use App\Models\Club;
use App\Models\EventAttendance;
use App\Models\EventQuestion;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class CascadeImpact
{
    /**
     * Counts of dependent rows that disappear when this angkatan is deleted.
     *
     * @return array<string, int>
     */
    public static function forAngkatan(Angkatan $angkatan): array
    {
        $clubIds = $angkatan->clubs()->pluck('id');
        $eventIds = self::eventIdsForAngkatan($angkatan, $clubIds);
        $studentIds = User::query()
            ->where('role', 'student')
            ->whereIn('club_id', $clubIds)
            ->pluck('id');

        return self::pack($clubIds->count(), $studentIds, $eventIds);
    }

    /**
     * Counts of dependent rows that disappear when this club is deleted.
     *
     * @return array<string, int>
     */
    public static function forClub(Club $club): array
    {
        $studentIds = User::query()
            ->where('role', 'student')
            ->where('club_id', $club->id)
            ->pluck('id');
        $eventIds = TrainingEvent::query()
            ->where('club_id', $club->id)
            ->pluck('id');

        return self::pack(0, $studentIds, $eventIds, includeClub: false);
    }

    /**
     * Counts of dependent rows that disappear when this event is deleted.
     *
     * @return array<string, int>
     */
    public static function forEvent(TrainingEvent $event): array
    {
        return [
            'soal' => EventQuestion::where('event_id', $event->id)->count(),
            'data kehadiran' => EventAttendance::where('event_id', $event->id)->count(),
        ];
    }

    /**
     * Prototype-style sentence: "2 club, 15 mahasiswa, 3 event".
     *
     * @param  array<string, int>  $counts
     */
    public static function format(array $counts): string
    {
        $parts = [];

        foreach ($counts as $label => $n) {
            if ($n > 0) {
                $parts[] = $n.' '.$label;
            }
        }

        return $parts === [] ? 'tidak ada data turunan' : implode(', ', $parts);
    }

    /**
     * Dependent rows removed with a user (prototype excludes the "mahasiswa" count itself).
     *
     * @return array<string, int>
     */
    public static function forUser(User $user): array
    {
        return [
            'data kehadiran' => EventAttendance::where('user_id', $user->id)->count(),
            'achievement' => Achievement::where('user_id', $user->id)->count(),
        ];
    }

    /**
     * @param  Collection<int, int>  $clubIds
     * @return Collection<int, int>
     */
    private static function eventIdsForAngkatan(Angkatan $angkatan, Collection $clubIds): Collection
    {
        return TrainingEvent::query()
            ->where('angkatan_id', $angkatan->id)
            ->orWhereIn('club_id', $clubIds)
            ->pluck('id');
    }

    /**
     * @param  Collection<int, int>  $studentIds
     * @param  Collection<int, int>  $eventIds
     * @return array<string, int>
     */
    private static function pack(int $clubCount, Collection $studentIds, Collection $eventIds, bool $includeClub = true): array
    {
        $counts = [];

        if ($includeClub) {
            $counts['club'] = $clubCount;
        }

        $counts['mahasiswa'] = $studentIds->count();
        $counts['event'] = $eventIds->count();
        $counts['soal'] = EventQuestion::whereIn('event_id', $eventIds)->count();
        $counts['data kehadiran'] = EventAttendance::whereIn('event_id', $eventIds)->count();
        $counts['achievement'] = Achievement::whereIn('user_id', $studentIds)->count();

        return $counts;
    }
}
