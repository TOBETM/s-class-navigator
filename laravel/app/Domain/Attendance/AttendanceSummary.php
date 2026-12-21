<?php

namespace App\Domain\Attendance;

use App\Models\EventAttendance;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Support\Collection;

class AttendanceSummary
{
    /**
     * Per-student attendance rows for the admin attendance table.
     *
     * @return Collection<int, array{user: User, attended: int, due: int, avg_pre: ?int, avg_post: ?int}>
     */
    public static function rows(?int $angkatanId = null): Collection
    {
        $today = now()->toDateString();

        $students = User::query()
            ->where('role', 'student')
            ->with(['angkatan', 'club'])
            ->when($angkatanId !== null, fn ($q) => $q->where('angkatan_id', $angkatanId))
            ->orderBy('nim')
            ->get();

        $studentIds = $students->pluck('id');

        $attendances = EventAttendance::query()
            ->whereIn('user_id', $studentIds)
            ->whereNotNull('clock_in')
            ->with('event')
            ->get()
            ->groupBy('user_id');

        $dueByClub = TrainingEvent::query()
            ->whereDate('date', '<=', $today)
            ->get()
            ->groupBy('club_id')
            ->map(fn ($events) => $events->count());

        return $students->map(function (User $u) use ($attendances, $dueByClub) {
            $mine = $attendances->get($u->id) ?? collect();
            $attended = $mine->count();
            $due = max((int) ($dueByClub[$u->club_id] ?? 0), $attended);

            return [
                'user' => $u,
                'attended' => $attended,
                'due' => $due,
                'avg_pre' => self::average($mine->pluck('pre_score')->all()),
                'avg_post' => self::average($mine->pluck('post_score')->all()),
            ];
        })->values();
    }

    /**
     * @param  list<int|null>  $scores
     */
    private static function average(array $scores): ?int
    {
        $scores = array_values(array_filter($scores, fn ($s) => $s !== null));

        if ($scores === []) {
            return null;
        }

        return (int) round(array_sum($scores) / count($scores));
    }
}
