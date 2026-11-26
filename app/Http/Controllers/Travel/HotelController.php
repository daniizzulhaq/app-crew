<?php

namespace App\Http\Controllers\Travel;

use App\Http\Requests\Travel\HotelRequest;
use App\Models\TravelHotel;
use App\Models\Vendor;
use Illuminate\Http\Request;

class HotelController extends TravelItemController
{
    protected string $model = TravelHotel::class;
    protected string $request = HotelRequest::class;
    protected string $module = 'hotels';
    protected string $view = 'travel.hotels';
    protected string $route = 'travel.hotels';
    protected string $label = 'Hotel';
    protected array $with = ['travelRequest.crew', 'currency', 'vendor'];

    protected function filterQuery($query, Request $request): void
    {
        $query->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('hotel_name', 'like', "%$s%")
            ->orWhereHas('travelRequest.crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('check_in', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('check_in', '<=', $d))
            ->orderByDesc('check_in');
    }

    protected function defaults(Request $request): array
    {
        $tr = \App\Models\TravelRequest::find($request->travel_request_id);

        return parent::defaults($request) + [
            'check_in'  => $tr?->travel_date,
            'check_out' => $tr?->travel_date?->copy()->addDay(),
        ];
    }

    protected function extraOptions(): array
    {
        return ['hotels' => Vendor::ofType('hotel')->pluck('name', 'id')];
    }
}
