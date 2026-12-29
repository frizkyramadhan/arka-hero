<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FlightRequest;
use App\Models\FlightRequestIssuance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FlightSearchApiController extends Controller
{
    private const RESULT_LIMIT = 50;

    /**
     * GET /api/v1/flight-search
     *
     * Combined FRF + LG lookup.
     * Query: nik, booking_code, q (at least one required)
     */
    public function search(Request $request): JsonResponse
    {
        $nik = trim((string) $request->input('nik', ''));
        $bookingCode = trim((string) $request->input('booking_code', ''));
        $q = trim((string) $request->input('q', ''));

        if ($nik === '' && $bookingCode === '' && $q === '') {
            return response()->json([
                'success' => false,
                'message' => 'Provide at least one of: nik, booking_code, q.',
            ], 422);
        }

        $frIds = collect();
        $lgIds = collect();

        if ($bookingCode !== '') {
            [$bookingFrIds, $bookingLgIds] = $this->idsByBookingCode($bookingCode);
            $frIds = $frIds->merge($bookingFrIds);
            $lgIds = $lgIds->merge($bookingLgIds);
        }

        if ($nik !== '') {
            [$nikFrIds, $nikLgIds] = $this->idsByNik($nik);
            if ($bookingCode !== '') {
                $frIds = $frIds->intersect($nikFrIds)->values();
                $lgIds = $lgIds->intersect($nikLgIds)->values();
            } else {
                $frIds = $frIds->merge($nikFrIds);
                $lgIds = $lgIds->merge($nikLgIds);
            }
        }

        if ($q !== '') {
            [$qFrIds, $qLgIds] = $this->idsByGeneralQuery($q);
            if ($bookingCode !== '' || $nik !== '') {
                $frIds = $frIds->intersect($qFrIds)->values();
                $lgIds = $lgIds->intersect($qLgIds)->values();
            } else {
                $frIds = $frIds->merge($qFrIds);
                $lgIds = $lgIds->merge($qLgIds);
            }
        }

        [$frIds, $lgIds] = $this->expandLinkedIds($frIds, $lgIds, $bookingCode !== '');

        $flightRequests = FlightRequest::query()
            ->whereIn('id', $frIds->unique()->all())
            ->with([
                'employee',
                'leaveRequest',
                'officialTravel.details.follower.employee',
                'followers.employee',
                'followers.administration',
                'details',
            ])
            ->orderByDesc('created_at')
            ->limit(self::RESULT_LIMIT)
            ->get();

        $issuances = FlightRequestIssuance::query()
            ->whereIn('id', $lgIds->unique()->all())
            ->where(function ($query) use ($flightRequests) {
                $query->whereHas('flightRequests', fn ($fr) => $fr->whereIn('flight_requests.id', $flightRequests->modelKeys()))
                    ->orWhereDoesntHave('flightRequests');
            })
            ->with([
                'flightRequests',
                'businessPartner',
                'issuanceDetails.employee.activeAdministration',
                'issuanceDetails.flightRequestDetail',
            ])
            ->orderByDesc('issued_date')
            ->limit(self::RESULT_LIMIT)
            ->get();

        $results = $flightRequests->map(function (FlightRequest $fr) use ($issuances) {
            $linked = $issuances->filter(fn (FlightRequestIssuance $lg) => $lg->flightRequests->contains('id', $fr->id));

            return [
                'frf' => $this->frf($fr),
                'lg' => $linked->map(fn (FlightRequestIssuance $lg) => $this->lg($lg, $fr))->values(),
            ];
        });

        $issuances->filter(fn (FlightRequestIssuance $lg) => $lg->flightRequests->isEmpty())
            ->each(fn (FlightRequestIssuance $lg) => $results->push(['frf' => null, 'lg' => [$this->lg($lg)]]));

        return response()->json([
            'success' => true,
            'data' => $results->values(),
            'meta' => [
                'frf_count' => $flightRequests->count(),
                'lg_count' => $issuances->count(),
                'limit' => self::RESULT_LIMIT,
            ],
        ]);
    }

    /**
     * @return array{0: Collection<int, string>, 1: Collection<int, string>}
     */
    private function idsByBookingCode(string $bookingCode): array
    {
        $term = $this->like($bookingCode);

        $issuances = FlightRequestIssuance::query()
            ->with(['flightRequests', 'issuanceDetails.flightRequestDetail'])
            ->whereHas('issuanceDetails', fn ($q) => $q->where('booking_code', 'like', $term))
            ->get();

        $lgIds = $issuances->pluck('id');
        $frIds = $issuances->flatMap(function (FlightRequestIssuance $issuance) {
            return $issuance->flightRequests->pluck('id')
                ->merge($issuance->issuanceDetails->pluck('flightRequestDetail.flight_request_id'));
        })->filter();

        return [$frIds->values(), $lgIds->values()];
    }

    /**
     * @return array{0: Collection<int, string>, 1: Collection<int, string>}
     */
    private function idsByNik(string $nik): array
    {
        $term = $this->like($nik);

        $frIds = FlightRequest::query()
            ->where(function ($q) use ($term) {
                $q->where('nik', 'like', $term)
                    ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term))
                    ->orWhereHas('officialTravel.details.follower', fn ($aq) => $aq->where('nik', 'like', $term))
                    ->orWhereHas('issuances.issuanceDetails.employee.administrations', fn ($aq) => $aq->where('nik', 'like', $term));
            })
            ->pluck('id');

        $lgIds = FlightRequestIssuance::query()
            ->where(function ($q) use ($term) {
                $q->whereHas('flightRequests', function ($fr) use ($term) {
                    $fr->where('nik', 'like', $term)
                        ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term))
                        ->orWhereHas('officialTravel.details.follower', fn ($aq) => $aq->where('nik', 'like', $term));
                })->orWhereHas('issuanceDetails.employee.administrations', fn ($aq) => $aq->where('nik', 'like', $term));
            })
            ->pluck('id');

        $frIdsFromLg = FlightRequestIssuance::query()
            ->whereIn('id', $lgIds)
            ->with('flightRequests')
            ->get()
            ->flatMap(fn (FlightRequestIssuance $lg) => $lg->flightRequests->pluck('id'));

        return [$frIds->merge($frIdsFromLg)->unique()->values(), $lgIds->values()];
    }

    /**
     * @return array{0: Collection<int, string>, 1: Collection<int, string>}
     */
    private function idsByGeneralQuery(string $q): array
    {
        [$bookingFr, $bookingLg] = $this->idsByBookingCode($q);
        [$nikFr, $nikLg] = $this->idsByNik($q);
        $term = $this->like($q);

        $frIds = FlightRequest::query()
            ->where(function ($query) use ($term) {
                $query->where('form_number', 'like', $term)
                    ->orWhere('employee_name', 'like', $term)
                    ->orWhere('purpose_of_travel', 'like', $term);
            })
            ->pluck('id');

        $lgIds = FlightRequestIssuance::query()
            ->where(function ($query) use ($term) {
                $query->where('issued_number', 'like', $term)
                    ->orWhere('letter_number', 'like', $term)
                    ->orWhereHas('issuanceDetails', fn ($tq) => $tq->where('passenger_name', 'like', $term));
            })
            ->pluck('id');

        return [
            $bookingFr->merge($nikFr)->merge($frIds)->unique()->values(),
            $bookingLg->merge($nikLg)->merge($lgIds)->unique()->values(),
        ];
    }

    /**
     * @param  Collection<int, string>  $frIds
     * @param  Collection<int, string>  $lgIds
     * @return array{0: Collection<int, string>, 1: Collection<int, string>}
     */
    private function expandLinkedIds(Collection $frIds, Collection $lgIds, bool $bookingScoped): array
    {
        if ($frIds->isNotEmpty()) {
            $lgFromFr = FlightRequest::query()
                ->whereIn('id', $frIds)
                ->with('issuances')
                ->get()
                ->flatMap(fn (FlightRequest $fr) => $fr->issuances->pluck('id'));

            if ($bookingScoped && $lgIds->isNotEmpty()) {
                $lgIds = $lgIds->merge($lgFromFr->intersect($lgIds))->unique()->values();
            } else {
                $lgIds = $lgIds->merge($lgFromFr)->unique()->values();
            }
        }

        if ($lgIds->isNotEmpty()) {
            $frFromLg = FlightRequestIssuance::query()
                ->whereIn('id', $lgIds)
                ->with('flightRequests')
                ->get()
                ->flatMap(fn (FlightRequestIssuance $lg) => $lg->flightRequests->pluck('id'));
            $frIds = $frIds->merge($frFromLg)->unique()->values();
        }

        return [$frIds, $lgIds];
    }

    /**
     * @return array<string, mixed>
     */
    private function frf(FlightRequest $fr): array
    {
        $followers = $fr->request_type === FlightRequest::TYPE_TRAVEL_BASED
            ? collect($fr->officialTravel?->details)->filter(fn ($d) => $d->follower)->map(fn ($d) => [
                'nik' => $d->follower->nik,
                'name' => $d->follower->employee?->fullname,
            ])
            : $fr->followers->map(fn ($f) => [
                'nik' => $f->nik ?: $f->administration?->nik,
                'name' => $f->displayName(),
            ]);

        return [
            'id' => $fr->id,
            'form_number' => $fr->form_number,
            'status' => $fr->status,
            'request_type' => $fr->request_type,
            'reference_number' => $fr->officialTravel?->official_travel_number ?? $fr->leaveRequest?->register_number,
            'requested_at' => $fr->requested_at?->format('Y-m-d'),
            'nik' => $fr->nik,
            'employee_name' => $fr->employee_name ?? $fr->employee?->fullname,
            'department' => $fr->department,
            'project' => $fr->project,
            'purpose_of_travel' => $fr->purpose_of_travel,
            'followers' => $followers->values(),
            'flights' => $fr->details->sortBy('segment_order')->map(fn ($d) => [
                'segment_type' => $d->segment_type,
                'flight_date' => $d->flight_date?->format('Y-m-d'),
                'flight_time' => $d->flight_time?->format('H:i'),
                'departure_city' => $d->departure_city,
                'arrival_city' => $d->arrival_city,
                'airline' => $d->airline,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lg(FlightRequestIssuance $lg, ?FlightRequest $fr = null): array
    {
        $tickets = $lg->issuanceDetails->filter(function ($ticket) use ($fr) {
            $owner = $ticket->flightRequestDetail?->flight_request_id;

            return ! $fr || ! $owner || $owner === $fr->id;
        });

        return [
            'id' => $lg->id,
            'issued_number' => $lg->issued_number,
            'issued_date' => optional($lg->issued_date)->format('Y-m-d'),
            'status' => $lg->status,
            'business_partner' => $lg->businessPartner?->bp_name,
            ...$lg->invoiceSummary(),
            'total_ticket_price' => (float) $tickets->sum('ticket_price'),
            'total_company_amount' => (float) $tickets->sum('company_amount'),
            'total_advance_amount' => (float) $tickets->sum('advance_amount'),
            'tickets' => $tickets->map(fn ($ticket) => [
                'booking_code' => $ticket->booking_code,
                'nik' => $fr && $ticket->employee_id && $ticket->employee_id === $fr->employee_id
                    ? $fr->nik
                    : $ticket->employee?->activeAdministration?->nik,
                'passenger_name' => $ticket->resolved_passenger_name,
                'detail_reservation' => $ticket->detail_reservation ?: $ticket->flightRequestDetail?->reservationText(),
                'ticket_price' => $ticket->ticket_price !== null ? (float) $ticket->ticket_price : null,
                'company_amount' => $ticket->company_amount !== null ? (float) $ticket->company_amount : null,
                'advance_amount' => $ticket->advance_amount !== null ? (float) $ticket->advance_amount : null,
            ])->values(),
        ];
    }

    private function like(string $value): string
    {
        return '%'.addcslashes(trim($value), '%_\\').'%';
    }
}
