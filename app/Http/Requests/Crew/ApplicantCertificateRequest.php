<?php

namespace App\Http\Requests\Crew;

class ApplicantCertificateRequest extends CrewCertificateRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('applicants.edit');
    }
}
