<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:activity-logs.view')];
    }

    public function index(Request $request): View
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $logs = Activity::query()
            ->with(['causer', 'subject'])
            ->when($request->user_id, fn ($q, $id) => $q->where('causer_type', User::class)->where('causer_id', $id))
            ->when($request->module, fn ($q, $m) => $q->where('log_name', $m))
            ->when($request->event, fn ($q, $e) => $q->where('event', $e))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('system.activity-logs.index', [
            'logs'    => $logs,
            'users'   => User::orderBy('name')->get(['id', 'name']),
            'modules' => self::moduleLabels(),
            'events'  => ['created' => __('Dibuat'), 'updated' => __('Diubah'), 'deleted' => __('Dihapus')],
        ]);
    }

    public function show(Activity $activityLog): View
    {
        $activityLog->load(['causer', 'subject']);

        return view('system.activity-logs.show', [
            'log'     => $activityLog,
            'modules' => self::moduleLabels(),
        ]);
    }

    /** log_name => label modul, plus log_name yang sudah tercatat di DB. */
    public static function moduleLabels(): array
    {
        $labels = [];
        foreach (PermissionRegistry::groups() as $group) {
            foreach ($group['modules'] as $key => $label) {
                $labels[$key] = $group['label'].' › '.$label;
            }
        }

        $existing = Activity::query()->distinct()->whereNotNull('log_name')->pluck('log_name');
        foreach ($existing as $name) {
            $labels[$name] ??= ucfirst($name);
        }

        return collect($labels)->only($existing)->sort()->all();
    }
}
