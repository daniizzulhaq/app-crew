<?php

namespace App\Support;

/**
 * Membaca config/crewing.php dan menghasilkan daftar modul, aksi,
 * serta permission default per role.
 */
class PermissionRegistry
{
    /**
     * Daftar grup menu beserta modulnya.
     * [ 'system' => ['label' => 'System', 'modules' => ['users' => 'Users', ...]], ... ]
     */
    public static function groups(): array
    {
        $groups = [];

        foreach (config('crewing.menu') as $menu) {
            if (isset($menu['items'])) {
                $modules = [];
                foreach ($menu['items'] as $item) {
                    $modules[$item['module']] = $item['label'];
                }
                $groups[$menu['key']] = ['label' => $menu['label'], 'modules' => $modules];
            } else {
                $groups[$menu['key']] = ['label' => $menu['label'], 'modules' => [$menu['module'] => $menu['label']]];
            }
        }

        return $groups;
    }

    /** Aksi yang tersedia untuk sebuah modul. */
    public static function actionsFor(string $module): array
    {
        $only = config("crewing.only_actions.$module");
        if ($only) {
            return $only;
        }

        return array_merge(config('crewing.actions'), config("crewing.extra_actions.$module", []));
    }

    /** Semua kolom aksi unik (untuk header tabel matrix). */
    public static function allActions(): array
    {
        $actions = config('crewing.actions');
        foreach (config('crewing.extra_actions') as $extra) {
            $actions = array_merge($actions, $extra);
        }
        foreach (config('crewing.only_actions') as $only) {
            $actions = array_merge($actions, $only);
        }

        return array_values(array_unique($actions));
    }

    /** Semua nama permission, misal: ['users.view', 'users.create', ...] */
    public static function allPermissions(): array
    {
        $permissions = [];
        foreach (self::groups() as $group) {
            foreach (array_keys($group['modules']) as $module) {
                foreach (self::actionsFor($module) as $action) {
                    $permissions[] = "$module.$action";
                }
            }
        }

        return $permissions;
    }

    /** Permission default untuk role tertentu berdasarkan config. */
    public static function defaultsForRole(string $role): array
    {
        $def = config("crewing.roles.$role", []);
        $restricted = config('crewing.restricted_actions', []);
        $groups = self::groups();
        $result = [];

        foreach ($def['groups'] ?? [] as $groupKey => $actions) {
            $targetGroups = $groupKey === '*' ? array_keys($groups) : [$groupKey];
            foreach ($targetGroups as $g) {
                foreach (array_keys($groups[$g]['modules'] ?? []) as $module) {
                    foreach (self::actionsFor($module) as $action) {
                        $allowed = $actions === '*'
                            ? ! in_array($action, $restricted)
                            : in_array($action, $actions);
                        if ($allowed) {
                            $result[] = "$module.$action";
                        }
                    }
                }
            }
        }

        foreach ($def['modules'] ?? [] as $module => $actions) {
            foreach ($actions as $action) {
                if (in_array($action, self::actionsFor($module))) {
                    $result[] = "$module.$action";
                }
            }
        }

        return array_values(array_unique($result));
    }
}
