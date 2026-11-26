<div class="card-header d-flex justify-content-between align-items-center">
    <span>{{ __('Standard Manning vs Crew Onboard') }}</span>
    @can('manning-scales.edit')
        <a href="{{ route('vessels.manning-scales.edit', $vessel) }}" class="btn btn-light btn-sm"><i class="bi bi-pencil me-1"></i>{{ __('Ubah Manning Scale') }}</a>
    @endcan
</div>
@include('vessels.partials.manning-table', ['comparison' => $comparison])
