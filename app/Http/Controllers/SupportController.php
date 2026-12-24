<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportController extends Controller
{
    /** Mensajes permitidos por IP dentro de la ventana de tiempo. */
    private const MAX_MESSAGES = 3;

    private const WINDOW_SECONDS = 600;

    public function show(): View
    {
        return view('public.support', [
            'settings' => SiteSetting::current(),
            'subjects' => SupportMessage::SUBJECTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Campo trampa: las personas no lo ven; si llega lleno es un bot. Se responde como si todo saliera bien.
        if (filled($request->input('website'))) {
            return redirect()->route('support.show')->with('support_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]+$/'],
            'subject' => ['required', Rule::in(array_keys(SupportMessage::SUBJECTS))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'privacy' => ['accepted'],
        ], [
            'phone.regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
            'privacy.accepted' => 'Debes aceptar el uso de tus datos para que podamos responderte.',
        ], [
            'name' => 'nombre',
            'message' => 'mensaje',
            'subject' => 'asunto',
        ]);

        $key = 'support:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_MESSAGES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'message' => "Ya enviaste varios mensajes. Inténtalo de nuevo en {$minutes} ".($minutes === 1 ? 'minuto' : 'minutos').'.',
            ]);
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        SupportMessage::create([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'subject' => $data['subject'],
            'message' => trim($data['message']),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('support.show')->with('support_sent', true);
    }
}
