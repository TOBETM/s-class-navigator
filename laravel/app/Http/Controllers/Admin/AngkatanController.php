<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\CascadeImpact;
use App\Http\Controllers\Controller;
use App\Models\Angkatan;
use App\Models\Club;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AngkatanController extends Controller
{
    public function index(): View
    {
        $angkatans = Angkatan::query()
            ->withCount(['clubs', 'students'])
            ->orderBy('name')
            ->get();

        $clubs = Club::query()
            ->with('angkatan')
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $impacts = $angkatans
            ->mapWithKeys(fn (Angkatan $a) => [$a->id => CascadeImpact::forAngkatan($a)])
            ->all();

        $clubImpacts = $clubs
            ->mapWithKeys(fn (Club $c) => [$c->id => CascadeImpact::forClub($c)])
            ->all();

        return view('admin.master', compact('angkatans', 'clubs', 'impacts', 'clubImpacts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $name = trim($request->string('name')->toString());

        Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'max:30']],
            ['name.required' => 'Nama angkatan wajib diisi.']
        )->validateWithBag('angkatan');

        if ($this->nameExists($name)) {
            return back()->withErrors(['name' => 'Angkatan '.$name.' sudah ada.'], 'angkatan');
        }

        Angkatan::create(['name' => $name]);

        return back()->with('status', 'Angkatan ditambahkan.');
    }

    public function edit(Angkatan $angkatan): View
    {
        return view('admin.angkatans.edit', compact('angkatan'));
    }

    public function update(Request $request, Angkatan $angkatan): RedirectResponse
    {
        $name = trim($request->string('name')->toString());

        Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'max:30']],
            ['name.required' => 'Nama angkatan wajib diisi.']
        )->validateWithBag('angkatan');

        if ($this->nameExists($name, $angkatan->id)) {
            return back()->withErrors(['name' => 'Nama angkatan sudah dipakai.'], 'angkatan');
        }

        $angkatan->update(['name' => $name]);

        return redirect()
            ->route('admin.angkatans.index')
            ->with('status', 'Angkatan diperbarui.');
    }

    public function destroy(Angkatan $angkatan): RedirectResponse
    {
        DB::transaction(fn () => $angkatan->delete());

        return redirect()
            ->route('admin.angkatans.index')
            ->with('status', 'Angkatan dihapus.');
    }

    private function nameExists(string $name, ?int $ignoreId = null): bool
    {
        $query = Angkatan::query()
            ->whereRaw('lower(name) = ?', [Str::lower($name)]);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
