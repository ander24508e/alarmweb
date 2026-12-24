<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Módulo Soporte: mensajes que la ciudadanía deja desde /soporte.
 * Los mensajes no se crean desde el panel; solo se consultan, se les
 * cambia el estado, se anota una nota interna y se eliminan.
 */
class SupportAdminController extends Controller
{
    public const STATES = ['' => 'Todos', 'new' => 'Nuevos', 'review' => 'En revisión', 'done' => 'Atendidos'];

    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $state = array_key_exists((string) $request->query('estado'), self::STATES) ? (string) $request->query('estado') : '';
        $subject = array_key_exists((string) $request->query('asunto'), SupportMessage::SUBJECTS) ? (string) $request->query('asunto') : '';

        $query = SupportMessage::query()->latest('id');

        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('message', 'like', $term));
        }

        if ($state !== '') {
            $query->where('status', $state);
        }

        if ($subject !== '') {
            $query->where('subject', $subject);
        }

        // Abrir un mensaje nuevo lo marca como «En revisión» (antes de listar,
        // para que la lista ya muestre el estado actualizado).
        $opened = $request->integer('sel') ? SupportMessage::query()->find($request->integer('sel')) : null;

        if ($opened?->isNew() && $request->user()->can('support.update')) {
            $opened->forceFill([
                'status' => SupportMessage::STATUS_REVIEW,
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
            ])->save();
        }

        $items = $query->paginate(15)->withQueryString();
        $selected = ($opened ?? $items->first())?->load('handler');

        return view('admin.support.index', [
            'items' => $items,
            'selected' => $selected,
            'search' => $search,
            'state' => $state,
            'subject' => $subject,
            'total' => SupportMessage::query()->count(),
        ]);
    }

    public function update(Request $request, SupportMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(SupportMessage::STATUSES))],
            'internal_note' => ['nullable', 'string', 'max:2000'],
        ], [], ['status' => 'estado', 'internal_note' => 'nota interna']);

        $message->forceFill([
            'status' => $validated['status'],
            'internal_note' => filled($validated['internal_note'] ?? null) ? trim($validated['internal_note']) : null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ])->save();

        activity('support')->causedBy($request->user())
            ->withProperties(['support_message_id' => $message->id, 'status' => $message->status])
            ->log('Actualizó un mensaje de soporte.');

        return to_route('admin.support.index', array_filter([
            'sel' => $message->id,
            'q' => $request->input('q'),
            'estado' => $request->input('estado'),
            'asunto' => $request->input('asunto'),
        ]))->with('status', 'Mensaje actualizado: '.mb_strtolower($message->statusLabel()).'.');
    }

    public function destroy(Request $request, SupportMessage $message): RedirectResponse
    {
        $id = $message->id;
        $message->delete();

        activity('support')->causedBy($request->user())
            ->withProperties(['support_message_id' => $id])
            ->log('Eliminó un mensaje de soporte.');

        return to_route('admin.support.index')->with('status', 'Mensaje eliminado.');
    }
}
