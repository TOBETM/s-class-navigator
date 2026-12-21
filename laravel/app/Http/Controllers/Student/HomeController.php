<?php

namespace App\Http\Controllers\Student;

use App\Domain\Ranking\StudentRanking;
use App\Http\Controllers\Controller;
use App\Models\EventAttendance;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $all = StudentRanking::students();
        $mine = $all->firstWhere('user.id', $user->id);
        $top = $all->take(10)->values();
        $clubRank = StudentRanking::clubs();
        $upcoming = $this->upcomingEvents($user);

        return view('student.home.index', [
            'user' => $user,
            'points' => StudentRanking::pointsFor($user),
            'mine' => $mine,
            'top' => $top,
            'clubRank' => $clubRank,
            'upcoming' => $upcoming,
        ]);
    }

    /**
     * @return Collection<int, TrainingEvent>
     */
    private function upcomingEvents(User $user): Collection
    {
        if ($user->club_id === null) {
            return collect();
        }

        $today = now()->toDateString();

        $attended = EventAttendance::query()
            ->where('user_id', $user->id)
            ->whereNotNull('clock_out')
            ->pluck('event_id');

        return TrainingEvent::query()
            ->where('club_id', $user->club_id)
            ->where(function ($q) use ($today, $attended) {
                $q->whereDate('date', '>=', $today)
                    ->orWhereNotIn('id', $attended);
            })
            ->whereNotIn('id', $attended)
            ->where(function ($q) use ($today) {
                $q->whereDate('date', '>', $today)
                    ->orWhereDate('date', $today);
            })
            ->whereNotIn('id', function ($q) use ($user) {
                $q->select('event_id')
                    ->from('event_attendances')
                    ->where('user_id', $user->id)
                    ->whereNotNull('clock_out');
            })
            ->with(['angkatan', 'club'])
            ->orderBy('date')
            ->orderBy('time')
            ->get()
            ->values();
    }
}
