<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $name = trim($request->string('name')->toString());
        $email = strtolower(trim($request->string('email')->toString()));

        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];
        $messages = [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email tidak valid.',
            'email.unique' => 'Email sudah dipakai user lain.',
        ];

        if ($user->isStudent()) {
            $rules['email'][] = 'regex:/^[^\s@]+@([a-z0-9-]+\.)*binus\.ac\.id$/i';
            $messages['email.regex'] = 'Gunakan email Binus (…@binus.ac.id).';
        }

        Validator::make(
            ['name' => $name, 'email' => $email],
            $rules,
            $messages
        )->validateWithBag('profile');

        $user->update([
            'name' => $name,
            'email' => $email,
        ]);

        return back()->with('status', 'Profil disimpan.');
    }

    public function editPassword(): View
    {
        return view('profile.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = Validator::make(
            $request->all(),
            [
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed', Rule::notIn([$user->nim]), Rule::notIn([$request->input('current_password')])],
            ],
            [
                'current_password.required' => 'Password lama wajib diisi.',
                'current_password.current_password' => 'Password lama salah.',
                'password.min' => 'Password baru minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak sama.',
                'password.not_in' => 'Password baru tidak boleh sama dengan NIM atau password lama.',
            ]
        )->validateWithBag('password');

        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        return back()->with('status', 'Password berhasil diganti.');
    }
}
