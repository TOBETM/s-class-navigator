<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Achievement\AchievementFields;
use App\Domain\Achievement\AchievementScoring;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Angkatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementRequestController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'pending');
        if (! in_array($tab, ['pending', 'accepted', 'rejected'], true)) {
            $tab = 'pending';
        }

        $angkatanId = $request->integer('angkatan_id') ?: null;

        $base = Achievement::query()
            ->with(['user.angkatan', 'user.club'])
            ->when($angkatanId !== null, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('angkatan_id', $angkatanId)));

        $counts = [
            'pending' => (clone $base)->where('state', 'pending')->count(),
            'accepted' => (clone $base)->where('state', 'accepted')->count(),
            'rejected' => (clone $base)->where('state', 'rejected')->count(),
        ];

        $achievements = (clone $base)
            ->where('state', $tab)
            ->orderByDesc('submitted_at')
            ->get();

        $angkatans = Angkatan::orderBy('name')->get();

        return view('admin.requests.index', compact('achievements', 'counts', 'tab', 'angkatans', 'angkatanId'));
    }

    public function accept(Request $request, Achievement $achievement): RedirectResponse
    {
        abort_unless($achievement->state === 'pending', 404);

        $suggested = AchievementScoring::suggest(
            $achievement->type,
            $achievement->status,
            $achievement->scale
        );

        $points = $request->integer('points');
        $note = trim($request->string('note')->toString());

        [$ok, $error] = AchievementScoring::validateReview($points, $note, $suggested, isReject: false);

        if (! $ok) {
            return back()->withErrors(['note' => $error], 'review');
        }

        if ($points < 0) {
            return back()->withErrors(['points' => 'Poin harus angka 0 atau lebih.'], 'review');
        }

        $finalNote = $note !== '' ? $note : 'Sesuai skala: '.$achievement->status
            .(AchievementFields::hasScale($achievement->type) && $achievement->scale
                ? ' × '.$achievement->scale
                : '');

        $achievement->update([
            'state' => 'accepted',
            'points' => $points,
            'note' => $finalNote,
            'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Achievement di-accept.');
    }

    public function reject(Request $request, Achievement $achievement): RedirectResponse
    {
        abort_unless($achievement->state === 'pending', 404);

        $note = trim($request->string('note')->toString());
        $suggested = AchievementScoring::suggest(
            $achievement->type,
            $achievement->status,
            $achievement->scale
        );

        [$ok, $error] = AchievementScoring::validateReview(0, $note, $suggested, isReject: true);

        if (! $ok) {
            return back()->withErrors(['note' => $error], 'review');
        }

        $achievement->update([
            'state' => 'rejected',
            'points' => 0,
            'note' => $note,
            'reviewed_at' => now(),
        ]);

        return back()->with('status', 'Achievement ditolak.');
    }

    public function proof(Achievement $achievement)
    {
        abort_unless($achievement->proof_path, 404);

        abort_unless(
            auth()->user()->isAdmin() || (int) auth()->id() === (int) $achievement->user_id,
            403
        );

        $path = storage_path('app/'.$achievement->proof_path);

        abort_unless(is_file($path), 404);

        return response()->download(
            $path,
            $achievement->proof_original_name ?: basename($achievement->proof_path)
        );
    }
}
