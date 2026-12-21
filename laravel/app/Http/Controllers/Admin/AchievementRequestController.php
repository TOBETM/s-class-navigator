<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Achievement\AchievementFields;
use App\Domain\Achievement\AchievementScoring;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Angkatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $bag = 'edit'.$achievement->id;
        [$type, $status] = array_pad(explode('|', $request->string('type_status')->toString(), 2), 2, '');
        $request->merge(['type' => $type, 'status' => $status]);

        $data = $request->validateWithBag($bag, [
            'type' => ['required', Rule::in(AchievementFields::TYPES)],
            'status' => ['required', Rule::in(AchievementFields::for($type)['statuses'])],
            'name' => ['required', 'string', 'max:120'],
            'sub' => ['nullable', 'string', 'max:255'],
            'web_url' => ['nullable', 'max:255', 'url:http,https'],
            'scale' => [
                Rule::requiredIf(AchievementFields::hasScale($type)),
                'nullable',
                Rule::in(AchievementFields::SCALES),
            ],
        ]);

        if (! AchievementFields::hasScale($type)) {
            $data['scale'] = null;
        }

        // Poin dan catatan hanya bisa diubah setelah request direview.
        if ($achievement->state === 'accepted') {
            $data += $request->validateWithBag($bag, [
                'points' => ['required', 'integer', 'between:0,500'],
                'note' => ['required', 'string', 'max:1000'],
            ]);
        } elseif ($achievement->state === 'rejected') {
            $data += $request->validateWithBag($bag, [
                'note' => ['required', 'string', 'max:1000'],
            ]);
        }

        $achievement->update($data);

        return back()->with('status', 'Achievement diperbarui.');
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