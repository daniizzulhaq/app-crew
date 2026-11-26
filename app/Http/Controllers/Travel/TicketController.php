<?php

namespace App\Http\Controllers\Travel;

use App\Http\Requests\Travel\TicketRequest;
use App\Models\TravelTicket;
use App\Models\Vendor;
use Illuminate\Http\Request;

class TicketController extends TravelItemController
{
    protected string $model = TravelTicket::class;
    protected string $request = TicketRequest::class;
    protected string $module = 'tickets';
    protected string $view = 'travel.tickets';
    protected string $route = 'travel.tickets';
    protected string $label = 'Tiket';
    protected bool $hasFile = true;
    protected array $with = ['travelRequest.crew', 'currency', 'agent'];

    protected function filterQuery($query, Request $request): void
    {
        $query->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('booking_code', 'like', "%$s%")->orWhere('carrier', 'like', "%$s%")
            ->orWhere('flight_number', 'like', "%$s%")->orWhereHas('travelRequest.crew', fn ($c) => $c->where('full_name', 'like', "%$s%"))))
            ->when($request->transport_type, fn ($q, $v) => $q->where('transport_type', $v))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('departure_at', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->whereDate('departure_at', '<=', $d))
            ->orderByDesc('departure_at');
    }

    protected function defaults(Request $request): array
    {
        $tr = \App\Models\TravelRequest::find($request->travel_request_id);

        return parent::defaults($request) + [
            'transport_type'  => 'flight',
            'departure_place' => $tr?->origin,
            'arrival_place'   => $tr?->destination,
            'departure_at'    => $tr?->travel_date?->copy()->setTime(8, 0),
        ];
    }

    protected function extraOptions(): array
    {
        return ['agents' => Vendor::ofType('travel_agent')->pluck('name', 'id')];
    }
}
