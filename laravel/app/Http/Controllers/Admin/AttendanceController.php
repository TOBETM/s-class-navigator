<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Attendance\AttendanceSummary;
use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\EventAttendance;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $angkatanId = $request->integer('angkatan_id') ?: null;
        $rows = AttendanceSummary::rows($angkatanId);
        $angkatans = Angkatan::orderBy('name')->get();

        return view('admin.attendance.index', compact('rows', 'angkatans', 'angkatanId'));
    }

    public function show(User $user): View
    {
        abort_unless($user->isStudent(), 404);

        $today = now()->toDateString();

        $events = TrainingEvent::query()
            ->where('club_id', $user->club_id)
            ->where(function ($q) use ($today, $user) {
                $q->whereDate('date', '<=', $today)
                    ->orWhereHas('attendances', fn ($a) => $a->where('user_id', $user->id));
            })
            ->with(['angkatan', 'club'])
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->get();

        $attendanceByEvent = EventAttendance::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('event_id');

        return view('admin.attendance.show', compact('user', 'events', 'attendanceByEvent'));
    }

    public function export(Request $request): StreamedResponse
    {
        $angkatanId = $request->integer('angkatan_id') ?: null;
        $rows = AttendanceSummary::rows($angkatanId);

        $filename = 'attendance-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NIM', 'Nama', 'Club', 'Event Diikuti', 'Event Wajib', 'Avg Pre', 'Avg Post']);

            foreach ($rows as $row) {
                $u = $row['user'];
                fputcsv($out, [
                    $u->nim,
                    $u->name,
                    $u->club?->name ?? '—',
                    $row['attended'],
                    $row['due'],
                    $row['avg_pre'] ?? '',
                    $row['avg_post'] ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
