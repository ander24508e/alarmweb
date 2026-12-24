<?php

namespace App\Support;

use App\Models\SupportMessage;
use Illuminate\Http\Request;

/**
 * Resuelve config/admin-navigation.php para la petición actual: URL de cada
 * elemento, elemento activo y módulo activo. Oculta lo que el usuario no
 * tiene permiso para ver.
 */
final class AdminNavigation
{
    /**
     * @return array{modules: array<string, array<string, mixed>>, current: array<string, mixed>|null}
     */
    public static function build(Request $request): array
    {
        $modules = [];
        $current = null;

        foreach (config('admin-navigation.modules', []) as $key => $module) {
            // Solo los elementos que el usuario puede ver.
            $visible = array_values(array_filter(
                $module['items'],
                fn (array $item): bool => ! isset($item['permission']) || (bool) $request->user()?->can($item['permission']),
            ));

            if ($visible === []) {
                continue;
            }

            $items = array_map(fn (array $item): array => [
                'label' => $item['label'],
                'icon' => $item['icon'] ?? null,
                'url' => route($item['route'], $item['params'] ?? []),
                'active' => self::matches($request, $item),
            ], $visible);

            $active = in_array(true, array_column($items, 'active'), true);

            $modules[$key] = [
                'key' => $key,
                'label' => $module['label'],
                'icon' => $module['icon'],
                'shortcut' => $module['key'] ?? null,
                'badge' => self::badge($module['badge'] ?? null),
                'sidebar' => $module['sidebar'] ?? true,
                'url' => $items[0]['url'],
                'active' => $active,
                'items' => $items,
            ];

            if ($active && $current === null) {
                $current = $key;
            }
        }

        return [
            'modules' => $modules,
            'current' => $current === null ? null : $modules[$current],
        ];
    }

    /**
     * Contador que acompaña al módulo (0 = sin contador).
     */
    private static function badge(?string $name): int
    {
        return match ($name) {
            'support' => SupportMessage::query()->unread()->count(),
            default => 0,
        };
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function matches(Request $request, array $item): bool
    {
        if (! $request->routeIs(...($item['active'] ?? [$item['route']]))) {
            return false;
        }

        foreach ($item['params'] ?? [] as $name => $value) {
            if ((string) $request->route($name) !== (string) $value) {
                return false;
            }
        }

        return true;
    }
}
