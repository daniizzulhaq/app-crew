<?php

namespace App\Http\Controllers\Travel;

use App\Http\Requests\Travel\VisaRequest;
use App\Models\Country;
use App\Models\Crew;
use App\Models\TravelVisa;
use Illuminate\Http\Request;

class VisaController extends TravelItemController
{
    protected string $model = TravelVisa::class;
    protected string $request = VisaRequest::class;
    protected string $module = 'visas';
    protected string $view = 'travel.visas';
    protected string $route = 'travel.visas';
    protected string $label = 'Visa';
    protected bool $hasFile = true;
    protected array $with = ['crew', 'country', 'currency', 'travelRequest'];

    protected function filterQuery($query, Request $request): void
    {
        $query->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('visa_number', 'like', "%$s%")
            ->orWhereHas('crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->when($request->country_id, fn ($q, $v) => $q->where('country_id', $v))
            ->when($request->valid === '1', fn ($q) => $q->whereDate('expiry_date', '>=', today()))
            ->orderByDesc('expiry_date');
    }

    /** Visa tidak mengubah status travel request. */
    protected function afterSave($item): void
    {
    }

    protected function extraOptions(): array
    {
        return [
            'crews'     => Crew::orderBy('full_name')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->crew_no - $c->full_name"]),
            'countries' => Country::orderBy('name')->pluck('name', 'id'),
        ];
    }
}
