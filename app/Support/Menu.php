<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menyusun menu sidebar sesuai permission user yang login.
 */
class Menu
{
    public static function build(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $menus = [];

        foreach (config('crewing.menu') as $menu) {
            // Menu tunggal (Dashboard)
            if (! isset($menu['items'])) {
                if ($user->can($menu['module'].'.view')) {
                    $menus[] = $menu + [
                        'url' => self::url($menu['route']),
                        'is_active' => request()->routeIs($menu['route']),
                        'ready' => Route::has($menu['route']),
                    ];
                }

                continue;
            }

            $items = [];
            foreach ($menu['items'] as $item) {
                if (! $user->can($item['module'].'.view')) {
                    continue;
                }
                $items[] = $item + [
                    'url' => self::url($item['route']),
                    'is_active' => request()->routeIs($item['active'] ?? $item['route']),
                    'ready' => Route::has($item['route']),
                ];
            }

            if ($menu['key'] === 'crew' && $user->can('crews.verify')) {
                $items[] = [
                    'label' => 'Verifikasi Dokumen', 'url' => route('crew.verification.index'),
                    'is_active' => request()->routeIs('crew.verification.index'), 'ready' => true,
                    'desc' => 'Antrean pemeriksaan dokumen, sertifikat, dan medical sebelum sign on.',
                ];
            }

            if ($items) {
                $menus[] = array_merge($menu, [
                    'items' => $items,
                    'is_active' => collect($items)->contains('is_active', true),
                ]);
            }
        }

        return $menus;
    }

    /** Penjelasan singkat halaman utama menu (route index), diambil dari "desc" di config/crewing.php. */
    public static function currentDescription(): ?string
    {
        foreach (config('crewing.menu') as $menu) {
            foreach ($menu['items'] ?? [$menu] as $item) {
                if (! empty($item['desc']) && request()->routeIs($item['route'])) {
                    return $item['desc'];
                }
            }
        }

        return null;
    }

    protected static function url(string $route): string
    {
        return Route::has($route) ? route($route) : '#';
    }
}
