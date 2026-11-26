<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use App\Models\User;
use App\Models\Vessel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Fleet / Vessel Group: kapal dikelompokkan ke fleet, tiap fleet dipimpin seorang Fleet Manager.
 */
class FleetGroupController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:fleets.view', only: ['index']),
            new Middleware('permission:fleets.create', only: ['create', 'store']),
            new Middleware('permission:fleets.edit', only: ['edit', 'update']),
            new Middleware('permission:fleets.delete', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $fleets = Fleet::with(['manager', 'vessels' => fn ($q) => $q->withCount('onboardAssignments')->orderBy('name')])
            ->orderBy('code')->get();

        return view('fleet.groups.index', [
            'fleets'     => $fleets,
            'unassigned' => Vessel::whereNull('fleet_id')->where('status', '!=', 'sold')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('fleet.groups.form', $this->formData(new Fleet(['is_active' => true, 'code' => $this->nextCode()])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $fleet = DB::transaction(function () use ($data) {
            $fleet = Fleet::create($data);
            Vessel::whereIn('id', $data['vessel_ids'] ?? [])->update(['fleet_id' => $fleet->id]);

            return $fleet;
        });

        return redirect()->route('fleet.groups.index')->with('success', __('Fleet :name berhasil dibuat.', ['name' => $fleet->name]));
    }

    public function edit(Fleet $group): View
    {
        return view('fleet.groups.form', $this->formData($group));
    }

    public function update(Request $request, Fleet $group): RedirectResponse
    {
        $data = $this->validated($request, $group);
        DB::transaction(function () use ($data, $group) {
            $group->update($data);
            $ids = $data['vessel_ids'] ?? [];
            // Kapal yang di-uncheck dilepas dari fleet ini, yang dicentang dipindah ke fleet ini
            Vessel::where('fleet_id', $group->id)->whereNotIn('id', $ids)->get()->each->update(['fleet_id' => null]);
            Vessel::whereIn('id', $ids)->get()->each->update(['fleet_id' => $group->id]);
        });

        return redirect()->route('fleet.groups.index')->with('success', __('Fleet :name berhasil diperbarui.', ['name' => $group->name]));
    }

    public function destroy(Fleet $group): RedirectResponse
    {
        $count = $group->vessels()->count();
        $group->vessels()->update(['fleet_id' => null]);
        $group->delete();

        return redirect()->route('fleet.groups.index')->with('success', __('Fleet :name dihapus. :count kapal sekarang tanpa fleet.', ['name' => $group->name, 'count' => $count]));
    }

    protected function validated(Request $request, ?Fleet $fleet = null): array
    {
        return $request->validate([
            'code'         => ['required', 'string', 'max:20', Rule::unique('fleets', 'code')->ignore($fleet)],
            'name'         => ['required', 'string', 'max:100'],
            'manager_id'   => ['nullable', Rule::in(self::eligibleUsers()->pluck('id')->all())],
            'description'  => ['nullable', 'string', 'max:1000'],
            'is_active'    => ['boolean'],
            'vessel_ids'   => ['array'],
            'vessel_ids.*' => ['integer', 'exists:vessels,id'],
        ], [], ['manager_id' => 'Fleet Manager', 'vessel_ids' => __('kapal')]);
    }

    protected function formData(Fleet $fleet): array
    {
        return [
            'fleet'    => $fleet,
            'managers' => self::eligibleUsers()->pluck('name', 'id')->all(),
            'vessels'  => Vessel::with('fleet')->orderBy('name')->get(),
            'selected' => old('vessel_ids', $fleet->exists ? $fleet->vessels()->pluck('id')->all() : []),
        ];
    }

    protected function nextCode(): string
    {
        $n = (int) Fleet::where('code', 'like', 'FLT-%')->get()->map(fn ($f) => (int) substr($f->code, 4))->max() + 1;

        return 'FLT-'.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }

    /** User yang bisa ditunjuk sebagai Fleet Manager / PIC: user aktif yang punya akses modul Fleet. */
    public static function eligibleUsers()
    {
        return User::query()->active()->with('roles')->orderBy('name')->get()
            ->filter(fn (User $u) => $u->can('fleet.view'))->values();
    }
}
