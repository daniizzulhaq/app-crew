<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Services\ContractRequest;
use App\Models\Assignment;
use App\Models\Contract;
use App\Services\AssignmentService;
use App\Support\PrivateFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class ContractController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:contracts.view', only: ['index', 'pdf']),
        ];
    }

    public function index(Request $request): View
    {
        $items = Contract::query()
            ->with(['crew', 'assignment.vessel', 'assignment.rank', 'currency'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('contract_no', 'like', "%$s%")->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->when($request->status === 'active', fn ($q) => $q->whereHas('assignment', fn ($a) => $a->whereIn('status', ['approved', 'onboard'])))
            ->when($request->status === 'ending', fn ($q) => $q->whereHas('assignment', fn ($a) => $a->where('status', 'onboard'))->whereDate('end_date', '<=', today()->addDays(30)))
            ->latest('start_date')->paginate(20)->withQueryString();

        return view('services.contracts.index', [
            'items' => $items,
            'withoutContract' => Assignment::with(['crew', 'vessel'])->whereIn('status', ['approved', 'onboard'])->whereDoesntHave('contract')->get(),
        ]);
    }

    /** Simpan / perbarui kontrak dari halaman detail penempatan. */
    public function save(ContractRequest $request, Assignment $assignment, AssignmentService $service): RedirectResponse
    {
        if (in_array($assignment->status, ['cancelled'])) {
            return back()->with('error', __('Penempatan yang dibatalkan tidak dapat dibuatkan kontrak.'));
        }

        $data = $request->validated();
        $previousFile = $assignment->contract?->file_path;
        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('contracts', 'private');
        }

        $contract = $service->saveContract($assignment, $data);
        if (isset($data['file_path']) && $previousFile !== $data['file_path']) {
            PrivateFiles::deleteAfterCommit($previousFile);
        }

        return redirect()->route('services.assignments.show', $assignment)->with('success', __('Kontrak :value1 berhasil disimpan.', ['value1' => $contract->contract_no]));
    }

    public function pdf(Contract $contract)
    {
        $contract->load(['crew.nationality', 'assignment.vessel.flag', 'assignment.vessel.principal', 'assignment.rank', 'currency']);

        return Pdf::loadView('pdf.contract', ['contract' => $contract])
            ->setPaper('a4')
            ->stream(__('Kontrak-:value1.pdf', ['value1' => $contract->contract_no]));
    }
}
