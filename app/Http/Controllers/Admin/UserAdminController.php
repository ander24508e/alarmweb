<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Módulo Usuarios: cuentas del panel y su rol. Las reglas entre cuentas
 * (cuenta fija, administradores) están en AccountRules.
 */
class UserAdminController extends Controller
{
    public const STATES = ['' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Desactivados'];

    public function index(Request $request): View
    {
        $actor = $request->user();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $state = array_key_exists((string) $request->query('estado'), self::STATES) ? (string) $request->query('estado') : '';
        $roles = Role::query()->orderByDesc('is_system')->orderBy('name')->get();
        $roleFilter = $roles->firstWhere('id', $request->integer('rol'))?->id;

        $query = User::query()->with('roles')->orderByDesc('is_owner')->orderBy('name');

        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        if ($roleFilter) {
            $query->whereHas('roles', fn ($q) => $q->whereKey($roleFilter));
        }

        match ($state) {
            'activos' => $query->where('active', true),
            'inactivos' => $query->where('active', false),
            default => null,
        };

        $items = $query->paginate(15)->withQueryString();

        $editing = $request->integer('edit') ? User::query()->with('roles')->findOrFail($request->integer('edit')) : new User(['active' => true]);
        abort_if($editing->exists && ! AccountRules::canEdit($actor, $editing), 403);

        $creating = ! $editing->exists && $request->boolean('nuevo');
        abort_if($creating && $actor->cannot('users.create'), 403);

        $selected = $request->integer('sel') ? User::query()->with('roles')->find($request->integer('sel')) : null;

        return view('admin.users.index', [
            'items' => $items,
            'roles' => $roles,
            'assignableRoles' => $roles->filter(fn (Role $role) => AccountRules::canAssign($actor, $role))->values(),
            'editing' => $editing,
            'showForm' => $editing->exists || $creating,
            'selected' => $editing->exists ? $editing : ($selected ?? $items->first()),
            'search' => $search,
            'state' => $state,
            'roleFilter' => $roleFilter,
            'total' => User::query()->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', Rule::unique('users', 'email')],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'password' => ['required', 'confirmed', $this->passwordRule()],
            'active' => ['nullable', 'boolean'],
        ]);

        $role = $this->assignableRole($actor, (int) $validated['role_id']);

        $user = new User([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'password' => $validated['password'],
            'active' => $request->boolean('active', true),
        ]);
        $user->email_verified_at = now();
        $user->save();
        $user->syncRoles([$role]);

        $this->log($actor, 'Creó la cuenta de '.$user->email.' con el rol '.$role->name.'.', $user);

        return to_route('admin.users.index', ['sel' => $user->id])->with('status', 'Usuario creado.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless(AccountRules::canEdit($actor, $user), 403);

        $canChangeAccess = AccountRules::canChangeAccess($actor, $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => [$canChangeAccess ? 'required' : 'nullable', 'integer', Rule::exists('roles', 'id')],
            'password' => ['nullable', 'confirmed', $this->passwordRule()],
            'active' => ['nullable', 'boolean'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
        ]);

        if ($canChangeAccess) {
            $role = $this->assignableRole($actor, (int) $validated['role_id']);
            $user->active = $request->boolean('active');

            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
            }

            $user->save();
            $user->syncRoles([$role]);
        } else {
            $user->save();
        }

        $this->log($actor, 'Actualizó la cuenta de '.$user->email.'.', $user);

        return to_route('admin.users.index', ['sel' => $user->id])->with('status', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if (! AccountRules::canDelete($actor, $user)) {
            $message = match (true) {
                $user->isOwner() => 'La cuenta principal no se puede eliminar.',
                $actor->is($user) => 'No puedes eliminar tu propia cuenta.',
                default => 'Solo la cuenta principal puede eliminar a otro administrador.',
            };

            return back()->withErrors(['user' => $message]);
        }

        $email = $user->email;
        $user->syncRoles([]);
        $user->delete();

        $this->log($actor, 'Eliminó la cuenta de '.$email.'.');

        return to_route('admin.users.index')->with('status', 'Usuario eliminado.');
    }

    private function assignableRole(User $actor, int $roleId): Role
    {
        $role = Role::query()->with('permissions')->findOrFail($roleId);

        if (! AccountRules::canAssign($actor, $role)) {
            throw ValidationException::withMessages(['role_id' => 'No puedes asignar un rol con permisos que tu cuenta no tiene.']);
        }

        return $role;
    }

    private function passwordRule(): Password
    {
        return Password::min(12)->letters()->mixedCase()->numbers()->symbols();
    }

    private function log(User $actor, string $message, ?User $user = null): void
    {
        activity('users')->causedBy($actor)
            ->withProperties(array_filter(['user_id' => $user?->id]))
            ->log($message);
    }
}
