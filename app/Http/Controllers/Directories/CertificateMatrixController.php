<?php

namespace App\Http\Controllers\Directories;

use App\Http\Controllers\Controller;
use App\Http\Requests\Directories\CertificateMatrixRequest;
use App\Models\CertificateMatrix;
use App\Models\CertificateType;
use App\Models\Rank;
use App\Models\VesselType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CertificateMatrixController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:certificate-matrix.view', only: ['index']),
            new Middleware('permission:certificate-matrix.edit', only: ['update', 'copy']),
        ];
    }

    public function index(Request $request): View
    {
        $vesselTypes = VesselType::active()->orderBy('name')->get();
        $selected = $vesselTypes->firstWhere('id', (int) $request->vessel_type_id) ?? $vesselTypes->first();

        $matrix = $selected
            ? CertificateMatrix::where('vessel_type_id', $selected->id)->get()
                ->groupBy('rank_id')->map(fn ($g) => $g->pluck('certificate_type_id')->all())
            : collect();

        return view('directories.certificate-matrix.index', [
            'vesselTypes' => $vesselTypes,
            'selected'    => $selected,
            'ranks'       => Rank::active()->ordered()->get(),
            'certTypes'   => CertificateType::active()->orderByRaw("CASE category WHEN 'coc' THEN 1 WHEN 'endorsement' THEN 2 WHEN 'cop' THEN 3 ELSE 4 END")->orderBy('code')->get(),
            'matrix'      => $matrix,
        ]);
    }

    public function update(CertificateMatrixRequest $request, VesselType $vesselType): RedirectResponse
    {
        $input = $request->validated('matrix', []);

        DB::transaction(function () use ($vesselType, $input) {
            $before = CertificateMatrix::where('vessel_type_id', $vesselType->id)->count();
            CertificateMatrix::where('vessel_type_id', $vesselType->id)->delete();

            $rows = [];
            foreach ($input as $rankId => $certIds) {
                foreach (array_unique((array) $certIds) as $certId) {
                    $rows[] = [
                        'rank_id' => (int) $rankId, 'vessel_type_id' => $vesselType->id, 'certificate_type_id' => (int) $certId,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
            CertificateMatrix::insert($rows);

            activity('certificate-matrix')->performedOn($vesselType)->event('updated')
                ->withProperties(['jumlah_sebelum' => $before, 'jumlah_sesudah' => count($rows)])
                ->log('certificate matrix diperbarui');
        });

        return redirect()->route('directories.certificate-matrix.index', ['vessel_type_id' => $vesselType->id])
            ->with('success', __('Certificate matrix :value1 berhasil disimpan.', ['value1' => $vesselType->name]));
    }

    /** Salin matrix dari jenis kapal lain. */
    public function copy(Request $request, VesselType $vesselType): RedirectResponse
    {
        $request->validate(['from_vessel_type_id' => ['required', 'exists:vessel_types,id', 'different:'.$vesselType->id]]);

        DB::transaction(function () use ($request, $vesselType) {
            CertificateMatrix::where('vessel_type_id', $vesselType->id)->delete();
            $rows = CertificateMatrix::where('vessel_type_id', $request->from_vessel_type_id)->get()
                ->map(fn ($m) => ['rank_id' => $m->rank_id, 'vessel_type_id' => $vesselType->id, 'certificate_type_id' => $m->certificate_type_id, 'created_at' => now(), 'updated_at' => now()])
                ->all();
            CertificateMatrix::insert($rows);
            activity('certificate-matrix')->performedOn($vesselType)->event('updated')
                ->withProperties(['disalin_dari' => VesselType::find($request->from_vessel_type_id)?->name])
                ->log('certificate matrix disalin');
        });

        return redirect()->route('directories.certificate-matrix.index', ['vessel_type_id' => $vesselType->id])
            ->with('success', __('Certificate matrix berhasil disalin.'));
    }
}
