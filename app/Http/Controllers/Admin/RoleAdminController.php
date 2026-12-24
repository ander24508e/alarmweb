<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\Permissions\AccountRules;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

/**
 * Módulo Roles. Administrador y Usuario son roles del sistema: no se
 * renombran ni eliminan. Administrador siempre tiene todos los permisos.
 * Los permisos del rol Usuario se activan o quitan con un clic en la matriz
 * (toggle), excepto los de los módulos bloqueados (Usuarios y Roles). Los
 * roles personalizados se crean y editan con el formulario.
 */
class RoleAdminController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::query()->with('permissions')->orderByDesc('is_system')->orderBy('name')->get();
        $counts = DB::table(config('permission.table_names.model_has_roles'))
            ->select('role_id', DB::raw('count(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $editing = $request->integer('edit') ? $roles->firstWhere('id', $request->integer('edit')) : null;
        abort_if($request->integer('edit') && $editing === null, 404);
        abort_if($editing && ($editing->is_system || $request->user()->cannot('roles.update')), 403);

        $creating = $editing === null && $request->boolean('nuevo');
        abort_if($creating && $request->user()->cannot('roles.create'), 403);

        $selected = $roles->firstWhere('id', $request->integer('sel')) ?? $roles->first();

        return view('admin.roles.index', [
            'roles' => $roles,
            'counts' => $counts,
            'editing' => $editing ?? new Role,
            'showForm' => $editing !== null || $creating,
            'selected' => $editing ?? $selected,
            'modules' => PermissionCatalog::modules(),
            'actions' => PermissionCatalog::actions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRole($request);

        $role = Role::query()->create([
            'name' => $validated['name'],
            'guard_name' => PermissionCatalog::GUARD,
        ]);
        $role->forceFill(['description' => $validated['description'] ?? null, 'is_system' => false])->save();
        $role->syncPermissions($validated['permissions'] ?? []);
        $this->flush();

        $this->log($request, 'Creó el rol '.$role->name.'.', $role);

        return to_route('admin.roles.index', ['sel' => $role->id])->with('status', 'Rol creado.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->is_system, 403, 'Los roles del sistema no se modifican.');

        $validated = $this->validateRole($request, $role);

        $role->forceFill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ])->save();
        $role->syncPermissions($validated['permissions'] ?? []);
        $this->flush();

        $this->log($request, 'Actualizó el rol '.$role->name.'.', $role);

        return to_route('admin.roles.index', ['sel' => $role->id])->with('status', 'Rol actualizado.');
    }

    /**
     * Activa o quita un permiso del rol Usuario con un clic. Solo para
     * administradores. Activar crear, editar o eliminar activa también «Ver»;
     * quitar «Ver» quita el resto de acciones del módulo.
     */
    public function toggle(Request $request, Role $role): JsonResponse
    {
        $actor = $request->user();

        abort_unless($actor->isOwner() || $actor->hasRole(Role::ADMIN), 403, 'Solo los administradores cambian permisos.');
        abort_unless($role->name === Role::USER, 403, 'Este rol no se cambia con un clic.');

        $validated = $request->validate([
            'permission' => ['required', 'string', Rule::in(PermissionCatalog::names())],
            'granted' => ['required', 'boolean'],
        ]);

        $permission = $validated['permission'];

        if (! PermissionCatalog::grantableToReaders($permission)) {
            return response()->json(['message' => 'Los permisos de Usuarios y Roles están bloqueados para este rol.'], 422);
        }

        [$module, $action] = explode('.', $permission, 2);
        $moduleActions = PermissionCatalog::modules()[$module]['actions'] ?? [];
        $granted = $role->permissions->pluck('name');

        if ($validated['granted']) {
            $add = collect([$permission]);
            if ($action !== 'view' && in_array('view', $moduleActions, true)) {
                $add->push($module.'.view');
            }

            if (! AccountRules::canGrant($actor, $add->all())) {
                return response()->json(['message' => 'No puedes otorgar permisos que tu cuenta no tiene.'], 422);
            }

            $granted = $granted->merge($add);
        } else {
            $remove = $action === 'view'
                ? collect($moduleActions)->map(fn (string $item): string => $module.'.'.$item)
                : collect([$permission]);

            $granted = $granted->diff($remove);
        }

        $role->syncPermissions($granted->unique()->values()->all());
        $this->flush();

        $label = PermissionCatalog::actions()[$action] ?? $action;
        $moduleLabel = PermissionCatalog::modules()[$module]['label'] ?? $module;
        $this->log($request, ($validated['granted'] ? 'Activó' : 'Quitó')." «{$label}» en {$moduleLabel} al rol {$role->name}.", $role);

        $permissions = $role->fresh('permissions')->permissions->pluck('name')->values();

        return response()->json([
            'message' => ($validated['granted'] ? 'Permiso activado' : 'Permiso quitado').": {$label} en {$moduleLabel}.",
            'permissions' => $permissions,
            'count' => $permissions->count(),
        ]);
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->withErrors(['role' => 'Los roles del sistema no se pueden eliminar.']);
        }

        $assigned = DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $role->id)->count();

        if ($assigned > 0) {
            return back()->withErrors(['role' => 'Este rol tiene usuarios asignados. Cámbialos de rol antes de eliminarlo.']);
        }

        $name = $role->name;
        $role->delete();
        $this->flush();

        $this->log($request, 'Eliminó el rol '.$name.'.');

        return to_route('admin.roles.index')->with('status', 'Rol eliminado.');
    }

    /**
     * @return array{name: string, description?: string|null, permissions?: list<string>}
     */
    private function validateRole(Request $request, ?Role $role = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60',
                Rule::notIn([Role::ADMIN, Role::USER]),
                Rule::unique('roles', 'name')->where('guard_name', PermissionCatalog::GUARD)->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:180'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::names())],
        ], [
            'name.not_in' => 'Ese nombre está reservado para un rol del sistema.',
        ]);

        $validated['permissions'] = array_values(array_unique($validated['permissions'] ?? []));

        if (! AccountRules::canGrant($request->user(), $validated['permissions'])) {
            throw ValidationException::withMessages(['permissions' => 'No puedes otorgar permisos que tu cuenta no tiene.']);
        }

        return $validated;
    }

    private function flush(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function log(Request $request, string $message, ?Role $role = null): void
    {
        activity('roles')->causedBy($request->user())
            ->withProperties(array_filter(['role_id' => $role?->id]))
            ->log($message);
    }
}
