<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crew\BlacklistRequest;
use App\Models\Blacklist;
use App\Models\Crew;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BlacklistController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:blacklist.view', only: ['index']),
            new Middleware('permission:blacklist.create', only: ['store']),
            new Middleware('permission:blacklist.edit', only: ['lift']),
        ];
    }

    public function index(Request $request): View
    {
        $show = $request->input('show', 'active');

        $items = Blacklist::query()
            ->with(['crew.rank', 'blacklistedBy', 'liftedBy'])
            ->when($show === 'active', fn ($q) => $q->whereNull('lifted_at'))
            ->when($show === 'lifted', fn ($q) => $q->whereNotNull('lifted_at'))
            ->when($request->q, fn ($q, $s) => $q->whereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%")->orWhere('crew_no', 'like', "%$s%")))
            ->latest('blacklisted_at')->paginate(20)->withQueryString();

        return view('crew.blacklist.index', [
            'items' => $items,
            'show'  => $show,
            'crews' => Crew::whereNotIn('status', ['blacklisted', 'onboard'])->orderBy('full_name')->get(['id', 'crew_no', 'full_name']),
        ]);
    }

    public function store(BlacklistRequest $request): RedirectResponse
    {
        $crew = Crew::findOrFail($request->crew_id);

        if ($crew->status === 'blacklisted') {
            return back()->with('error', __('Crew sudah berada dalam daftar blacklist.'));
        }
        if ($crew->status === 'onboard') {
            return back()->with('error', __('Crew sedang onboard. Lakukan sign off terlebih dahulu.'));
        }

        DB::transaction(function () use ($crew, $request) {
            // Batalkan penempatan yang belum berjalan
            $crew->assignments()->whereIn('status', ['proposed', 'approved'])->get()
                ->each(fn ($a) => $a->update(['status' => 'cancelled', 'cancel_reason' => __('Crew masuk blacklist')]));

            Blacklist::create([
                'crew_id'         => $crew->id,
                'reason'          => $request->reason,
                'blacklisted_at'  => $request->blacklisted_at,
                'blacklisted_by'  => auth()->id(),
                'previous_status' => $crew->status,
            ]);
            $crew->update(['status' => 'blacklisted']);
        });

        return back()->with('success', __(':value1 dimasukkan ke daftar blacklist.', ['value1' => $crew->full_name]));
    }

    public function lift(Request $request, Blacklist $blacklist): RedirectResponse
    {
        $request->validate(['lift_reason' => ['required', 'string', 'min:5', 'max:2000']], [], ['lift_reason' => __('alasan pencabutan')]);

        if (! $blacklist->isActive()) {
            return back()->with('error', __('Blacklist ini sudah dicabut.'));
        }

        DB::transaction(function () use ($request, $blacklist) {
            $blacklist->update(['lifted_at' => today(), 'lifted_by' => auth()->id(), 'lift_reason' => $request->lift_reason]);
            $prev = in_array($blacklist->previous_status, ['standby', 'leave', 'inactive']) ? $blacklist->previous_status : 'standby';
            $blacklist->crew->update(['status' => $prev]);
        });

        return back()->with('success', __('Blacklist berhasil dicabut.'));
    }
}
