<div class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>{{ __('applicant_experience.title') }}</span>
        <a href="{{ route('crew.applicants.experience.export', $applicant) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('applicant_experience.export') }}</a>
    </div>
    @if ($applicant->experience_entries)
        <div class="table-responsive" style="contain: layout paint">
            <table class="table table-sm mb-0">
                <thead><tr>
                    @foreach (\App\Support\ApplicantExperience::COLUMNS as $key => $heading)
                        <th scope="col" class="text-nowrap">{{ __('applicant_experience.'.$key) }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($applicant->experience_entries as $entry)
                        <tr>
                            @foreach (\App\Support\ApplicantExperience::COLUMNS as $key => $heading)
                                <td>{{ $entry[$key] ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card-body text-muted small">{{ __('applicant_experience.empty') }}</div>
    @endif
</div>
