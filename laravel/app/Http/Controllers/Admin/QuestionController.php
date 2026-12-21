<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventAttendance;
use App\Models\EventQuestion;
use App\Models\TrainingEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionController extends Controller
{
    public function store(Request $request, TrainingEvent $event): RedirectResponse
    {
        $text = trim($request->string('text')->toString());
        $options = [];

        for ($k = 0; $k < 4; $k++) {
            $options[$k] = trim($request->string('o'.$k)->toString());
        }

        $correct = $request->input('correct');

        Validator::make(
            ['text' => $text, 'correct' => $correct, 'options' => $options],
            [
                'text' => ['required', 'string', 'max:300'],
                'correct' => ['required', 'integer', 'in:0,1,2,3'],
                'options' => ['required', 'array', 'size:4'],
                'options.*' => ['required', 'string', 'max:150'],
            ],
            [
                'text.required' => 'Pertanyaan wajib diisi.',
                'correct.required' => 'Pilih jawaban benar.',
                'options.*.required' => 'Semua opsi wajib diisi.',
            ]
        )->validateWithBag('question');

        $lower = array_map(fn ($o) => mb_strtolower($o), $options);
        if (count(array_unique($lower)) < 4) {
            return back()->withErrors(['text' => 'Setiap opsi harus berbeda.'], 'question');
        }

        $nextPosition = ((int) $event->questions()->max('position')) + 1;

        EventQuestion::create([
            'event_id' => $event->id,
            'text' => $text,
            'options' => array_values($options),
            'correct_index' => (int) $correct,
            'position' => $nextPosition,
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', 'Soal ditambahkan.');
    }

    public function shuffle(TrainingEvent $event): RedirectResponse
    {
        $questions = $event->questions()->orderBy('position')->get();

        if ($questions->count() < 2) {
            return back()->with('status', 'Minimal 2 soal untuk di-shuffle.');
        }

        $oldOrder = $questions->pluck('id')->all();

        // Ulangi sampai urutannya benar-benar berubah.
        do {
            $shuffled = $questions->shuffle()->values();
        } while ($shuffled->pluck('id')->all() === $oldOrder);

        foreach ($shuffled as $index => $question) {
            $question->update(['position' => $index + 1]);
        }

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', 'Urutan soal diacak.');
    }

    public function destroy(TrainingEvent $event, EventQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->event_id === (int) $event->id, 404);

        $done = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where(function ($q) {
                $q->whereNotNull('pre_submitted_at')->orWhereNotNull('post_submitted_at');
            })
            ->count();

        $question->delete();

        $status = $done > 0
            ? 'Soal dihapus. '.$done.' peserta sudah mengerjakan — nilai mereka tidak dihitung ulang.'
            : 'Soal dihapus.';

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', $status);
    }
}