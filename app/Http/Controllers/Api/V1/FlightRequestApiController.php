<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApprovalPlanController;
use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Administration;
use App\Models\ApprovalPlan;
use App\Models\Employee;
use App\Models\FlightRequest;
use App\Models\FlightRequestDetail;
use App\Models\FlightRequestFollower;
use App\Models\LeaveRequest;
use App\Models\Officialtravel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FlightRequestApiController extends Controller
{
    /**
     * GET /api/v1/flight-requests
     *
     * Query: per_page, status, request_type, employee_id, employee_name, form_number,
     *        nik, booking_code, requested_by, date_from, date_to, search, for_issuance
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 25)));

        $query = FlightRequest::query()
            ->with(['employee', 'administration', 'requestedBy', 'leaveRequest', 'officialTravel', 'details'])
            ->withCount(['details', 'followers', 'issuances'])
            ->orderByDesc('created_at');

        $this->applyListFilters($query, $request);

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map(fn (FlightRequest $fr) => $this->summary($fr))->values(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    /**
     * GET /api/v1/flight-requests/meta
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'statuses' => FlightRequest::getStatusOptions(),
                'request_types' => FlightRequest::getRequestTypeOptions(),
                'segment_types' => FlightRequestDetail::getSegmentTypeOptions(),
                'follower_titles' => ['Mr.', 'Mrs.', 'Inf.'],
                'workflow' => [
                    'draft' => ['update', 'submit', 'cancel', 'delete'],
                    'submitted' => ['update_approvers', 'cancel'],
                    'approved' => ['update', 'cancel', 'issue_lg'],
                    'issued' => ['update', 'complete', 'issue_lg'],
                    'completed' => [],
                    'rejected' => [],
                    'cancelled' => [],
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/flight-requests/lookups/employees
     */
    public function lookupEmployees(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));

        $rows = Administration::with(['employee', 'position.department', 'project'])
            ->where('is_active', 1)
            ->whereHas('employee')
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('nik', 'like', $term)
                        ->orWhereHas('employee', fn ($eq) => $eq->where('fullname', 'like', $term));
                });
            })
            ->orderBy('nik')
            ->limit(min(200, max(1, (int) $request->input('limit', 100))))
            ->get()
            ->map(fn (Administration $admin) => $this->employeeLookupRow($admin))
            ->values();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * GET /api/v1/flight-requests/lookups/followers
     */
    public function lookupFollowers(Request $request): JsonResponse
    {
        return $this->lookupEmployees($request);
    }

    /**
     * GET /api/v1/flight-requests/lookups/leave-requests
     */
    public function lookupLeaveRequests(Request $request): JsonResponse
    {
        $query = LeaveRequest::with([
            'employee',
            'administration.position.department',
            'administration.project',
        ])
            ->whereIn('status', ['pending', 'approved'])
            ->orderByDesc('start_date');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $rows = $query->limit(min(200, max(1, (int) $request->input('limit', 100))))
            ->get()
            ->map(function (LeaveRequest $leave) {
                $employee = $leave->employee;
                $admin = $leave->administration;

                return [
                    'id' => $leave->id,
                    'register_number' => $leave->register_number,
                    'status' => $leave->status,
                    'start_date' => optional($leave->start_date)->format('Y-m-d'),
                    'end_date' => optional($leave->end_date)->format('Y-m-d'),
                    'total_days' => $leave->total_days,
                    'reason' => $leave->reason,
                    'label' => sprintf(
                        '%s — %s - %s (%s to %s)',
                        filled($leave->register_number) ? $leave->register_number : '—',
                        $employee?->fullname ?? 'N/A',
                        $admin?->nik ?? 'N/A',
                        optional($leave->start_date)->format('d M Y') ?? 'N/A',
                        optional($leave->end_date)->format('d M Y') ?? 'N/A'
                    ),
                    'employee_data' => $this->snapshotFromAdministration($employee, $admin, [
                        'purpose_of_travel' => $leave->reason ?? '',
                        'total_travel_days' => $leave->total_days ?? '',
                    ]),
                ];
            })
            ->values();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * GET /api/v1/flight-requests/lookups/official-travels
     */
    public function lookupOfficialTravels(Request $request): JsonResponse
    {
        $query = Officialtravel::with([
            'traveler.employee',
            'traveler.position.department',
            'traveler.project',
            'details.follower.employee',
            'details.follower.position.department',
            'details.follower.project',
        ])
            ->whereIn('status', ['submitted', 'approved'])
            ->orderByDesc('departure_from');

        if ($request->filled('employee_id')) {
            $query->whereHas('traveler', fn ($q) => $q->where('employee_id', $request->employee_id));
        }

        $rows = $query->limit(min(200, max(1, (int) $request->input('limit', 100))))
            ->get()
            ->map(function (Officialtravel $travel) {
                $traveler = $travel->traveler;
                $employee = $traveler?->employee;

                return [
                    'id' => $travel->id,
                    'official_travel_number' => $travel->official_travel_number,
                    'status' => $travel->status,
                    'destination' => $travel->destination,
                    'purpose' => $travel->purpose,
                    'duration' => $travel->duration,
                    'departure_from' => optional($travel->departure_from)->format('Y-m-d'),
                    'label' => sprintf(
                        '%s - %s (%s)',
                        $travel->official_travel_number ?? 'N/A',
                        $employee?->fullname ?? 'N/A',
                        $travel->destination
                    ),
                    'employee_data' => $this->snapshotFromAdministration($employee, $traveler, [
                        'purpose_of_travel' => $travel->purpose ?? '',
                        'total_travel_days' => $travel->duration ?? '',
                    ]),
                    'followers' => $this->lotFollowers($travel),
                ];
            })
            ->values();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * POST /api/v1/flight-requests
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, true);
        $submit = ($validated['submit_action'] ?? 'draft') === 'submit';

        try {
            $flightRequest = DB::transaction(function () use ($request, $validated, $submit) {
                $payload = $this->normalizedHeader($validated);
                $payload['form_number'] = FlightRequest::generateFormNumber();
                $payload['status'] = $submit ? FlightRequest::STATUS_SUBMITTED : FlightRequest::STATUS_DRAFT;
                $payload['requested_by'] = $validated['requested_by'];
                $payload['requested_at'] = $submit ? now() : null;
                $payload['manual_approvers'] = $this->normalizedApprovers($validated['manual_approvers'] ?? []);

                $flightRequest = FlightRequest::create($payload);
                $this->replaceDetails($flightRequest, $validated['details']);
                $this->syncStandaloneFollowers($flightRequest, $validated['request_type'], $request);

                if ($submit) {
                    $this->createApprovalPlans($flightRequest);
                }

                return $flightRequest;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('API Flight Request creation failed: '.$e->getMessage());

            return $this->fail('Failed to create Flight Request: '.$e->getMessage(), 500);
        }

        return response()->json([
            'success' => true,
            'message' => $submit
                ? 'Flight Request created and submitted for approval.'
                : 'Flight Request saved as draft.',
            'data' => $this->detail($flightRequest->fresh()),
        ], 201);
    }

    /**
     * GET /api/v1/flight-requests/{flightRequest}
     */
    public function show(FlightRequest $flightRequest): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->detail($flightRequest),
        ]);
    }

    /**
     * PUT /api/v1/flight-requests/{flightRequest}
     */
    public function update(Request $request, FlightRequest $flightRequest): JsonResponse
    {
        if (! $this->canEdit($flightRequest)) {
            return $this->fail('Cannot update Flight Request with current status.', 422);
        }

        $validated = $this->validatePayload($request, false);

        try {
            DB::transaction(function () use ($request, $flightRequest, $validated) {
                $payload = $this->normalizedHeader($validated);
                if (! in_array($flightRequest->status, [FlightRequest::STATUS_APPROVED, FlightRequest::STATUS_ISSUED], true)) {
                    $payload['manual_approvers'] = $this->normalizedApprovers($validated['manual_approvers'] ?? []) ?: null;
                }
                $flightRequest->update($payload);
                $this->replaceDetails($flightRequest, $validated['details']);
                $this->syncStandaloneFollowers($flightRequest, $validated['request_type'], $request);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('API Flight Request update failed: '.$e->getMessage());

            return $this->fail('Failed to update Flight Request: '.$e->getMessage(), 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Flight Request updated successfully.',
            'data' => $this->detail($flightRequest->fresh()),
        ]);
    }

    /**
     * DELETE /api/v1/flight-requests/{flightRequest}
     */
    public function destroy(FlightRequest $flightRequest): JsonResponse
    {
        if ($flightRequest->status !== FlightRequest::STATUS_DRAFT) {
            return $this->fail('Only draft Flight Requests can be deleted.', 422);
        }

        try {
            DB::transaction(fn () => $flightRequest->delete());
        } catch (\Throwable $e) {
            Log::error('API Flight Request deletion failed: '.$e->getMessage());

            return $this->fail('Failed to delete Flight Request.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Flight Request deleted successfully.',
        ]);
    }

    /**
     * POST /api/v1/flight-requests/{flightRequest}/submit
     */
    public function submit(Request $request, FlightRequest $flightRequest): JsonResponse
    {
        if ($flightRequest->status !== FlightRequest::STATUS_DRAFT) {
            return $this->fail('Only draft Flight Requests can be submitted.', 422);
        }

        if ($request->filled('manual_approvers')) {
            $request->validate([
                'manual_approvers' => 'required|array|min:1',
                'manual_approvers.*' => 'exists:users,id',
            ]);
            $flightRequest->update([
                'manual_approvers' => $this->normalizedApprovers($request->input('manual_approvers', [])),
            ]);
        }

        if (empty($flightRequest->manual_approvers)) {
            return $this->fail('Please select at least one approver before submitting.', 422);
        }

        try {
            DB::transaction(function () use ($flightRequest) {
                $flightRequest->update([
                    'status' => FlightRequest::STATUS_SUBMITTED,
                    'requested_at' => now(),
                ]);
                $this->createApprovalPlans($flightRequest->fresh());
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('API Flight Request submission failed: '.$e->getMessage());

            return $this->fail('Failed to submit Flight Request.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Flight Request submitted successfully.',
            'data' => $this->detail($flightRequest->fresh()),
        ]);
    }

    /**
     * PUT /api/v1/flight-requests/{flightRequest}/approvers
     */
    public function updateApprovers(Request $request, FlightRequest $flightRequest): JsonResponse
    {
        if (! $flightRequest->canChangeApprovers()) {
            return $this->fail('Approvers cannot be changed because there is no pending approval step or the Flight Request is not Submitted.', 422);
        }

        $validated = $request->validate([
            'manual_approvers' => 'required|array|min:1',
            'manual_approvers.*' => 'exists:users,id',
        ]);

        $submittedApprovers = $this->normalizedApprovers($validated['manual_approvers']);
        if (count($submittedApprovers) !== count(array_unique($submittedApprovers))) {
            return $this->fail('Approvers must be unique.', 422);
        }

        $existingPlans = ApprovalPlan::where('document_id', $flightRequest->id)
            ->where('document_type', 'flight_request')
            ->orderBy('approval_order')
            ->get()
            ->keyBy('approval_order');

        foreach ($existingPlans->filter(fn (ApprovalPlan $plan) => (int) $plan->status !== 0) as $order => $plan) {
            $index = (int) $order - 1;
            if (! isset($submittedApprovers[$index]) || (int) $submittedApprovers[$index] !== (int) $plan->approver_id) {
                return $this->fail('Approvers who already approved or rejected cannot be changed or removed.', 422);
            }
        }

        $currentApprovers = array_values(array_map('intval', $flightRequest->manual_approvers ?? []));
        if (json_encode($currentApprovers) === json_encode($submittedApprovers)) {
            return response()->json([
                'success' => true,
                'message' => 'No changes to approver selection.',
                'data' => $this->detail($flightRequest),
            ]);
        }

        try {
            DB::transaction(function () use ($flightRequest, $submittedApprovers, $existingPlans) {
                $flightRequest->update(['manual_approvers' => $submittedApprovers]);
                $ordersPresent = [];

                foreach ($submittedApprovers as $index => $approverId) {
                    $order = $index + 1;
                    $ordersPresent[] = $order;
                    $plan = $existingPlans->get($order);

                    if ($plan && (int) $plan->status !== 0) {
                        continue;
                    }

                    if ($plan) {
                        $plan->delete();
                    }

                    ApprovalPlan::create([
                        'document_id' => $flightRequest->id,
                        'document_type' => 'flight_request',
                        'approver_id' => $approverId,
                        'status' => 0,
                        'is_open' => true,
                        'is_read' => false,
                        'approval_order' => $order,
                    ]);
                }

                ApprovalPlan::where('document_id', $flightRequest->id)
                    ->where('document_type', 'flight_request')
                    ->where('status', 0)
                    ->whereNotIn('approval_order', $ordersPresent)
                    ->delete();
            });
        } catch (\Throwable $e) {
            Log::error('API Flight Request approver update failed: '.$e->getMessage());

            return $this->fail('Failed to update approvers.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pending approvers updated.',
            'data' => $this->detail($flightRequest->fresh()),
        ]);
    }

    /**
     * POST /api/v1/flight-requests/{flightRequest}/cancel
     */
    public function cancel(Request $request, FlightRequest $flightRequest): JsonResponse
    {
        if (! $flightRequest->canBeCancelled()) {
            return $this->fail('Flight Request cannot be cancelled in current status.', 422);
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string',
            'cancelled_by' => 'nullable|exists:users,id',
        ]);

        try {
            DB::transaction(function () use ($flightRequest, $validated) {
                $flightRequest->update([
                    'status' => FlightRequest::STATUS_CANCELLED,
                    'cancellation_reason' => $validated['cancellation_reason'],
                    'cancelled_by' => $validated['cancelled_by'] ?? null,
                    'cancelled_at' => now(),
                ]);

                ApprovalPlan::where('document_id', $flightRequest->id)
                    ->where('document_type', 'flight_request')
                    ->delete();
            });
        } catch (\Throwable $e) {
            Log::error('API Flight Request cancellation failed: '.$e->getMessage());

            return $this->fail('Failed to cancel Flight Request.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Flight Request cancelled successfully.',
            'data' => $this->detail($flightRequest->fresh()),
        ]);
    }

    /**
     * POST /api/v1/flight-requests/{flightRequest}/complete
     */
    public function complete(FlightRequest $flightRequest): JsonResponse
    {
        if ($flightRequest->status !== FlightRequest::STATUS_ISSUED) {
            return $this->fail('Only issued Flight Requests can be marked as completed.', 422);
        }

        $flightRequest->update([
            'status' => FlightRequest::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Flight Request marked as completed.',
            'data' => $this->detail($flightRequest->fresh()),
        ]);
    }

    private function applyListFilters($query, Request $request): void
    {
        if ($request->filled('status')) {
            $status = $request->input('status');
            is_array($status) ? $query->whereIn('status', $status) : $query->where('status', $status);
        } elseif ($request->boolean('for_issuance')) {
            $query->whereIn('status', [FlightRequest::STATUS_APPROVED, FlightRequest::STATUS_ISSUED]);
        }

        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('requested_by')) {
            $query->where('requested_by', $request->requested_by);
        }

        if ($request->filled('employee_name')) {
            $term = '%'.addcslashes(trim($request->employee_name), '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('employee_name', 'like', $term)
                    ->orWhereHas('employee', fn ($eq) => $eq->where('fullname', 'like', $term));
            });
        }

        if ($request->filled('form_number')) {
            $query->where('form_number', 'like', '%'.$request->form_number.'%');
        }

        if ($request->filled('nik')) {
            $this->applyNikFilter($query, (string) $request->nik);
        }

        if ($request->filled('booking_code')) {
            $term = '%'.addcslashes(trim((string) $request->booking_code), '%_\\').'%';
            $query->whereHas('issuances.issuanceDetails', fn ($q) => $q->where('booking_code', 'like', $term));
        }

        if ($request->filled('date_from')) {
            $query->where('requested_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('requested_at', '<=', $request->date_to.' 23:59:59');
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('form_number', 'like', $term)
                    ->orWhere('employee_name', 'like', $term)
                    ->orWhere('nik', 'like', $term)
                    ->orWhere('purpose_of_travel', 'like', $term)
                    ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term)->orWhere('follower_name', 'like', $term))
                    ->orWhereHas('issuances.issuanceDetails', fn ($tq) => $tq->where('booking_code', 'like', $term));
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $creating): array
    {
        $rules = [
            'request_type' => 'required|in:standalone,leave_based,travel_based',
            'employee_id' => 'nullable|exists:employees,id',
            'administration_id' => 'nullable|exists:administrations,id',
            'employee_name' => 'nullable|string|max:255',
            'nik' => 'nullable|string|max:50',
            'position' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'project' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'purpose_of_travel' => 'required|string',
            'total_travel_days' => 'nullable|string|max:50',
            'leave_request_id' => 'required_if:request_type,leave_based|nullable|exists:leave_requests,id',
            'official_travel_id' => 'required_if:request_type,travel_based|nullable|exists:officialtravels,id',
            'manual_approvers' => ($creating ? 'required_if:submit_action,submit|' : '').'nullable|array',
            'manual_approvers.*' => 'exists:users,id',
            'notes' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.segment_type' => 'required|in:departure,return',
            'details.*.flight_date' => 'required|date',
            'details.*.departure_city' => 'required|string|max:100',
            'details.*.arrival_city' => 'required|string|max:100',
            'details.*.airline' => 'nullable|string|max:100',
            'details.*.flight_time' => 'nullable|date_format:H:i',
            'followers' => 'nullable|array',
        ];

        if ($creating) {
            $rules['requested_by'] = 'required|exists:users,id';
            $rules['submit_action'] = 'required|in:draft,submit';
            $rules['manual_approvers'] = 'required_if:submit_action,submit|nullable|array|min:1';
        }

        $validated = $request->validate($rules);

        if (($validated['request_type'] ?? '') === FlightRequest::TYPE_STANDALONE
            && empty($validated['employee_id'])
            && trim((string) ($validated['employee_name'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'employee_name' => ['Employee name is required for standalone requests without employee_id.'],
            ]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizedHeader(array $validated): array
    {
        $leaveRequestId = null;
        $officialTravelId = null;

        if ($validated['request_type'] === FlightRequest::TYPE_LEAVE_BASED) {
            $leaveRequestId = $validated['leave_request_id'] ?? null;
        } elseif ($validated['request_type'] === FlightRequest::TYPE_TRAVEL_BASED) {
            $officialTravelId = $validated['official_travel_id'] ?? null;
        }

        $snapshot = [
            'employee_id' => $validated['employee_id'] ?? null,
            'administration_id' => $validated['administration_id'] ?? null,
            'employee_name' => $validated['employee_name'] ?? null,
            'nik' => $validated['nik'] ?? null,
            'position' => $validated['position'] ?? null,
            'department' => $validated['department'] ?? null,
            'project' => $validated['project'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'purpose_of_travel' => $validated['purpose_of_travel'],
            'total_travel_days' => $validated['total_travel_days'] ?? null,
        ];

        $snapshot = $this->fillSnapshotFromSource($validated['request_type'], $leaveRequestId, $officialTravelId, $snapshot);

        return array_merge($snapshot, [
            'request_type' => $validated['request_type'],
            'leave_request_id' => $leaveRequestId,
            'official_travel_id' => $officialTravelId,
            'notes' => $validated['notes'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function fillSnapshotFromSource(string $requestType, ?string $leaveRequestId, ?string $officialTravelId, array $snapshot): array
    {
        if ($requestType === FlightRequest::TYPE_LEAVE_BASED && $leaveRequestId) {
            $leave = LeaveRequest::with(['employee', 'administration.position.department', 'administration.project'])->find($leaveRequestId);
            if ($leave) {
                $filled = $this->snapshotFromAdministration($leave->employee, $leave->administration, [
                    'purpose_of_travel' => $snapshot['purpose_of_travel'] ?: ($leave->reason ?? ''),
                    'total_travel_days' => $snapshot['total_travel_days'] ?: ($leave->total_days ?? ''),
                ]);
                $snapshot = $this->mergeEmptySnapshot($snapshot, $filled);
            }
        }

        if ($requestType === FlightRequest::TYPE_TRAVEL_BASED && $officialTravelId) {
            $travel = Officialtravel::with(['traveler.employee', 'traveler.position.department', 'traveler.project'])->find($officialTravelId);
            if ($travel) {
                $filled = $this->snapshotFromAdministration($travel->traveler?->employee, $travel->traveler, [
                    'purpose_of_travel' => $snapshot['purpose_of_travel'] ?: ($travel->purpose ?? ''),
                    'total_travel_days' => $snapshot['total_travel_days'] ?: ($travel->duration ?? ''),
                ]);
                $snapshot = $this->mergeEmptySnapshot($snapshot, $filled);
            }
        }

        if (! empty($snapshot['administration_id']) && (empty($snapshot['employee_name']) || empty($snapshot['nik']))) {
            $admin = Administration::with(['employee', 'position.department', 'project'])->find($snapshot['administration_id']);
            if ($admin) {
                $snapshot = $this->mergeEmptySnapshot($snapshot, $this->snapshotFromAdministration($admin->employee, $admin));
            }
        } elseif (! empty($snapshot['employee_id']) && empty($snapshot['administration_id'])) {
            $employee = Employee::with('activeAdministration.position.department', 'activeAdministration.project')->find($snapshot['employee_id']);
            if ($employee) {
                $snapshot = $this->mergeEmptySnapshot($snapshot, $this->snapshotFromAdministration($employee, $employee->activeAdministration));
            }
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $filled
     * @return array<string, mixed>
     */
    private function mergeEmptySnapshot(array $current, array $filled): array
    {
        foreach ($filled as $key => $value) {
            if (! array_key_exists($key, $current) || $current[$key] === null || $current[$key] === '') {
                $current[$key] = $value;
            }
        }

        return $current;
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     */
    private function replaceDetails(FlightRequest $flightRequest, array $details): void
    {
        $flightRequest->details()->delete();

        foreach (array_values($details) as $index => $detail) {
            FlightRequestDetail::create([
                'flight_request_id' => $flightRequest->id,
                'segment_order' => $index + 1,
                'segment_type' => $detail['segment_type'],
                'flight_date' => $detail['flight_date'],
                'departure_city' => $detail['departure_city'],
                'arrival_city' => $detail['arrival_city'],
                'airline' => $detail['airline'] ?? null,
                'flight_time' => $detail['flight_time'] ?? null,
            ]);
        }
    }

    private function syncStandaloneFollowers(FlightRequest $flightRequest, string $requestType, Request $request): void
    {
        $flightRequest->followers()->delete();

        if ($requestType !== FlightRequest::TYPE_STANDALONE) {
            return;
        }

        $rows = $request->input('followers', []);
        if (! is_array($rows) || empty($rows)) {
            return;
        }

        $rules = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $isManual = ! empty($row['is_manual']);
            $hasEmployee = ! empty($row['administration_id']);
            $hasManual = trim((string) ($row['follower_name'] ?? '')) !== ''
                || trim((string) ($row['nik'] ?? '')) !== ''
                || trim((string) ($row['phone_number'] ?? '')) !== '';

            if (! $isManual && ! $hasEmployee && ! $hasManual) {
                continue;
            }

            $rules["followers.{$index}.title"] = 'nullable|in:Mr.,Mrs.,Inf.,Mr,Mrs,Inf';

            if ($isManual) {
                $rules["followers.{$index}.follower_name"] = 'required|string|max:255';
                $rules["followers.{$index}.nik"] = 'required|string|max:50';
                $rules["followers.{$index}.phone_number"] = 'required|string|max:20';
            } else {
                $rules["followers.{$index}.administration_id"] = 'required|exists:administrations,id';
            }
        }

        if (! empty($rules)) {
            $request->validate($rules);
        }

        $sortOrder = 0;
        $seenAdministrationIds = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $isManual = ! empty($row['is_manual']);
            $sortOrder++;

            if ($isManual) {
                $name = trim((string) ($row['follower_name'] ?? ''));
                $nik = trim((string) ($row['nik'] ?? ''));
                $phone = trim((string) ($row['phone_number'] ?? ''));

                if ($name === '' && $nik === '' && $phone === '') {
                    $sortOrder--;
                    continue;
                }

                FlightRequestFollower::create([
                    'flight_request_id' => $flightRequest->id,
                    'sort_order' => $sortOrder,
                    'title' => $this->normalizeFollowerTitle($row['title'] ?? null),
                    'employee_id' => null,
                    'administration_id' => null,
                    'follower_name' => $name,
                    'nik' => $nik,
                    'phone_number' => $phone,
                ]);

                continue;
            }

            $administrationId = $row['administration_id'] ?? null;
            if (! $administrationId) {
                $sortOrder--;
                continue;
            }

            if (in_array($administrationId, $seenAdministrationIds, true)) {
                continue;
            }
            $seenAdministrationIds[] = $administrationId;

            $admin = Administration::with(['employee', 'position.department', 'project'])->find($administrationId);
            if (! $admin) {
                continue;
            }

            $position = $admin->position;
            FlightRequestFollower::create([
                'flight_request_id' => $flightRequest->id,
                'sort_order' => $sortOrder,
                'title' => $this->normalizeFollowerTitle($row['title'] ?? null),
                'employee_id' => $admin->employee_id,
                'administration_id' => $admin->id,
                'follower_name' => $admin->employee->fullname ?? null,
                'nik' => $admin->nik,
                'phone_number' => $admin->employee->phone ?? $admin->employee->phone_number ?? null,
                'position' => $position ? $position->position_name : null,
                'department' => $position && $position->department ? $position->department->department_name : null,
                'project' => $admin->project->project_name ?? null,
            ]);
        }
    }

    private function createApprovalPlans(FlightRequest $flightRequest): void
    {
        $response = app(ApprovalPlanController::class)->create_manual_approval_plan('flight_request', $flightRequest->id);

        if (! $response || $response === 0) {
            throw ValidationException::withMessages([
                'manual_approvers' => ['Failed to create approval plans. Please ensure at least one approver is selected.'],
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $approvers
     * @return array<int, int>
     */
    private function normalizedApprovers(array $approvers): array
    {
        return array_values(array_map('intval', array_filter($approvers)));
    }

    private function applyNikFilter($query, string $nik): void
    {
        $term = '%'.addcslashes(trim($nik), '%_\\').'%';
        $query->where(function ($q) use ($term) {
            $q->where('nik', 'like', $term)
                ->orWhereHas('followers', fn ($fq) => $fq->where('nik', 'like', $term))
                ->orWhereHas('officialTravel.details.follower', fn ($aq) => $aq->where('nik', 'like', $term))
                ->orWhereHas('issuances.issuanceDetails.employee.administrations', fn ($aq) => $aq->where('nik', 'like', $term));
        });
    }

    private function canEdit(FlightRequest $flightRequest): bool
    {
        return in_array($flightRequest->status, [
            FlightRequest::STATUS_DRAFT,
            FlightRequest::STATUS_APPROVED,
            FlightRequest::STATUS_ISSUED,
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(FlightRequest $fr): array
    {
        return [
            'id' => $fr->id,
            'form_number' => $fr->form_number,
            'request_type' => $fr->request_type,
            'request_type_label' => FlightRequest::getRequestTypeOptions()[$fr->request_type] ?? $fr->request_type,
            'status' => $fr->status,
            'status_label' => FlightRequest::getStatusOptions()[$fr->status] ?? $fr->status,
            'employee_id' => $fr->employee_id,
            'employee_name' => $fr->employee_name ?? $fr->employee?->fullname,
            'nik' => $fr->nik,
            'department' => $fr->department,
            'project' => $fr->project,
            'purpose_of_travel' => $fr->purpose_of_travel,
            'total_travel_days' => $fr->total_travel_days,
            'leave_request_id' => $fr->leave_request_id,
            'official_travel_id' => $fr->official_travel_id,
            'requested_by' => $fr->requested_by,
            'requested_by_name' => $fr->requestedBy?->name,
            'requested_at' => optional($fr->requested_at)?->toIso8601String(),
            'details_count' => $fr->details_count ?? $fr->details->count(),
            'followers_count' => $fr->followers_count ?? null,
            'issuances_count' => $fr->issuances_count ?? null,
            'first_flight_date' => optional($fr->details->sortBy('segment_order')->first()?->flight_date)?->format('Y-m-d'),
            'created_at' => optional($fr->created_at)?->toIso8601String(),
            'updated_at' => optional($fr->updated_at)?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(FlightRequest $flightRequest): array
    {
        $flightRequest->loadMissing([
            'company',
            'employee',
            'administration.position.department',
            'administration.project',
            'leaveRequest.employee',
            'leaveRequest.administration',
            'leaveRequest.leaveType',
            'officialTravel.traveler.employee',
            'officialTravel.details.follower.employee',
            'officialTravel.details.follower.position.department',
            'officialTravel.details.follower.project',
            'followers.employee',
            'followers.administration.position.department',
            'followers.administration.project',
            'details',
            'issuances.issuanceDetails',
            'issuances.businessPartner',
            'issuances.issuedBy',
            'requestedBy',
            'cancelledBy',
            'approvalPlans.approver',
        ]);

        $followers = $flightRequest->request_type === FlightRequest::TYPE_TRAVEL_BASED
            ? $this->lotFollowers($flightRequest->officialTravel)
            : $flightRequest->followers->map(fn (FlightRequestFollower $follower) => [
                'id' => $follower->id,
                'sort_order' => $follower->sort_order,
                'title' => $follower->title,
                'is_manual' => $follower->isManual(),
                'employee_id' => $follower->employee_id,
                'administration_id' => $follower->administration_id,
                'follower_name' => $follower->follower_name,
                'display_name' => $follower->displayName(),
                'nik' => $follower->nik,
                'id_label' => $follower->idLabel(),
                'phone_number' => $follower->phone_number,
                'position' => $follower->position,
                'department' => $follower->department,
                'project' => $follower->project,
            ])->values();

        return [
            'id' => $flightRequest->id,
            'company' => CompanyResource::identifier($flightRequest->company),
            'form_number' => $flightRequest->form_number,
            'request_type' => $flightRequest->request_type,
            'request_type_label' => $flightRequest->notificationRequestTypeLabel(),
            'status' => $flightRequest->status,
            'status_label' => FlightRequest::getStatusOptions()[$flightRequest->status] ?? $flightRequest->status,
            'employee' => [
                'employee_id' => $flightRequest->employee_id,
                'administration_id' => $flightRequest->administration_id,
                'employee_name' => $flightRequest->employee_name ?? $flightRequest->employee?->fullname,
                'nik' => $flightRequest->nik,
                'position' => $flightRequest->position,
                'department' => $flightRequest->department,
                'project' => $flightRequest->project,
                'phone_number' => $flightRequest->phone_number,
                'poh' => $flightRequest->administration?->poh,
                'doh' => optional($flightRequest->administration?->doh)?->format('Y-m-d'),
            ],
            'purpose_of_travel' => $flightRequest->purpose_of_travel,
            'total_travel_days' => $flightRequest->total_travel_days,
            'notes' => $flightRequest->notes,
            'leave_request' => $flightRequest->leaveRequest ? [
                'id' => $flightRequest->leaveRequest->id,
                'register_number' => $flightRequest->leaveRequest->register_number,
                'status' => $flightRequest->leaveRequest->status,
                'leave_type' => $flightRequest->leaveRequest->leaveType?->name,
                'start_date' => optional($flightRequest->leaveRequest->start_date)->format('Y-m-d'),
                'end_date' => optional($flightRequest->leaveRequest->end_date)->format('Y-m-d'),
                'total_days' => $flightRequest->leaveRequest->total_days,
                'reason' => $flightRequest->leaveRequest->reason,
            ] : null,
            'official_travel' => $flightRequest->officialTravel ? [
                'id' => $flightRequest->officialTravel->id,
                'official_travel_number' => $flightRequest->officialTravel->official_travel_number,
                'status' => $flightRequest->officialTravel->status,
                'destination' => $flightRequest->officialTravel->destination,
                'purpose' => $flightRequest->officialTravel->purpose,
                'duration' => $flightRequest->officialTravel->duration,
                'departure_from' => optional($flightRequest->officialTravel->departure_from)->format('Y-m-d'),
            ] : null,
            'details' => $flightRequest->details->sortBy('segment_order')->values()->map(fn (FlightRequestDetail $detail) => [
                'id' => $detail->id,
                'segment_order' => $detail->segment_order,
                'segment_type' => $detail->segment_type,
                'segment_type_label' => $detail->typeLabel(),
                'flight_date' => optional($detail->flight_date)->format('Y-m-d'),
                'departure_city' => $detail->departure_city,
                'arrival_city' => $detail->arrival_city,
                'airline' => $detail->airline,
                'flight_time' => $detail->flight_time ? \Carbon\Carbon::parse($detail->flight_time)->format('H:i') : null,
                'label' => $detail->optionLabel($flightRequest->form_number),
                'reservation_text' => $detail->reservationText(),
            ]),
            'followers' => $followers,
            'followers_source' => $flightRequest->request_type === FlightRequest::TYPE_TRAVEL_BASED ? 'official_travel' : (
                $flightRequest->request_type === FlightRequest::TYPE_STANDALONE ? 'flight_request' : null
            ),
            'manual_approvers' => $flightRequest->manual_approvers,
            'approval_plans' => $flightRequest->approvalPlans->sortBy('approval_order')->values()->map(fn (ApprovalPlan $plan) => [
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
            'issuances' => $flightRequest->issuances->map(fn ($issuance) => [
                'id' => $issuance->id,
                'issued_number' => $issuance->issued_number,
                'issued_date' => optional($issuance->issued_date)->format('Y-m-d'),
                'status' => $issuance->status,
                'letter_number' => $issuance->letter_number,
                'business_partner' => $issuance->businessPartner?->bp_name,
                ...$issuance->invoiceSummary(),
                'issued_by_name' => $issuance->issuedBy?->name,
                'total_tickets' => $issuance->issuanceDetails->count(),
                'total_ticket_price' => (float) $issuance->issuanceDetails->sum('ticket_price'),
            ])->values(),
            'requested_by' => $flightRequest->requested_by,
            'requested_by_name' => $flightRequest->requestedBy?->name,
            'requested_at' => optional($flightRequest->requested_at)?->toIso8601String(),
            'approved_at' => optional($flightRequest->approved_at)?->toIso8601String(),
            'completed_at' => optional($flightRequest->completed_at)?->toIso8601String(),
            'cancelled_at' => optional($flightRequest->cancelled_at)?->toIso8601String(),
            'cancelled_by' => $flightRequest->cancelled_by,
            'cancelled_by_name' => $flightRequest->cancelledBy?->name,
            'cancellation_reason' => $flightRequest->cancellation_reason,
            'rejection_reason' => $flightRequest->rejection_reason,
            'capabilities' => [
                'can_edit' => $this->canEdit($flightRequest),
                'can_delete' => $flightRequest->status === FlightRequest::STATUS_DRAFT,
                'can_submit' => $flightRequest->status === FlightRequest::STATUS_DRAFT,
                'can_cancel' => $flightRequest->canBeCancelled(),
                'can_complete' => $flightRequest->status === FlightRequest::STATUS_ISSUED,
                'can_issue' => $flightRequest->canBeIssued(),
                'can_change_approvers' => $flightRequest->canChangeApprovers(),
            ],
            'created_at' => optional($flightRequest->created_at)?->toIso8601String(),
            'updated_at' => optional($flightRequest->updated_at)?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function employeeLookupRow(Administration $admin): array
    {
        $employee = $admin->employee;
        $position = $admin->position;
        $department = $position && $position->department ? $position->department->department_name : '';

        return [
            'id' => $admin->id,
            'employee_id' => $employee?->id,
            'administration_id' => $admin->id,
            'nik' => $admin->nik,
            'fullname' => $employee?->fullname ?? 'Unknown',
            'label' => sprintf('%s (%s)', $employee?->fullname ?? 'N/A', $admin->nik ?? 'N/A'),
            'position' => $position?->position_name ?? '',
            'department' => $department,
            'project' => $admin->project?->project_name ?? '',
            'phone_number' => $employee?->phone ?? $employee?->phone_number ?? '',
            'employee_data' => $this->snapshotFromAdministration($employee, $admin),
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function snapshotFromAdministration(?Employee $employee, $admin, array $extra = []): array
    {
        return array_merge([
            'employee_id' => $employee?->id,
            'administration_id' => $admin?->id,
            'employee_name' => $employee?->fullname ?? '',
            'nik' => $admin?->nik ?? '',
            'position' => $admin?->position?->position_name ?? '',
            'department' => $admin?->position?->department?->department_name ?? '',
            'poh' => $admin?->poh ?? '',
            'doh' => $admin?->doh ? \Carbon\Carbon::parse($admin->doh)->format('Y-m-d') : '',
            'project' => $admin?->project?->project_name ?? '',
            'phone_number' => $employee?->phone ?? $employee?->phone_number ?? '',
        ], $extra);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lotFollowers(?Officialtravel $travel): array
    {
        if (! $travel) {
            return [];
        }

        $travel->loadMissing([
            'details.follower.employee',
            'details.follower.position.department',
            'details.follower.project',
        ]);

        return $travel->details->map(function ($detail) {
            $follower = $detail->follower;
            $employee = $follower?->employee;

            return [
                'name' => $employee?->fullname ?? 'N/A',
                'nik' => $follower?->nik ?? 'N/A',
                'position' => $follower?->position?->position_name ?? 'N/A',
                'department' => $follower?->position?->department?->department_name ?? 'No Department',
                'project_code' => $follower?->project?->project_code ?? 'No Code',
                'project_name' => $follower?->project?->project_name ?? 'No Project',
            ];
        })->values()->all();
    }

    private function normalizeFollowerTitle(?string $title): ?string
    {
        $title = trim((string) $title);
        if ($title === '') {
            return null;
        }

        return [
            'Mr' => 'Mr.',
            'Mr.' => 'Mr.',
            'Mrs' => 'Mrs.',
            'Mrs.' => 'Mrs.',
            'Inf' => 'Inf.',
            'Inf.' => 'Inf.',
        ][$title] ?? null;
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
