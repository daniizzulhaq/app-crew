<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VerificationQueueController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->can('crews.verify'), 403);
        $type = in_array($request->query('type'), ['documents', 'certificates', 'medicals']) ? $request->query('type') : 'documents';
        $status = in_array($request->query('status'), ['pending', 'verified', 'rejected']) ? $request->query('status') : 'pending';
        $model = CrewRecordController::TYPES[$type]['model'];
        $relation = ['documents' => 'documentType', 'certificates' => 'certificateType', 'medicals' => 'clinic'][$type];
        $items = $model::with(['crew.rank', 'reviewer', $relation])->where('verification_status', $status)
            ->whereHas('crew', fn ($q) => $q->when($request->q, fn ($q, $term) => $q->search($term)))
            ->oldest('updated_at')->paginate(20)->withQueryString();

        return view('crew.verification', compact('items', 'type', 'status'));
    }
}
