<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApprovalPlanController;
use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\ApprovalPlan;
use App\Models\BusinessPartner;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FlightRequest;
use App\Models\FlightRequestDetail;
use App\Models\FlightRequestIssuance;
use App\Models\FlightRequestIssuanceDetail;
use App\Models\LetterNumber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FlightIssuanceApiController extends Controller
{
    /**
     * GET /api/v1/flight-issuances
     *
     * Query: per_page, issued_number, fr_number, business_partner_id, status,
     *        nik, booking_code, has_invoice, date_from, date_to, search
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 25)));

        $query = FlightRequestIssuance::query()
            ->with(['businessPartner', 'issuedBy', 'letterNumber', 'issuanceDetails', 'flightRequests'])
            ->orderByDesc('issued_date')
            ->orderByDesc('created_at');

        if ($request->filled('issued_number')) {
            $query->where('issued_number', 'like', '%'.$request->issued_number.'%');
        }

        if ($request->filled('fr_number')) {
            $query->whereHas('flightRequests', fn ($q) => $q->where('form_number', 'like', '%'.$request->fr_number.'%'));
        }

        if ($request->filled('business_partner_id')) {
            $query->where('business_partner_id', $request->business_partner_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('booking_code')) {
            $term = '%'.addcslashes(trim((string) $request->booking_code), '%_\\').'%';
            $query->whereHas('issuanceDetails', fn ($q) => $q->where('booking_code', 'like', $term));
        }

        if ($request->filled('nik')) {
            $this->applyNikFilter($query, (string) $request->nik);
        }

        if ($request->filled('has_invoice')) {
            $request->boolean('has_invoice')
                ? $query->whereNotNull('invoice_number')->where('invoice_number', '!=', '')
                : $query->where(fn ($q) => $q->whereNull('invoice_number')->orWhere('invoice_number', ''));
        }

        if ($request->filled('date_from')) {
            $query->where('issued_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('issued_date', '<=', $request->date_to);
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('issued_number', 'like', $term)
                    ->orWhere('letter_number', 'like', $term)
                    ->orWhereHas('businessPartner', fn ($bp) => $bp->where('bp_name', 'like', $term))
                    ->orWhereHas('flightRequests', function ($fr) use ($term) {
                        $fr->where('form_number', 'like', $term)
                            ->orWhere('nik', 'like', $term)
                            ->orWhere('employee_name', 'like', $term)
                            ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term));
                    })
                    ->orWhereHas('issuanceDetails', function ($tq) use ($term) {
                        $tq->where('booking_code', 'like', $term)
                            ->orWhere('passenger_name', 'like', $term)
                            ->orWhereHas('employee.administrations', fn ($aq) => $aq->where('nik', 'like', $term));
                    });
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map(fn (FlightRequestIssuance $issuance) => $this->summary($issuance))->values(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    /**
     * GET /api/v1/flight-issuances/eligible-flight-requests
     */
    public function eligibleFlightRequests(Request $request): JsonResponse
    {
        $query = FlightRequest::query()
            ->with(['details', 'employee', 'followers'])
            ->whereIn('status', [FlightRequest::STATUS_APPROVED, FlightRequest::STATUS_ISSUED])
            ->orderByDesc('created_at');

        if ($request->filled('form_number')) {
            $query->where('form_number', 'like', '%'.$request->form_number.'%');
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('form_number', 'like', $term)
                    ->orWhere('employee_name', 'like', $term)
                    ->orWhere('nik', 'like', $term);
            });
        }

        $rows = $query->limit(min(200, max(1, (int) $request->input('limit', 100))))
            ->get()
            ->map(fn (FlightRequest $fr) => [
                'id' => $fr->id,
                'form_number' => $fr->form_number,
                'status' => $fr->status,
                'request_type' => $fr->request_type,
                'employee_name' => $fr->employee_name ?? $fr->employee?->fullname,
                'nik' => $fr->nik,
                'purpose_of_travel' => $fr->purpose_of_travel,
                'can_be_issued' => $fr->canBeIssued(),
                'segments' => $fr->details->sortBy('segment_order')->values()->map(fn (FlightRequestDetail $d) => [
                    'id' => $d->id,
                    'segment_order' => $d->segment_order,
                    'segment_type' => $d->segment_type,
                    'flight_date' => optional($d->flight_date)->format('Y-m-d'),
                    'departure_city' => $d->departure_city,
                    'arrival_city' => $d->arrival_city,
                    'airline' => $d->airline,
                    'flight_time' => $d->flight_time ? Carbon::parse($d->flight_time)->format('H:i') : null,
                    'label' => $d->optionLabel($fr->form_number),
                    'reservation_text' => $d->reservationText(),
                ]),
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * GET /api/v1/flight-issuances/lookups
     *
     * Query: flight_request_ids[] (optional, to include flight segments)
     */
    public function lookups(Request $request): JsonResponse
    {
        $flightRequestIds = $request->input('flight_request_ids', []);
        if (! is_array($flightRequestIds)) {
            $flightRequestIds = array_filter(explode(',', (string) $flightRequestIds));
        }

        $flightRequests = collect();
        if (! empty($flightRequestIds)) {
            $flightRequests = FlightRequest::with($this->flightRequestFollowerRelations())
                ->whereIn('id', $flightRequestIds)
                ->get();
        }

        $employees = Employee::with('activeAdministration')
            ->whereHas('administrations', fn ($q) => $q->where('is_active', 1))
            ->orderBy('fullname')
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'fullname' => $employee->fullname,
                'nik' => $employee->activeAdministration?->nik,
                'label' => sprintf('%s (%s)', $employee->fullname, $employee->activeAdministration?->nik ?? 'N/A'),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'business_partners' => BusinessPartner::active()->orderBy('bp_name')->get()->map(fn (BusinessPartner $bp) => [
                    'id' => $bp->id,
                    'bp_code' => $bp->bp_code,
                    'bp_name' => $bp->bp_name,
                    'bp_type' => $bp->bp_type,
                    'status' => $bp->status,
                ])->values(),
                'letter_numbers' => $this->letterNumberLookup($request),
                'employees' => $employees,
                'flight_requests' => $flightRequests->map(fn (FlightRequest $fr) => [
                    'id' => $fr->id,
                    'form_number' => $fr->form_number,
                    'status' => $fr->status,
                    'employee_name' => $fr->employee_name ?? $fr->employee?->fullname,
                    'can_be_issued' => $fr->canBeIssued(),
                ])->values(),
                'flight_segments' => $this->buildFlightSegments($flightRequests),
                'company_letter_label' => Company::letterLabel(),
                'issued_number_pattern' => '{letter_number}/'.Company::letterLabel().'/LG/{roman_month}/{year}',
            ],
        ]);
    }

    /**
     * GET /api/v1/flight-issuances/preview-issued-number
     *
     * Query: letter_number_id, issued_date
     */
    public function previewIssuedNumber(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'letter_number_id' => 'required|exists:letter_numbers,id',
            'issued_date' => 'nullable|date',
        ]);

        $letterNumber = LetterNumber::findOrFail($validated['letter_number_id']);
        $issuedDate = ! empty($validated['issued_date']) ? Carbon::parse($validated['issued_date']) : now();

        return response()->json([
            'success' => true,
            'data' => [
                'letter_number_id' => $letterNumber->id,
                'letter_number' => $letterNumber->letter_number,
                'letter_number_status' => $letterNumber->status,
                'issued_date' => $issuedDate->toDateString(),
                'issued_number' => $this->formatIssuedNumber($letterNumber->letter_number, $issuedDate),
            ],
        ]);
    }

    /**
     * POST /api/v1/flight-issuances
     */
    public function store(Request $request): JsonResponse
    {
        $flightRequestIds = $request->input('flight_request_ids', []);
        if (empty($flightRequestIds) && $request->filled('flight_request_id')) {
            $flightRequestIds = [$request->input('flight_request_id')];
            $request->merge(['flight_request_ids' => $flightRequestIds]);
        }

        $validated = $this->normalizeInvoice($this->validatePayload($request, true));
        $this->assertPassengers($validated['details']);
        $this->assertFlightSegmentsBelongToRequests($validated['details'], $validated['flight_request_ids']);

        $flightRequests = FlightRequest::whereIn('id', $validated['flight_request_ids'])->get();
        $invalid = $flightRequests->filter(fn (FlightRequest $fr) => ! $fr->canBeIssued());
        if ($invalid->isNotEmpty()) {
            return $this->fail('Flight Request(s) must be approved or issued: '.$invalid->pluck('form_number')->join(', '), 422);
        }

        $issuedNumber = $validated['issued_number'] ?? null;
        if (! $issuedNumber && ! empty($validated['letter_number_id'])) {
            $letterNumber = LetterNumber::find($validated['letter_number_id']);
            $issuedNumber = $this->formatIssuedNumber($letterNumber->letter_number, Carbon::parse($validated['issued_date']));
        }
        if (! $issuedNumber) {
            return $this->fail('issued_number is required when letter_number_id is empty.', 422);
        }
        if (FlightRequestIssuance::where('issued_number', $issuedNumber)->exists()) {
            return $this->fail('issued_number already exists.', 422);
        }

        try {
            $issuance = DB::transaction(function () use ($validated, $issuedNumber) {
                $letterNumber = ! empty($validated['letter_number_id'])
                    ? LetterNumber::find($validated['letter_number_id'])
                    : null;

                $issuance = FlightRequestIssuance::create([
                    'issued_number' => $issuedNumber,
                    'issued_date' => $validated['issued_date'],
                    'letter_number_id' => $validated['letter_number_id'] ?? null,
                    'letter_number' => $letterNumber?->letter_number,
                    'business_partner_id' => $validated['business_partner_id'] ?? null,
                    'issued_by' => $validated['issued_by'],
                    'issued_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                    'invoice_number' => $validated['invoice_number'] ?? null,
                    'invoice_date' => $validated['invoice_date'] ?? null,
                    'manual_approvers' => $validated['manual_approvers'] ?? null,
                    'status' => FlightRequestIssuance::STATUS_PENDING,
                ]);

                $issuance->flightRequests()->attach($validated['flight_request_ids']);

                if (! empty($validated['letter_number_id'])) {
                    $issuance->assignLetterNumber($validated['letter_number_id']);
                }

                foreach ($validated['details'] as $detail) {
                    $this->createTicket($issuance, $detail);
                }

                if (! empty($validated['manual_approvers'])) {
                    app(ApprovalPlanController::class)->create_manual_approval_plan('flight_request_issuance', $issuance->id);
                }

                FlightRequest::whereIn('id', $validated['flight_request_ids'])
                    ->update(['status' => FlightRequest::STATUS_ISSUED]);

                return $issuance;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('API Flight Issuance creation failed: '.$e->getMessage());

            return $this->fail('Failed to create Issuance: '.$e->getMessage(), 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Letter of Guarantee issued successfully for '.$flightRequests->count().' Flight Request(s).',
            'data' => $this->detail($issuance->fresh()),
        ], 201);
    }

    /**
     * GET /api/v1/flight-issuances/{flightIssuance}
     */
    public function show(FlightRequestIssuance $flightIssuance): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->detail($flightIssuance),
        ]);
    }

    /**
     * PUT /api/v1/flight-issuances/{flightIssuance}
     */
    public function update(Request $request, FlightRequestIssuance $flightIssuance): JsonResponse
    {
        $validated = $this->normalizeInvoice($this->validatePayload($request, false, $flightIssuance->id));
        $this->assertPassengers($validated['details']);

        $linkedFrIds = $flightIssuance->flightRequests()->pluck('flight_requests.id')->all();
        $this->assertFlightSegmentsBelongToRequests($validated['details'], $linkedFrIds);

        try {
            DB::transaction(function () use ($flightIssuance, $validated) {
                $currentApprovers = $flightIssuance->manual_approvers ?? [];
                $newApprovers = $validated['manual_approvers'] ?? [];
                $approversChanged = json_encode($currentApprovers) !== json_encode($newApprovers);

                $flightIssuance->update([
                    'issued_number' => $validated['issued_number'],
                    'issued_date' => $validated['issued_date'],
                    'business_partner_id' => $validated['business_partner_id'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'invoice_number' => array_key_exists('invoice_number', $validated) ? $validated['invoice_number'] : $flightIssuance->invoice_number,
                    'invoice_date' => array_key_exists('invoice_date', $validated) ? $validated['invoice_date'] : $flightIssuance->invoice_date,
                    'manual_approvers' => ! empty($validated['manual_approvers']) ? $validated['manual_approvers'] : null,
                ]);

                if (($validated['letter_number_id'] ?? null) != $flightIssuance->letter_number_id) {
                    if ($flightIssuance->letter_number_id) {
                        $flightIssuance->releaseLetterNumber();
                    }
                    if (! empty($validated['letter_number_id'])) {
                        $flightIssuance->assignLetterNumber($validated['letter_number_id']);
                    }
                }

                if ($approversChanged) {
                    ApprovalPlan::where('document_id', $flightIssuance->id)
                        ->where('document_type', 'flight_request_issuance')
                        ->delete();

                    if (! empty($validated['manual_approvers'])) {
                        app(ApprovalPlanController::class)->create_manual_approval_plan('flight_request_issuance', $flightIssuance->id);
                    }
                }

                $existingIds = [];
                foreach ($validated['details'] as $detail) {
                    if (! empty($detail['id'])) {
                        $existingDetail = FlightRequestIssuanceDetail::where('id', $detail['id'])
                            ->where('flight_request_issuance_id', $flightIssuance->id)
                            ->first();
                        if ($existingDetail) {
                            $existingDetail->update($this->ticketAttributes($detail));
                            $existingIds[] = $existingDetail->id;
                        }
                    } else {
                        $created = $this->createTicket($flightIssuance, $detail);
                        $existingIds[] = $created->id;
                    }
                }

                FlightRequestIssuanceDetail::where('flight_request_issuance_id', $flightIssuance->id)
                    ->whereNotIn('id', $existingIds)
                    ->delete();
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('API Flight Issuance update failed: '.$e->getMessage());

            return $this->fail('Failed to update Issuance: '.$e->getMessage(), 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Issuance updated successfully.',
            'data' => $this->detail($flightIssuance->fresh()),
        ]);
    }

    /**
     * PUT /api/v1/flight-issuances/{flightIssuance}/invoice
     */
    public function updateInvoice(Request $request, FlightRequestIssuance $flightIssuance): JsonResponse
    {
        return $this->saveInvoice($request, $flightIssuance);
    }

    /**
     * PUT /api/v1/flight-issuances/invoice
     *
     * Body: issued_number, invoice_number, invoice_date
     */
    public function updateInvoiceByNumber(Request $request): JsonResponse
    {
        $issuedNumber = trim((string) $request->input('issued_number', ''));
        if ($issuedNumber === '') {
            return $this->fail('issued_number is required.', 422);
        }

        $issuance = FlightRequestIssuance::where('issued_number', $issuedNumber)->first();
        if (! $issuance) {
            return $this->fail('Letter of Guarantee not found.', 404);
        }

        return $this->saveInvoice($request, $issuance);
    }

    private function saveInvoice(Request $request, FlightRequestIssuance $issuance): JsonResponse
    {
        $validated = $this->normalizeInvoice($request->validate([
            'invoice_number' => 'nullable|string|max:100',
            'invoice_date' => 'nullable|date',
        ]));

        if (! $request->exists('invoice_number')) {
            return $this->fail('invoice_number is required. Send null to clear the invoice.', 422);
        }

        $issuance->update([
            'invoice_number' => $validated['invoice_number'] ?? null,
            'invoice_date' => $validated['invoice_date'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $issuance->has_invoice ? 'LG invoice updated.' : 'LG invoice cleared.',
            'data' => [
                'id' => $issuance->id,
                'issued_number' => $issuance->issued_number,
                ...$issuance->invoiceSummary(),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeInvoice(array $validated): array
    {
        if (array_key_exists('invoice_number', $validated)) {
            $number = trim((string) ($validated['invoice_number'] ?? ''));
            $validated['invoice_number'] = $number !== '' ? $number : null;
            if ($validated['invoice_number'] === null) {
                $validated['invoice_date'] = null;
            }
        }

        return $validated;
    }

    /**
     * DELETE /api/v1/flight-issuances/{flightIssuance}
     */
    public function destroy(FlightRequestIssuance $flightIssuance): JsonResponse
    {
        $flightIssuance->load('flightRequests');
        $linkedFlightRequestIds = $flightIssuance->flightRequests->pluck('id')->toArray();

        try {
            DB::transaction(function () use ($flightIssuance, $linkedFlightRequestIds) {
                ApprovalPlan::where('document_id', $flightIssuance->id)
                    ->where('document_type', 'flight_request_issuance')
                    ->delete();

                $flightIssuance->flightRequests()->detach();
                $flightIssuance->issuanceDetails()->delete();
                $flightIssuance->delete();

                foreach ($linkedFlightRequestIds as $frId) {
                    $fr = FlightRequest::find($frId);
                    if (! $fr) {
                        continue;
                    }
                    if ($fr->issuances()->count() === 0 && $fr->status === FlightRequest::STATUS_ISSUED) {
                        $fr->update(['status' => FlightRequest::STATUS_APPROVED]);
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('API Flight Issuance delete failed: '.$e->getMessage());

            return $this->fail('Failed to delete Issuance.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Letter of Guarantee deleted successfully.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $creating, ?string $ignoreId = null): array
    {
        $unique = 'unique:flight_request_issuances,issued_number';
        if ($ignoreId) {
            $unique .= ','.$ignoreId;
        }

        $rules = [
            'issued_date' => 'required|date',
            'letter_number_id' => 'nullable|exists:letter_numbers,id',
            'business_partner_id' => 'nullable|exists:business_partners,id',
            'notes' => 'nullable|string',
            'invoice_number' => 'nullable|string|max:100',
            'invoice_date' => 'nullable|date',
            'manual_approvers' => 'nullable|array',
            'manual_approvers.*' => 'exists:users,id',
            'details' => 'required|array|min:1|max:100',
            'details.*.ticket_order' => 'required|integer|min:1',
            'details.*.flight_request_detail_id' => 'required|exists:flight_request_details,id',
            'details.*.booking_code' => 'nullable|string|max:50',
            'details.*.detail_reservation' => 'nullable|string',
            'details.*.passenger_manual' => 'nullable|in:0,1,true,false',
            'details.*.employee_id' => 'nullable|exists:employees,id',
            'details.*.passenger_name' => 'nullable|string|max:255',
            'details.*.ticket_price' => 'nullable|numeric|min:0',
            'details.*.service_charge' => 'nullable|numeric|min:0',
            'details.*.service_vat' => 'nullable|numeric|min:0',
            'details.*.company_amount' => 'nullable|numeric|min:0',
            'details.*.employee_amount' => 'nullable|numeric|min:0',
        ];

        if ($creating) {
            $rules['flight_request_ids'] = 'required|array|min:1';
            $rules['flight_request_ids.*'] = 'required|exists:flight_requests,id';
            $rules['issued_by'] = 'required|exists:users,id';
            $rules['issued_number'] = 'nullable|string|max:100|'.$unique;
        } else {
            $rules['issued_number'] = 'required|string|max:100|'.$unique;
            $rules['details.*.id'] = 'nullable|exists:flight_request_issuance_details,id';
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     */
    private function assertPassengers(array $details): void
    {
        foreach ($details as $i => $detail) {
            $manual = $this->isManualPassenger($detail);
            if ($manual && trim((string) ($detail['passenger_name'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "details.{$i}.passenger_name" => ['Passenger name is required when input is manual.'],
                ]);
            }
            if (! $manual && empty($detail['employee_id'])) {
                throw ValidationException::withMessages([
                    "details.{$i}.employee_id" => ['Please select an employee when not using manual name.'],
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     * @param  array<int, string>  $flightRequestIds
     */
    private function assertFlightSegmentsBelongToRequests(array $details, array $flightRequestIds): void
    {
        $allowed = FlightRequestDetail::whereIn('flight_request_id', $flightRequestIds)->pluck('id')->all();

        foreach ($details as $i => $detail) {
            $segmentId = $detail['flight_request_detail_id'] ?? null;
            if (! $segmentId || ! in_array($segmentId, $allowed, true)) {
                throw ValidationException::withMessages([
                    "details.{$i}.flight_request_detail_id" => [
                        'Please select a valid Flight Segment from the linked Flight Request(s).',
                    ],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function createTicket(FlightRequestIssuance $issuance, array $detail): FlightRequestIssuanceDetail
    {
        return FlightRequestIssuanceDetail::create(array_merge(
            ['flight_request_issuance_id' => $issuance->id],
            $this->ticketAttributes($detail)
        ));
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array<string, mixed>
     */
    private function ticketAttributes(array $detail): array
    {
        $manual = $this->isManualPassenger($detail);

        return [
            'ticket_order' => $detail['ticket_order'],
            'flight_request_detail_id' => $detail['flight_request_detail_id'],
            'booking_code' => $detail['booking_code'] ?? null,
            'detail_reservation' => $detail['detail_reservation'] ?? null,
            'employee_id' => $manual ? null : ($detail['employee_id'] ?? null),
            'passenger_name' => $manual ? trim((string) ($detail['passenger_name'] ?? '')) : null,
            'ticket_price' => $detail['ticket_price'] ?? null,
            'service_charge' => $detail['service_charge'] ?? null,
            'service_vat' => $detail['service_vat'] ?? null,
            'company_amount' => $detail['company_amount'] ?? null,
            'advance_amount' => $detail['employee_amount'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function isManualPassenger(array $detail): bool
    {
        return filter_var($detail['passenger_manual'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Default to FR (Form Request Tiket) reserved/available numbers.
     * Pass letter_category_id to override, or all_letter_numbers=1 to skip category filter.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function letterNumberLookup(Request $request)
    {
        $query = LetterNumber::query()
            ->whereIn('status', ['reserved', 'available'])
            ->orderByDesc('letter_number');

        if ($request->filled('letter_category_id')) {
            $query->where('letter_category_id', $request->letter_category_id);
        } elseif (! $request->boolean('all_letter_numbers')) {
            $frCategoryId = \App\Models\LetterCategory::query()->where('category_code', 'FR')->value('id');
            if ($frCategoryId) {
                $query->where('letter_category_id', $frCategoryId);
            }
        }

        return $query->limit(300)->get()->map(fn (LetterNumber $ln) => [
            'id' => $ln->id,
            'letter_number' => $ln->letter_number,
            'letter_category_id' => $ln->letter_category_id,
            'status' => $ln->status,
        ])->values();
    }

    private function formatIssuedNumber(string $letterNumber, Carbon $issuedDate): string
    {
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $month = (int) $issuedDate->format('n');

        return sprintf(
            '%s/%s/LG/%s/%s',
            $letterNumber,
            Company::letterLabel(),
            $romans[$month - 1] ?? '',
            $issuedDate->format('Y')
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(FlightRequestIssuance $issuance): array
    {
        $frNumbers = $issuance->flightRequests->pluck('form_number')->filter()->unique()->values();

        return [
            'id' => $issuance->id,
            'issued_number' => $issuance->issued_number,
            'issued_date' => optional($issuance->issued_date)->format('Y-m-d'),
            'status' => $issuance->status,
            'letter_number' => $issuance->letter_number,
            'fr_numbers' => $frNumbers,
            'business_partner_id' => $issuance->business_partner_id,
            'business_partner' => $issuance->businessPartner?->bp_name,
            ...$issuance->invoiceSummary(),
            'total_tickets' => $issuance->issuanceDetails->count(),
            'total_ticket_price' => (float) $issuance->issuanceDetails->sum('ticket_price'),
            'issued_by' => $issuance->issued_by,
            'issued_by_name' => $issuance->issuedBy?->name,
            'issued_at' => optional($issuance->issued_at)?->toIso8601String(),
            'created_at' => optional($issuance->created_at)?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(FlightRequestIssuance $issuance): array
    {
        $issuance->loadMissing([
            'company',
            'flightRequests' => fn ($q) => $q->with($this->flightRequestFollowerRelations()),
            'businessPartner',
            'issuedBy',
            'letterNumber',
            'issuanceDetails.employee',
            'issuanceDetails.flightRequestDetail',
            'approvalPlans.approver',
        ]);

        $fallbackSegments = $issuance->flightRequests->flatMap->details;

        return [
            'id' => $issuance->id,
            'company' => CompanyResource::identifier($issuance->company),
            'issued_number' => $issuance->issued_number,
            'issued_date' => optional($issuance->issued_date)->format('Y-m-d'),
            'status' => $issuance->status,
            'letter_number_id' => $issuance->letter_number_id,
            'letter_number' => $issuance->letter_number,
            'letter_number_status' => $issuance->letterNumber?->status,
            'business_partner' => $issuance->businessPartner ? [
                'id' => $issuance->businessPartner->id,
                'bp_code' => $issuance->businessPartner->bp_code,
                'bp_name' => $issuance->businessPartner->bp_name,
                'bp_phone' => $issuance->businessPartner->bp_phone,
                'bp_address' => $issuance->businessPartner->bp_address,
            ] : null,
            'notes' => $issuance->notes,
            ...$issuance->invoiceSummary(),
            'issued_by' => $issuance->issued_by,
            'issued_by_name' => $issuance->issuedBy?->name,
            'issued_at' => optional($issuance->issued_at)?->toIso8601String(),
            'approved_at' => optional($issuance->approved_at)?->toIso8601String(),
            'manual_approvers' => $issuance->manual_approvers,
            'approval_plans' => $issuance->approvalPlans->sortBy('approval_order')->values()->map(fn (ApprovalPlan $plan) => [
                'id' => $plan->id,
                'approval_order' => $plan->approval_order,
                'approver_id' => $plan->approver_id,
                'approver_name' => $plan->approver?->name,
                'status' => (int) $plan->status,
                'status_label' => match ((int) $plan->status) {
                    1 => 'approved',
                    2 => 'rejected',
                    default => 'pending',
                },
                'remarks' => $plan->remarks,
                'acted_at' => optional($plan->acted_at)?->toIso8601String(),
            ]),
            'flight_requests' => $issuance->flightRequests->map(fn (FlightRequest $fr) => [
                'id' => $fr->id,
                'form_number' => $fr->form_number,
                'status' => $fr->status,
                'request_type' => $fr->request_type,
                'employee_name' => $fr->employee_name ?? $fr->employee?->fullname,
                'nik' => $fr->nik,
                'purpose_of_travel' => $fr->purpose_of_travel,
                'details' => $fr->details->sortBy('segment_order')->values()->map(fn (FlightRequestDetail $d) => [
                    'id' => $d->id,
                    'segment_order' => $d->segment_order,
                    'segment_type' => $d->segment_type,
                    'flight_date' => optional($d->flight_date)->format('Y-m-d'),
                    'departure_city' => $d->departure_city,
                    'arrival_city' => $d->arrival_city,
                    'label' => $d->optionLabel($fr->form_number),
                ]),
            ])->values(),
            'tickets' => $issuance->issuanceDetails->map(function (FlightRequestIssuanceDetail $ticket) use ($fallbackSegments) {
                $segment = $ticket->resolveFlightSegment($fallbackSegments);

                return [
                    'id' => $ticket->id,
                    'ticket_order' => $ticket->ticket_order,
                    'flight_request_detail_id' => $ticket->flight_request_detail_id,
                    'flight_segment' => $segment ? [
                        'id' => $segment->id,
                        'segment_type' => $segment->segment_type,
                        'flight_date' => optional($segment->flight_date)->format('Y-m-d'),
                        'departure_city' => $segment->departure_city,
                        'arrival_city' => $segment->arrival_city,
                        'label' => $segment->optionLabel($segment->flightRequest?->form_number),
                    ] : null,
                    'booking_code' => $ticket->booking_code,
                    'detail_reservation' => $ticket->detail_reservation,
                    'passenger_manual' => empty($ticket->employee_id),
                    'employee_id' => $ticket->employee_id,
                    'passenger_name' => $ticket->passenger_name,
                    'resolved_passenger_name' => $ticket->resolved_passenger_name,
                    'ticket_price' => $ticket->ticket_price !== null ? (float) $ticket->ticket_price : null,
                    'service_charge' => $ticket->service_charge !== null ? (float) $ticket->service_charge : null,
                    'service_vat' => $ticket->service_vat !== null ? (float) $ticket->service_vat : null,
                    'company_amount' => $ticket->company_amount !== null ? (float) $ticket->company_amount : null,
                    'employee_amount' => $ticket->employee_amount !== null ? (float) $ticket->employee_amount : null,
                ];
            })->values(),
            'totals' => [
                'tickets' => $issuance->issuanceDetails->count(),
                'ticket_price' => (float) $issuance->issuanceDetails->sum('ticket_price'),
                'service_charge' => (float) $issuance->issuanceDetails->sum('service_charge'),
                'service_vat' => (float) $issuance->issuanceDetails->sum('service_vat'),
                'company_amount' => (float) $issuance->issuanceDetails->sum('company_amount'),
                'employee_amount' => (float) $issuance->issuanceDetails->sum('advance_amount'),
            ],
            'created_at' => optional($issuance->created_at)?->toIso8601String(),
            'updated_at' => optional($issuance->updated_at)?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, FlightRequest>|iterable  $flightRequests
     * @return Collection<int, array<string, mixed>>
     */
    private function buildFlightSegments($flightRequests): Collection
    {
        return collect($flightRequests)->flatMap(function (FlightRequest $fr) {
            return $fr->details->sortBy('segment_order')->map(fn (FlightRequestDetail $d) => [
                'id' => $d->id,
                'flight_request_id' => $fr->id,
                'form_number' => $fr->form_number,
                'segment_order' => $d->segment_order,
                'segment_type' => $d->segment_type,
                'flight_date' => optional($d->flight_date)->format('Y-m-d'),
                'departure_city' => $d->departure_city,
                'arrival_city' => $d->arrival_city,
                'label' => $d->optionLabel($fr->form_number),
                'reservation_text' => $d->reservationText(),
            ]);
        })->values();
    }

    /**
     * @return array<int, string>
     */
    private function flightRequestFollowerRelations(): array
    {
        return [
            'details',
            'employee',
            'administration',
            'followers.employee',
            'followers.administration.position.department',
            'followers.administration.project',
            'officialTravel.details.follower.employee',
            'officialTravel.details.follower.position.department',
            'officialTravel.details.follower.project',
        ];
    }

    private function applyNikFilter($query, string $nik): void
    {
        $term = '%'.addcslashes(trim($nik), '%_\\').'%';
        $query->where(function ($q) use ($term) {
            $q->whereHas('flightRequests', function ($fr) use ($term) {
                $fr->where('nik', 'like', $term)
                    ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term))
                    ->orWhereHas('officialTravel.details.follower', fn ($aq) => $aq->where('nik', 'like', $term));
            })->orWhereHas('issuanceDetails.employee.administrations', fn ($aq) => $aq->where('nik', 'like', $term));
        });
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }

    /**
     * @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator  $paginator
     * @return array<string, int>
     */
    private function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
