<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\CascadeImpact;
use App\Domain\User\BulkImport;
use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $angkatanId = $request->integer('angkatan_id') ?: null;
        $q = trim((string) $request->query('q', ''));

        $query = User::query()
            ->where('role', 'student')
            ->with(['angkatan', 'club'])
            ->withSum(['achievements' => fn ($query) => $query->where('state', 'accepted')], 'points')
            ->orderBy('nim');

        if ($angkatanId !== null) {
            $query->where('angkatan_id', $angkatanId);
        }

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('nim', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $users = $query->get();
        $angkatans = Angkatan::orderBy('name')->get();

        $impacts = $users
            ->mapWithKeys(fn (User $u) => [$u->id => CascadeImpact::forUser($u)])
            ->all();

        return view('admin.users.index', compact('users', 'angkatans', 'angkatanId', 'q', 'impacts'));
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

        return view('admin.users.create', compact('angkatans', 'clubs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateUser($request);

        $club = Club::find($data['club_id']);
        if (! $club || (int) $club->angkatan_id !== (int) $data['angkatan_id']) {
            return back()->withErrors(['club_id' => 'Club tidak sesuai dengan angkatan.'], 'user');
        }

        if ($dupe = $this->findDuplicate($data['nim'], $data['email'])) {
            return back()->withErrors(['nim' => 'NIM atau email sudah dipakai '.$dupe->name.'.'], 'user');
        }

        User::create([
            'nim' => $data['nim'],
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => $data['nim'],
            'role' => 'student',
            'angkatan_id' => $data['angkatan_id'],
            'club_id' => $data['club_id'],
            'must_change_password' => true,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'User ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->isStudent(), 404);

        return view('admin.users.edit', [
            'user' => $user,
            'angkatans' => Angkatan::orderBy('name')->get(),
            'clubs' => Club::with('angkatan')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStudent(), 404);

        $data = $this->validateUser($request, $user);

        $club = Club::find($data['club_id']);
        if (! $club || (int) $club->angkatan_id !== (int) $data['angkatan_id']) {
            return back()->withErrors(['club_id' => 'Club tidak sesuai dengan angkatan.'], 'user');
        }

        if ($dupe = $this->findDuplicate($data['nim'], $data['email'], $user->id)) {
            return back()->withErrors(['nim' => 'NIM atau email sudah dipakai '.$dupe->name.'.'], 'user');
        }

        $user->update([
            'nim' => $data['nim'],
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'angkatan_id' => $data['angkatan_id'],
            'club_id' => $data['club_id'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'User diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isStudent(), 404);

        DB::transaction(fn () => $user->delete());

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'User dihapus.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_unless($user->isStudent(), 404);

        $user->update([
            'password' => $user->nim,
            'must_change_password' => true,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Password direset ke NIM.');
    }

    public function createBulk(): View
    {
        $angkatans = Angkatan::orderBy('name')->get();
        $clubs = Club::with('angkatan')->orderBy('name')->get();

        if ($angkatans->isEmpty() || $clubs->isEmpty()) {
            return redirect()
                ->route('admin.angkatans.index')
                ->with('status', 'Tambahkan angkatan dan club dulu.');
        }

        return view('admin.users.bulk', compact('angkatans', 'clubs'));
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $request->validate([
            'lines' => ['required', 'string'],
            'angkatan_id' => ['required', 'integer', 'exists:angkatans,id'],
            'club_id' => ['required', 'integer', 'exists:clubs,id'],
        ], [
            'lines.required' => 'Masukkan data mahasiswa.',
        ], [
            'lines' => 'data',
            'angkatan_id' => 'angkatan',
            'club_id' => 'club',
        ]);

        $angkatanId = $request->integer('angkatan_id');
        $clubId = $request->integer('club_id');

        $club = Club::find($clubId);
        if (! $club || (int) $club->angkatan_id !== $angkatanId) {
            return back()->withErrors(['club_id' => 'Club tidak sesuai dengan angkatan.'], 'bulk');
        }

        $existingNims = User::pluck('nim')->all();
        $existingEmails = User::pluck('email')->all();

        $lines = preg_split('/\r\n|\r|\n/', (string) $request->string('lines'));
        $result = BulkImport::parse($lines, $existingNims, $existingEmails);

        if (! $result['ok']) {
            $errors = $result['errors'];
            $shown = implode('. ', array_slice($errors, 0, 4));
            if (count($errors) > 4) {
                $shown .= ' (+'.(count($errors) - 4).' baris lain)';
            }

            return back()->withErrors(['lines' => $shown], 'bulk');
        }

        DB::transaction(function () use ($result, $angkatanId, $clubId) {
            foreach ($result['rows'] as $row) {
                User::create(BulkImport::toUserAttributes($row, $angkatanId, $clubId));
            }
        });

        $count = count($result['rows']);

        return redirect()
            ->route('admin.users.index')
            ->with('status', $count.' mahasiswa diimport.');
    }

    /**
     * @return array{nim: string, name: string, email: string, angkatan_id: int, club_id: int}
     */
    private function validateUser(Request $request, ?User $ignore = null): array
    {
        $nim = trim($request->string('nim')->toString());
        $name = trim($request->string('name')->toString());
        $email = Str::lower(trim($request->string('email')->toString()));

        Validator::make(
            [
                'nim' => $nim,
                'name' => $name,
                'email' => $email,
                'angkatan_id' => $request->integer('angkatan_id'),
                'club_id' => $request->integer('club_id'),
            ],
            [
                'nim' => ['required', 'string', 'regex:/^\d{5,12}$/'],
                'name' => ['required', 'string', 'max:80'],
                'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[^\s@]+@([a-z0-9-]+\.)*binus\.ac\.id$/i'],
                'angkatan_id' => ['required', 'integer', 'exists:angkatans,id'],
                'club_id' => ['required', 'integer', 'exists:clubs,id'],
            ],
            [
                'nim.required' => 'NIM wajib diisi.',
                'nim.regex' => 'NIM harus 5-12 angka.',
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Email tidak valid.',
                'email.regex' => 'Gunakan email Binus (…@binus.ac.id).',
                'angkatan_id.required' => 'Pilih angkatan.',
                'angkatan_id.exists' => 'Angkatan tidak ditemukan.',
                'club_id.required' => 'Pilih club.',
                'club_id.exists' => 'Club tidak ditemukan.',
            ]
        )->validateWithBag('user');

        return [
            'nim' => $nim,
            'name' => $name,
            'email' => $email,
            'angkatan_id' => $request->integer('angkatan_id'),
            'club_id' => $request->integer('club_id'),
        ];
    }

    private function findDuplicate(string $nim, string $email, ?int $ignoreId = null): ?User
    {
        $query = User::query()
            ->where(function ($builder) use ($nim, $email) {
                $builder->where('nim', $nim)
                    ->orWhere('email', $email);
            });

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->first();
    }
}
