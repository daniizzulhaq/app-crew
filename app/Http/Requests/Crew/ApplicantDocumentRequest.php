<?php

namespace App\Http\Requests\Crew;

class ApplicantDocumentRequest extends CrewDocumentRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('applicants.edit');
    }
}
