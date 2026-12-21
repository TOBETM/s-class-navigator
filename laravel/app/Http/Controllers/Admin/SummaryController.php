<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Ranking\StudentRanking;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Angkatan;
use App\Models\EventAttendance;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SummaryController extends Controller
{
    public function index(Request $request): View
    {
        $angkatanId = $request->integer('angkatan_id') ?: null;
        $today = now()->toDateString();

        $studentQuery = User::query()->where('role', 'student');
        $eventQuery = TrainingEvent::query();

        if ($angkatanId !== null) {
            $studentQuery->where('angkatan_id', $angkatanId);
            $eventQuery->where('angkatan_id', $angkatanId);
        }

        $students = $studentQuery->get();
        $studentIds = $students->pluck('id');

        $achievements = Achievement::query()
            ->whereIn('user_id', $studentIds)
            ->with('user')
            ->get();

        $accepted = $achievements->where('state', 'accepted');
        $pending = $achievements->where('state', 'pending')->sortBy('submitted_at');
        $totalPoints = (int) $accepted->sum('points');

        $events = $eventQuery->with(['angkatan', 'club'])->get();
        $upcoming = $events->where('date', '>=', $today)->count();

        $eventList = $events
            ->sortByDesc(fn ($e) => $e->date.' '.$e->time)
            ->take(5)
            ->values();

        $recent = EventAttendance::query()
            ->whereNotNull('clock_in')
            ->whereIn('user_id', $studentIds)
            ->with(['user', 'event'])
            ->orderByDesc('clock_in')
            ->take(5)
            ->get();

        $studentRank = StudentRanking::students($angkatanId);
        $clubRank = StudentRanking::clubs($angkatanId);

        $byType = [
            'competition' => $accepted->where('type', 'competition'),
            'paper' => $accepted->where('type', 'paper'),
            'product' => $accepted->where('type', 'product'),
        ];

        $statusCounts = function (Collection $list, string $status): int {
            return $list->where('status', $status)->count();
        };

        $angkatans = Angkatan::orderBy('name')->get();

        return view('admin.summary.index', [
            'angkatans' => $angkatans,
            'angkatanId' => $angkatanId,
            'totalAchievements' => $accepted->count(),
            'totalRequests' => $achievements->count(),
            'totalPoints' => $totalPoints,
            'studentCount' => $students->count(),
            'pendingCount' => $pending->count(),
            'pending' => $pending->take(4)->values(),
            'eventCount' => $events->count(),
            'upcomingCount' => $upcoming,
            'eventList' => $eventList,
            'recent' => $recent,
            'studentRank' => $studentRank->take(10)->values(),
            'clubRank' => $clubRank,
            'byType' => $byType,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function exportRanking(Request $request): StreamedResponse
    {
        $angkatanId = $request->integer('angkatan_id') ?: null;
        $rows = StudentRanking::students($angkatanId);

        $filename = 'ranking-mahasiswa-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Rank', 'NIM', 'Nama', 'Club', 'Angkatan', 'Poin']);

            foreach ($rows as $row) {
                $u = $row['user'];
                fputcsv($out, [
                    $row['rank'],
                    $u->nim,
                    $u->name,
                    $u->club?->name ?? '—',
                    $u->angkatan?->name ?? '—',
                    $row['points'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
