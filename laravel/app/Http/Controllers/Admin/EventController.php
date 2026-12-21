<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\CascadeImpact;
use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\Club;
use App\Models\EventAttendance;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = TrainingEvent::query()
            ->with(['angkatan', 'club'])
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->get();

        $impacts = $events
            ->mapWithKeys(fn (TrainingEvent $e) => [$e->id => CascadeImpact::forEvent($e)])
            ->all();

        return view('admin.events.index', compact('events', 'impacts'));
    }

    public function create(): View
    {
        $angkatans = Angkatan::orderBy('name')->get();
        $clubs = Club::with('angkatan')->orderBy('name')->get();

        if ($angkatans->isEmpty() || $clubs->isEmpty()) {
            return redirect()
                ->route('admin.angkatans.index')
                ->with('status', 'Tambahkan angkatan dan club dulu.');
        }

        return view('admin.events.create', compact('angkatans', 'clubs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEvent($request);

        if ($error = $this->clubMismatch($data['club_id'], $data['angkatan_id'])) {
            return back()->withErrors(['club_id' => $error], 'event');
        }

        TrainingEvent::create($data + [
            'clock_in_open' => false,
            'clock_out_open' => false,
        ]);

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Event dibuat.');
    }

    public function show(TrainingEvent $event): View
    {
        $event->load(['angkatan', 'club', 'questions']);

        $required = User::query()
            ->where('role', 'student')
            ->where('club_id', $event->club_id)
            ->orderBy('nim')
            ->get();

        $attendanceByUser = EventAttendance::query()
            ->where('event_id', $event->id)
            ->get()
            ->keyBy('user_id');

        $rows = $required->map(fn (User $u) => [
            'user' => $u,
            'attendance' => $attendanceByUser->get($u->id),
        ]);

        $nIn = $rows->filter(fn ($r) => $r['attendance']?->clock_in)->count();
        $nOut = $rows->filter(fn ($r) => $r['attendance']?->clock_out)->count();
        $done = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where(function ($q) {
                $q->whereNotNull('pre_submitted_at')->orWhereNotNull('post_submitted_at');
            })
            ->count();

        return view('admin.events.show', compact('event', 'rows', 'nIn', 'nOut', 'done'));
    }

    public function edit(TrainingEvent $event): View
    {
        return view('admin.events.edit', [
            'event' => $event,
            'angkatans' => Angkatan::orderBy('name')->get(),
            'clubs' => Club::with('angkatan')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, TrainingEvent $event): RedirectResponse
    {
        $data = $this->validateEvent($request);

        if ($error = $this->clubMismatch($data['club_id'], $data['angkatan_id'])) {
            return back()->withErrors(['club_id' => $error], 'event');
        }

        $event->update($data);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', 'Event diperbarui.');
    }

    public function destroy(TrainingEvent $event): RedirectResponse
    {
        DB::transaction(fn () => $event->delete());

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Event dihapus.');
    }

    public function toggleClockIn(TrainingEvent $event): RedirectResponse
    {
        $event->update(['clock_in_open' => ! $event->clock_in_open]);

        return back()->with(
            'status',
            'Clock In '.($event->clock_in_open ? 'dibuka' : 'ditutup').'.'
        );
    }

    public function toggleClockOut(TrainingEvent $event): RedirectResponse
    {
        $opening = ! $event->clock_out_open;

        $event->update([
            'clock_out_open' => $opening,
            'clock_in_open' => $opening ? false : $event->clock_in_open,
        ]);

        return back()->with(
            'status',
            $opening
                ? 'Clock Out dibuka. Clock In ditutup. Post-test terbuka.'
                : 'Clock Out ditutup.'
        );
    }

    /**
     * @return array{title: string, date: string, time: string, speaker: string, angkatan_id: int, club_id: int}
     */
    private function validateEvent(Request $request): array
    {
        $title = trim($request->string('title')->toString());
        $speaker = trim($request->string('speaker')->toString());
        $date = $request->string('date')->toString();
        $time = $request->string('time')->toString();

        Validator::make(
            [
                'title' => $title,
                'date' => $date,
                'time' => $time,
                'speaker' => $speaker,
                'angkatan_id' => $request->integer('angkatan_id'),
                'club_id' => $request->integer('club_id'),
            ],
            [
                'title' => ['required', 'string', 'max:100'],
                'date' => ['required', 'date'],
                'time' => ['required', 'date_format:H:i'],
                'speaker' => ['required', 'string', 'max:80'],
                'angkatan_id' => ['required', 'integer', 'exists:angkatans,id'],
                'club_id' => ['required', 'integer', 'exists:clubs,id'],
            ],
            [
                'title.required' => 'Judul wajib diisi.',
                'date.required' => 'Tanggal wajib diisi.',
                'time.required' => 'Jam wajib diisi.',
                'speaker.required' => 'Pembicara wajib diisi.',
                'angkatan_id.required' => 'Pilih angkatan.',
                'club_id.required' => 'Pilih club.',
            ]
        )->validateWithBag('event');

        return [
            'title' => $title,
            'date' => $date,
            'time' => $time,
            'speaker' => $speaker,
            'angkatan_id' => $request->integer('angkatan_id'),
            'club_id' => $request->integer('club_id'),
        ];
    }

    private function clubMismatch(int $clubId, int $angkatanId): ?string
    {
        $club = Club::find($clubId);

        if (! $club || (int) $club->angkatan_id !== $angkatanId) {
            return 'Club tidak sesuai dengan angkatan.';
        }

        return null;
    }
}
