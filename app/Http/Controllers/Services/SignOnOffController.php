<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Services\SignOffRequest;
use App\Http\Requests\Services\SignOnRequest;
use App\Models\Assignment;
use App\Models\Port;
use App\Services\AssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class SignOnOffController extends Controller implements HasMiddleware
{
    public function __construct(protected AssignmentService $service)
    {
    }

    public static function middleware(): array
    {
        return [new Middleware('permission:sign-on-off.view', only: ['index'])];
    }

    public function index(Request $request): View
    {
        $base = fn ($status) => Assignment::with(['crew', 'vessel', 'rank', 'contract'])
            ->where('status', $status)
            ->when($request->vessel_id, fn ($q, $v) => $q->where('vessel_id', $v));

        return view('services.sign.index', [
            'readyToSignOn' => $base('approved')->orderBy('planned_sign_on')->get(),
            'onboard'       => $base('onboard')->orderBy('planned_sign_off')->get(),
            'recent'        => Assignment::with(['crew', 'vessel', 'rank', 'signOffPort'])->where('status', 'completed')->latest('sign_off_date')->limit(10)->get(),
            'ports'         => Port::with('country')->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.', '.$p->country->code]),
            'vessels'       => \App\Models\Vessel::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function signOn(SignOnRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->service->signOn($assignment, $request->validated());

        return back()->with('success', __(':value1 sign on di :value2.', ['value1' => $assignment->crew->full_name, 'value2' => $assignment->vessel->name]));
    }

    public function signOff(SignOffRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->service->signOff($assignment, $request->validated());

        return back()->with('success', __(':value1 sign off. Riwayat berlayar tercatat & status crew kembali Standby.', ['value1' => $assignment->crew->full_name]));
    }
}
