<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * "Mi cuenta": cada usuario cambia aquí su propia contraseña. El nombre,
 * el correo y el rol los gestiona un administrador desde Usuarios.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        activity('security')->causedBy($request->user())->log('Actualizó su contraseña.');

        return back()->with('status', 'password-updated');
    }
}
