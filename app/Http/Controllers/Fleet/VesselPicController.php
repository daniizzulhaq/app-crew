<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPic;
use App\Support\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PIC (Person In Charge) kapal: satu kapal bisa punya beberapa penanggung jawab dengan peran berbeda
 * (Crewing Manager, Crew Operator, Technical/Marine Superintendent), masing-masing bisa ada PIC utama.
 */
class VesselPicController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:vessel-pics.view', only: ['index']),
            new Middleware('permission:vessel-pics.edit', only: ['store', 'destroy', 'primary', 'assignFleet']),
        ];
    }

    public function index(Request $request): View
    {
        $vessels = Vessel::with(['fleet.manager', 'vesselType', 'pics.user'])->withCount('onboardAssignments')
            ->when($request->fleet_id, fn ($q, $v) => $v === 'none' ? $q->whereNull('fleet_id') : $q->where('fleet_id', $v))
            ->when($request->user_id, fn ($q, $u) => $q->where(fn ($w) => $w->whereHas('pics', fn ($p) => $p->where('user_id', $u))
                ->orWhereHas('fleet', fn ($f) => $f->where('manager_id', $u))))
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->orderBy('name')->get();

        $users = FleetGroupController::eligibleUsers();
        $allVessels = Vessel::with(['fleet', 'pics'])->where('status', '!=', 'sold')->get();

        // Ringkasan per orang: kapal yang dipegang (via fleet maupun PIC)
        $people = $users->map(function (User $u) use ($allVessels) {
            $items = $allVessels->map(fn (Vessel $v) => ['vessel' => $v, 'roles' => $v->responsibilitiesOf($u)])
                ->filter(fn ($i) => $i['roles'])->sortBy('vessel.name')->values();

            return (object) ['user' => $u, 'items' => $items];
        })->filter(fn ($p) => $p->items->isNotEmpty())->sortByDesc(fn ($p) => $p->items->count())->values();

        return view('fleet.pics', [
            'vessels'   => $vessels,
            'users'     => $users,
            'people'    => $people,
            'fleets'    => Fleet::orderBy('name')->get(),
            'roles'     => Options::get('pic_role'),
            'noPic'     => $allVessels->filter(fn ($v) => $v->pics->where('role', 'crew_operator')->isEmpty())->sortBy('name')->values(),
            'noFleet'   => $allVessels->whereNull('fleet_id')->sortBy('name')->values(),
        ]);
    }

    /** Tambah PIC ke kapal. */
    public function store(Request $request, Vessel $vessel): RedirectResponse
    {
        $data = $request->validate([
            'user_id'    => ['required', Rule::in(FleetGroupController::eligibleUsers()->pluck('id')->all())],
            'role'       => ['required', Rule::in(Options::keys('pic_role'))],
            'is_primary' => ['boolean'],
            'notes'      => ['nullable', 'string', 'max:255'],
        ], [], ['user_id' => 'user', 'role' => __('peran')]);

        DB::transaction(function () use ($vessel, $data) {
            $pic = VesselPic::firstOrNew(['vessel_id' => $vessel->id, 'user_id' => $data['user_id'], 'role' => $data['role']]);
            $pic->fill(['notes' => $data['notes'] ?? null, 'assigned_at' => $pic->assigned_at ?? today()]);
            $pic->save();
            // PIC pertama untuk suatu peran otomatis jadi PIC utama
            $isFirst = ! VesselPic::where('vessel_id', $vessel->id)->where('role', $data['role'])->where('id', '!=', $pic->id)->exists();
            if (! empty($data['is_primary']) || $isFirst) {
                $this->makePrimary($pic);
            }
        });

        $user = User::find($data['user_id']);

        return back()->with('success', __(':user ditambahkan sebagai :role kapal :vessel.', [
            'user' => $user->name, 'role' => Options::label('pic_role', $data['role']), 'vessel' => $vessel->name,
        ]));
    }

    public function destroy(VesselPic $pic): RedirectResponse
    {
        $pic->load(['user', 'vessel']);
        DB::transaction(function () use ($pic) {
            $wasPrimary = $pic->is_primary;
            $pic->delete();
            // Jika PIC utama dihapus, PIC lain dengan peran sama naik jadi utama
            if ($wasPrimary && ($next = VesselPic::where('vessel_id', $pic->vessel_id)->where('role', $pic->role)->oldest()->first())) {
                $this->makePrimary($next);
            }
        });

        return back()->with('success', __(':user tidak lagi menjadi :role kapal :vessel.', [
            'user' => $pic->user?->name, 'role' => $pic->role_label, 'vessel' => $pic->vessel?->name,
        ]));
    }

    public function primary(VesselPic $pic): RedirectResponse
    {
        $this->makePrimary($pic);

        return back()->with('success', __(':user sekarang PIC utama (:role).', ['user' => $pic->user->name, 'role' => $pic->role_label]));
    }

    /** Pindahkan kapal ke fleet lain (dari halaman detail kapal / PIC). */
    public function assignFleet(Request $request, Vessel $vessel): RedirectResponse
    {
        $data = $request->validate(['fleet_id' => ['nullable', 'exists:fleets,id']]);
        $vessel->update(['fleet_id' => $data['fleet_id'] ?: null]);
        $vessel->load('fleet');

        return back()->with('success', $vessel->fleet
            ? __('Kapal :vessel sekarang masuk :fleet.', ['vessel' => $vessel->name, 'fleet' => $vessel->fleet->name])
            : __('Kapal :vessel dikeluarkan dari fleet.', ['vessel' => $vessel->name]));
    }

    protected function makePrimary(VesselPic $pic): void
    {
        VesselPic::where('vessel_id', $pic->vessel_id)->where('role', $pic->role)->where('id', '!=', $pic->id)
            ->where('is_primary', true)->get()->each->update(['is_primary' => false]);
        $pic->update(['is_primary' => true]);
    }
}
