<?php

namespace App\Http\Controllers\Student;

use App\Domain\Achievement\AchievementFields;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $tab = $request->query('tab', 'pending');
        if (! in_array($tab, ['pending', 'accepted', 'rejected'], true)) {
            $tab = 'pending';
        }

        $all = Achievement::query()
            ->where('user_id', $user->id)
            ->orderByDesc('submitted_at')
            ->get();

        $counts = [
            'pending' => $all->where('state', 'pending')->count(),
            'accepted' => $all->where('state', 'accepted')->count(),
            'rejected' => $all->where('state', 'rejected')->count(),
        ];

        $achievements = $all->where('state', $tab)->values();

        return view('student.achievements.index', compact('achievements', 'counts', 'tab'));
    }

    public function create(): View
    {
        return view('student.achievements.create', [
            'fields' => AchievementFields::all(),
            'scales' => AchievementFields::SCALES,
            'achievement' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $this->validateAchievement($request, isNew: true);

        $path = $this->storeProof($request, $user);

        if ($path === null) {
            return back()->withErrors(['proof' => 'Unggah file bukti.'], 'achievement');
        }

        Achievement::create($data + [
            'user_id' => $user->id,
            'state' => 'pending',
            'points' => 0,
            'note' => null,
            'proof_path' => $path['path'],
            'proof_original_name' => $path['original'],
            'proof_size' => $path['size'],
            'submitted_at' => now(),
            'reviewed_at' => null,
        ]);

        return redirect()
            ->route('student.achievements.index')
            ->with('status', 'Achievement diajukan. Menunggu review.');
    }

    public function edit(Achievement $achievement): View
    {
        $this->authorizeOwn($achievement);
        abort_unless($achievement->state === 'rejected', 404);

        return view('student.achievements.create', [
            'fields' => AchievementFields::all(),
            'scales' => AchievementFields::SCALES,
            'achievement' => $achievement,
        ]);
    }

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->authorizeOwn($achievement);
        abort_unless($achievement->state === 'rejected', 404);

        $data = $this->validateAchievement($request, isNew: false);

        $proof = null;
        if ($request->hasFile('proof')) {
            $proof = $this->storeProof($request, $achievement->user);

            if ($proof === null) {
                return back()->withErrors(['proof' => 'Unggah file bukti PDF, JPG, atau PNG (maks 2 MB).'], 'achievement');
            }
        }

        $payload = $data + [
            'state' => 'pending',
            'points' => 0,
            'note' => null,
            'submitted_at' => now(),
            'reviewed_at' => null,
        ];

        if ($proof !== null) {
            if ($achievement->proof_path) {
                Storage::disk('local')->delete($achievement->proof_path);
            }

            $payload += [
                'proof_path' => $proof['path'],
                'proof_original_name' => $proof['original'],
                'proof_size' => $proof['size'],
            ];
        }

        $achievement->update($payload);

        return redirect()
            ->route('student.achievements.index')
            ->with('status', 'Diajukan ulang. Menunggu review.');
    }

    public function proof(Achievement $achievement)
    {
        $this->authorizeOwn($achievement);

        abort_unless($achievement->proof_path, 404);

        $path = storage_path('app/'.$achievement->proof_path);
        abort_unless(is_file($path), 404);

        return response()->download(
            $path,
            $achievement->proof_original_name ?: basename($achievement->proof_path)
        );
    }

    private function authorizeOwn(Achievement $achievement): void
    {
        abort_unless((int) $achievement->user_id === (int) auth()->id(), 403);
    }

    /**
     * @return array{type: string, name: string, sub: ?string, web_url: ?string, scale: ?string, status: string}
     */
    private function validateAchievement(Request $request, bool $isNew): array
    {
        $type = $request->string('type')->toString();
        $name = trim($request->string('name')->toString());
        $sub = trim($request->string('sub')->toString());
        $web = trim($request->string('web_url')->toString());
        $scale = $request->string('scale')->toString();
        $status = $request->string('status')->toString();

        if (! in_array($type, AchievementFields::TYPES, true)) {
            $type = 'competition';
        }

        $fields = AchievementFields::for($type);

        $rules = [
            'type' => ['required', 'string', 'in:'.implode(',', AchievementFields::TYPES)],
            'name' => ['required', 'string', 'max:120'],
            'status' => ['required', 'string', 'in:'.implode(',', $fields['statuses'])],
        ];

        $messages = [
            'type.required' => 'Pilih tipe pencapaian.',
            'name.required' => 'Nama wajib diisi.',
            'status.required' => 'Pilih status.',
            'status.in' => 'Status tidak valid untuk tipe ini.',
        ];

        if ($fields['scale'] !== null) {
            $rules['scale'] = ['required', 'string', 'in:'.implode(',', AchievementFields::SCALES)];
            $messages['scale.required'] = 'Pilih skala.';
        } else {
            $scale = null;
        }

        if ($web !== '') {
            $rules['web_url'] = ['nullable', 'string', 'max:255', 'url:http,https'];
            $messages['web_url.url'] = 'Website harus diawali http:// atau https://';
        }

        if ($isNew) {
            $rules['proof'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
            $messages['proof.required'] = 'Unggah file bukti.';
            $messages['proof.mimes'] = 'Bukti harus berupa PDF, JPG, atau PNG.';
            $messages['proof.max'] = 'Ukuran bukti maksimal 2 MB.';
        } else {
            $rules['proof'] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
            $messages['proof.mimes'] = 'Bukti harus berupa PDF, JPG, atau PNG.';
            $messages['proof.max'] = 'Ukuran bukti maksimal 2 MB.';
        }

        Validator::make(
            [
                'type' => $type,
                'name' => $name,
                'scale' => $scale,
                'status' => $status,
                'web_url' => $web,
                'proof' => $request->file('proof'),
            ],
            $rules,
            $messages
        )->validateWithBag('achievement');

        return [
            'type' => $type,
            'name' => $name,
            'sub' => $sub === '' ? null : $sub,
            'web_url' => $web === '' ? null : $web,
            'scale' => $scale === '' ? null : $scale,
            'status' => $status,
        ];
    }

    /**
     * @return array{path: string, original: string, size: int}|null
     */
    private function storeProof(Request $request, User $user): ?array
    {
        $file = $request->file('proof');

        if (! $file || ! $file->isValid()) {
            return null;
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return null;
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            return null;
        }

        $dir = 'achievements/'.$user->id;
        $filename = Str::uuid().'.'.$ext;
        $path = $file->storeAs($dir, $filename, 'local');

        if ($path === false) {
            return null;
        }

        return [
            'path' => $path,
            'original' => $file->getClientOriginalName(),
            'size' => (int) $file->getSize(),
        ];
    }
}
