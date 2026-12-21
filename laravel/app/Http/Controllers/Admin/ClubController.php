<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $name = trim($request->string('name')->toString());
        $angkatanId = $request->integer('angkatan_id');

        Validator::make(
            ['name' => $name, 'angkatan_id' => $angkatanId],
            [
                'name' => ['required', 'string', 'max:60'],
                'angkatan_id' => ['required', 'integer', 'exists:angkatans,id'],
            ],
            [
                'name.required' => 'Nama club wajib diisi.',
                'angkatan_id.required' => 'Pilih angkatan dulu.',
                'angkatan_id.exists' => 'Angkatan tidak ditemukan.',
            ]
        )->validateWithBag('club');

        if ($this->nameExists($name, $angkatanId)) {
            return back()->withErrors(['name' => 'Club itu sudah ada di angkatan ini.'], 'club');
        }

        Club::create([
            'name' => $name,
            'angkatan_id' => $angkatanId,
        ]);

        return back()->with('status', 'Club ditambahkan.');
    }

    public function edit(Club $club): View
    {
        $club->load('angkatan');

        return view('admin.clubs.edit', compact('club'));
    }

    public function update(Request $request, Club $club): RedirectResponse
    {
        $name = trim($request->string('name')->toString());

        Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'max:60']],
            ['name.required' => 'Nama club wajib diisi.']
        )->validateWithBag('club');

        if ($this->nameExists($name, $club->angkatan_id, $club->id)) {
            return back()->withErrors(['name' => 'Nama club sudah dipakai di angkatan ini.'], 'club');
        }

        $club->update(['name' => $name]);

        return redirect()
            ->route('admin.angkatans.index')
            ->with('status', 'Club diperbarui.');
    }

    public function destroy(Club $club): RedirectResponse
    {
        DB::transaction(fn () => $club->delete());

        return redirect()
            ->route('admin.angkatans.index')
            ->with('status', 'Club dihapus.');
    }

    private function nameExists(string $name, int $angkatanId, ?int $ignoreId = null): bool
    {
        $query = Club::query()
            ->where('angkatan_id', $angkatanId)
            ->whereRaw('lower(name) = ?', [Str::lower($name)]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
