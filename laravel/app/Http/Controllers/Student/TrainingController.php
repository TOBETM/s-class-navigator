<?php

namespace App\Http\Controllers\Student;

use App\Domain\Training\QuestionShuffle;
use App\Http\Controllers\Controller;
use App\Models\EventAttendance;
use App\Models\EventFeedback;
use App\Models\EventQuestion;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $all = $this->eventsFor($user);
        $today = now()->toDateString();

        $attendance = EventAttendance::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('event_id');

        $past = fn (TrainingEvent $e): bool => $e->date->toDateString() < $today
            || (isset($attendance[$e->id]) && $attendance[$e->id]->clock_out !== null);

        $upcoming = $all->filter(fn ($e) => ! $past($e))
            ->sortBy(fn ($e) => $e->date->toDateString().' '.$e->time)
            ->values();

        $history = $all->filter($past)
            ->sortByDesc(fn ($e) => $e->date->toDateString().' '.$e->time)
            ->values();

        return view('student.trainings.index', compact('upcoming', 'history', 'attendance'));
    }

    public function show(TrainingEvent $event): View
    {
        /** @var User $user */
        $user = auth()->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        $feedback = $attendance
            ? EventFeedback::query()
                ->where('event_attendance_id', $attendance->id)
                ->first()
            : null;

        $questions = $event->questions()->orderBy('position')->get();
        // Urutan mengikuti posisi yang diatur admin (tombol Shuffle Soal).
            $shuffled = $questions->map(fn (EventQuestion $q) => [
                'id' => $q->id,
                'text' => $q->text,
                'options' => $q->options,
                'correct_index' => $q->correct_index,
            ])->all();

        $canClockIn = $attendance === null && $event->clock_in_open;
        $canTakePre = $attendance !== null && $attendance->pre_submitted_at === null && $questions->isNotEmpty();
        $canTakePost = $attendance !== null
            && $event->clock_out_open
            && $attendance->post_submitted_at === null
            && $questions->isNotEmpty();
        $canFeedback = $attendance !== null
            && $attendance->post_submitted_at !== null
            && $feedback === null;
        $canClockOut = $attendance !== null
            && $event->clock_out_open
            && $attendance->clock_out === null
            && $attendance->post_submitted_at !== null
            && $feedback !== null;

        $isPast = $event->date->toDateString() < now()->toDateString();

        return view('student.trainings.show', [
            'event' => $event,
            'attendance' => $attendance,
            'feedback' => $feedback,
            'questions' => $questions,
            'shuffled' => $shuffled,
            'canClockIn' => $canClockIn,
            'canTakePre' => $canTakePre,
            'canTakePost' => $canTakePost,
            'canFeedback' => $canFeedback,
            'canClockOut' => $canClockOut,
            'isPast' => $isPast,
        ]);
    }

    public function clockIn(TrainingEvent $event): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        if (! $event->clock_in_open) {
            return back()->withErrors(['clock' => 'Clock In belum dibuka admin.'], 'action');
        }

        $exists = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['clock' => 'Kamu sudah clock in.'], 'action');
        }

        EventAttendance::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'clock_in' => now(),
        ]);

        return redirect()
            ->route('student.trainings.show', $event)
            ->with('status', 'Clock In tercatat. Kerjakan pre-test.');
    }

    public function submitPreTest(Request $request, TrainingEvent $event): RedirectResponse
    {
        return $this->submitTest($request, $event, 'pre');
    }

    public function submitPostTest(Request $request, TrainingEvent $event): RedirectResponse
    {
        return $this->submitTest($request, $event, 'post');
    }

    public function submitFeedback(Request $request, TrainingEvent $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        abort_unless($attendance->post_submitted_at !== null, 403);

        if ($attendance->clock_out !== null) {
            return back()->withErrors(['feedback' => 'Clock out sudah selesai.'], 'feedback');
        }

        $scales = [
            'scale_objectives',
            'scale_applicable',
            'scale_structured',
            'scale_engaged',
            'scale_materials',
        ];

        $data = Validator::make(
            $request->all(),
            [
                'mode' => ['required', 'in:onsite,online'],
                ...array_combine($scales, array_fill(0, 5, ['required', 'integer', 'between:1,6'])),
                'comment_content' => ['nullable', 'string', 'max:1000'],
                'comment_facility' => ['nullable', 'string', 'max:1000'],
                'topic_recommendation' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'mode.required' => 'Pilih mode pelaksanaan.',
                'mode.in' => 'Mode tidak valid.',
            ]
        )->validateWithBag('feedback');

        $exists = EventFeedback::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            return back()->with('status', 'Feedback sudah terkirim.');
        }

        EventFeedback::create($data + [
            'event_attendance_id' => $attendance->id,
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        return redirect()
            ->route('student.trainings.show', $event)
            ->with('status', 'Feedback terkirim. Kamu sekarang bisa Clock Out.');
    }

    public function clockOut(TrainingEvent $event): View
    {
        /** @var User $user */
        $user = auth()->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $feedback = EventFeedback::query()
            ->where('event_attendance_id', $attendance->id)
            ->first();

        abort_unless(
            $event->clock_out_open
            && $attendance->clock_out === null
            && $attendance->post_submitted_at !== null
            && $feedback !== null,
            403
        );

        return view('student.trainings.clock-out', compact('event', 'attendance'));
    }

    public function submitClockOut(Request $request, TrainingEvent $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $feedback = EventFeedback::query()
            ->where('event_attendance_id', $attendance->id)
            ->exists();

        abort_unless(
            $event->clock_out_open
            && $attendance->clock_out === null
            && $attendance->post_submitted_at !== null
            && $feedback,
            403
        );

        $raw = trim($request->string('form_json')->toString());

        if ($raw === '') {
            return back()->withErrors(['form_json' => 'Isi form clock out (JSON).'], 'clockout');
        }

        $decoded = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return back()->withErrors(['form_json' => 'Form harus berupa JSON yang valid.'], 'clockout');
        }

        DB::transaction(function () use ($attendance, $decoded) {
            $attendance->update([
                'clock_out' => now(),
                'clock_out_form' => $decoded,
                'clock_out_form_submitted_at' => now(),
            ]);
        });

        return redirect()
            ->route('student.trainings.show', $event)
            ->with('status', 'Clock Out tercatat.');
    }

    private function submitTest(Request $request, TrainingEvent $event, string $kind): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless((int) $event->club_id === (int) $user->club_id, 403);

        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($kind === 'pre') {
            abort_unless($attendance->pre_submitted_at === null, 409);
        } else {
            abort_unless($event->clock_out_open, 403);
            abort_unless($attendance->post_submitted_at === null, 409);
        }

        $questions = $event->questions()->orderBy('position')->get();

        if ($questions->isEmpty()) {
            return back()->withErrors(['test' => 'Admin belum menambahkan soal.'], 'test');
        }

        $answers = [];
        $validatorRules = [];
        $messages = [];

        foreach ($questions as $question) {
            $key = 'q_'.$question->id;
            $answers[$key] = $request->input($key);
            $validatorRules[$key] = ['required', 'integer', 'in:0,1,2,3'];
            $messages[$key.'.required'] = 'Jawab semua soal.';
            $messages[$key.'.in'] = 'Jawaban tidak valid.';
        }

        Validator::make($request->all(), $validatorRules, $messages)->validateWithBag('test');

        $scoreInput = [];
        foreach ($questions as $question) {
            $scoreInput[] = [
                'id' => $question->id,
                'correct_index' => $question->correct_index,
            ];
        }

        $normalized = [];
        foreach ($answers as $key => $value) {
            $id = substr($key, 2);
            $normalized[$id] = (int) $value;
        }

        $result = QuestionShuffle::score($scoreInput, $normalized);

        $column = $kind === 'pre' ? 'pre' : 'post';

        $attendance->update([
            $column.'_answers' => $normalized,
            $column.'_score' => $result['score'],
            $column.'_submitted_at' => now(),
        ]);

        $label = $kind === 'pre' ? 'Pre-test' : 'Post-test';

        return redirect()
            ->route('student.trainings.show', $event)
            ->with('status', $label.' terkirim. Nilai: '.$result['score']);
    }

    /**
     * @return Collection<int, TrainingEvent>
     */
    private function eventsFor(User $user)
    {
        if ($user->club_id === null) {
            return collect();
        }

        return TrainingEvent::query()
            ->where('club_id', $user->club_id)
            ->with(['angkatan', 'club'])
            ->get();
    }
}