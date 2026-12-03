<?php

namespace App\Http\Controllers\Crew;

use App\Exports\ApplicantExperienceExport;
use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Services\ApplicantExperienceImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApplicantExperienceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:applicants.create|applicants.edit', only: ['template', 'import']),
            new Middleware('permission:applicants.view', only: ['export']),
        ];
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new ApplicantExperienceExport, 'experience-summary-template.xlsx');
    }

    public function import(Request $request, ApplicantExperienceImporter $importer): JsonResponse
    {
        $request->validate(['experience_file' => ['required', 'file', 'mimes:xlsx', 'max:5120']]);

        return response()->json(['entries' => $importer->read($request->file('experience_file'))]);
    }

    public function export(Applicant $applicant): BinaryFileResponse
    {
        return Excel::download(new ApplicantExperienceExport($applicant->experience_entries ?? []), 'experience-summary-'.$applicant->id.'.xlsx');
    }
}
