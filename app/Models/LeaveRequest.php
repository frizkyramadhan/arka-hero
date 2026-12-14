<?php

namespace App\Models;

use App\Contracts\NotifiableDocument;
use App\Models\Concerns\BelongsToCompany;
use App\Traits\Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model implements NotifiableDocument
{
    use HasFactory, Uuids, BelongsToCompany;

    public const CHARGED_STATUSES = ['approved', 'auto_approved', 'closed'];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->register_number)) {
                $model->register_number = static::generateRegisterNumber();
            }
        });
    }

    /**
     * Next number for current year, format: YYLV-xxxxx (aligned with flight YYFRF-xxxxx).
     */
    public static function generateRegisterNumber(): string
    {
        $year = date('y');
        $last = static::query()
            ->where('register_number', 'like', "{$year}LV-%")
            ->orderBy('register_number', 'desc')
            ->first();

        if ($last && preg_match('/\d+$/', (string) $last->register_number, $matches)) {
            $next = (int) $matches[0] + 1;
        } else {
            $next = 1;
        }

        return sprintf('%sLV-%05d', $year, $next);
    }

    protected $fillable = [
        'register_number',
        'employee_id',
        'administration_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'back_to_work_date',
        'reason',
        'lsl_taken_days',
        'lsl_cashout_days',
        'total_days',
        'status',
        'leave_period',
        'requested_at',
        'requested_by',
        'supporting_document',
        'auto_conversion_at',
        'approved_at',
        'closed_at',
        'closed_by',
        'batch_id',
        'is_batch_request',
        'bulk_notes',
        'manual_approvers',
        'requires_hcl_acknowledge',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'back_to_work_date' => 'date',
        'requested_at' => 'datetime',
        'auto_conversion_at' => 'datetime',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
        'is_batch_request' => 'boolean',
        'manual_approvers' => 'array',
    ];

    // Relationships
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function administration()
    {
        return $this->belongsTo(Administration::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    // public function rosterAdjustments()
    // {
    //     return $this->hasMany(RosterAdjustment::class);
    // }

    public function approvalPlans()
    {
        return $this->hasMany(ApprovalPlan::class, 'document_id')
            ->where('document_type', 'leave_request');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function cancellations()
    {
        return $this->hasMany(LeaveRequestCancellation::class);
    }

    public function flightRequests()
    {
        return $this->hasMany(FlightRequest::class, 'leave_request_id');
    }

    /**
     * Resolve the leave entitlement that matches this request's leave period.
     */
    public function matchingEntitlement(): ?LeaveEntitlement
    {
        $baseQuery = fn () => LeaveEntitlement::query()
            ->where('employee_id', $this->employee_id)
            ->where('leave_type_id', $this->leave_type_id);

        if (filled($this->leave_period)) {
            $normalizedPeriod = trim($this->leave_period);

            $byLabel = $baseQuery()
                ->get()
                ->first(fn (LeaveEntitlement $entitlement) => $entitlement->periodLabel() === $normalizedPeriod);

            if ($byLabel) {
                return $byLabel;
            }

            $parsedPeriod = self::parseLeavePeriodLabel($this->leave_period);
            if ($parsedPeriod) {
                $byDates = $baseQuery()
                    ->whereDate('period_start', $parsedPeriod['start'])
                    ->whereDate('period_end', $parsedPeriod['end'])
                    ->first();

                if ($byDates) {
                    return $byDates;
                }
            }
        }

        $leaveType = $this->leaveType;
        $candidates = $baseQuery()->get();

        if ($leaveType && ! $leaveType->usesLeavePeriodAsDateFence()) {
            return LeaveEntitlement::pickCovering($candidates, now()->toDateString(), now()->toDateString());
        }

        if ($this->start_date && $this->end_date) {
            return LeaveEntitlement::pickCovering($candidates, $this->start_date, $this->end_date);
        }

        return null;
    }

    /**
     * Edit does not ask for more balance when the charged window and days stay the same.
     */
    public function keepsExistingBalanceCharge(
        string $employeeId,
        int $leaveTypeId,
        int $totalDays,
        ?string $leavePeriod,
        int $lslTakenDays = 0,
        int $lslCashoutDays = 0,
    ): bool {
        if ((string) $this->employee_id !== $employeeId) {
            return false;
        }
        if ((int) $this->leave_type_id !== $leaveTypeId) {
            return false;
        }
        if ((int) $this->total_days !== $totalDays) {
            return false;
        }

        $storedPeriod = trim((string) $this->leave_period);
        $submittedPeriod = trim((string) $leavePeriod);
        if ($storedPeriod !== '' && $submittedPeriod !== '' && $storedPeriod !== $submittedPeriod) {
            return false;
        }
        if ((int) ($this->lsl_taken_days ?? 0) !== $lslTakenDays) {
            return false;
        }
        if ((int) ($this->lsl_cashout_days ?? 0) !== $lslCashoutDays) {
            return false;
        }

        return true;
    }

    private static function parseLeavePeriodLabel(string $label): ?array
    {
        $parts = preg_split('/\s*-\s*/', trim($label), 2);
        if (count($parts) !== 2) {
            return null;
        }

        try {
            return [
                'start' => \Carbon\Carbon::parse(trim($parts[0]))->toDateString(),
                'end' => \Carbon\Carbon::parse(trim($parts[1]))->toDateString(),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    // Business Logic Methods
    public function calculateTotalDays()
    {
        if ($this->start_date && $this->end_date) {
            $this->total_days = $this->start_date->diffInDays($this->end_date) + 1;

            return $this->total_days;
        }

        return 0;
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    public function isClosed()
    {
        return $this->status === 'closed';
    }

    /**
     * True when no approval record has moved past pending (status 0).
     */
    public function hasNoApprovalActionsYet(): bool
    {
        if ($this->relationLoaded('approvalPlans')) {
            return $this->approvalPlans->every(fn (ApprovalPlan $p) => (int) $p->status === 0);
        }

        return ! $this->approvalPlans()->where('status', '!=', 0)->exists();
    }

    /**
     * May be hard-deleted before any approval action (draft/pending, all approval plans still pending).
     */
    public function canBeDeletedBeforeApproval(): bool
    {
        if (! in_array($this->status, ['draft', 'pending'], true)) {
            return false;
        }

        return $this->hasNoApprovalActionsYet();
    }

    /**
     * Approver IDs that already have a final decision (approved/rejected/etc.) and cannot be changed.
     *
     * @return array<int, int>
     */
    public function getLockedApproverIds(): array
    {
        return $this->approvalPlans()
            ->where('status', '!=', 0)
            ->pluck('approver_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function hasPendingApprovers(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        if ($this->approvalPlans()->where('status', 0)->exists()) {
            return true;
        }

        // Pending leave with no approval_plans rows (e.g. wiped on edit): allow recreate from detail.
        return $this->approvalPlans()->doesntExist();
    }

    /**
     * Pending approvers may be changed while leave is pending and either:
     * - at least one step is still Pending, or
     * - approval plans are missing entirely (so HR can recreate them).
     */
    public function canChangeApprovers(): bool
    {
        return $this->hasPendingApprovers();
    }

    /**
     * Close this leave request
     * Can be used by HR to mark leave request as closed/completed
     */
    public function close($closedBy)
    {
        $this->status = 'closed';
        $this->closed_at = now();
        $this->closed_by = $closedBy;
        $this->save();
    }

    /**
     * Request cancellation for this leave request
     * Employee can request to cancel part or all of their approved leave
     */
    public function requestCancellation($daysToCancel, $reason, $requestedBy)
    {
        // Validate that cancellation request is valid
        if ($daysToCancel > $this->total_days) {
            throw new \InvalidArgumentException('Days to cancel cannot exceed total leave days');
        }

        if ($this->status !== 'approved') {
            throw new \InvalidArgumentException('Only approved leave requests can be cancelled');
        }

        // Check if there's already a pending cancellation request
        $existingCancellation = $this->cancellations()
            ->where('status', 'pending')
            ->first();

        if ($existingCancellation) {
            throw new \InvalidArgumentException('There is already a pending cancellation request for this leave');
        }

        // Create cancellation request
        return LeaveRequestCancellation::create([
            'leave_request_id' => $this->id,
            'days_to_cancel' => $daysToCancel,
            'reason' => $reason,
            'status' => 'pending',
            'requested_by' => $requestedBy,
            'requested_at' => now(),
        ]);
    }

    /**
     * Check if this leave request can be closed
     */
    public function canBeClosed()
    {
        return $this->locksApprovedEditFields();
    }

    /**
     * Check if this leave request can be cancelled
     * Can be cancelled if:
     * 1. Status is approved
     * 2. Not already closed
     * 3. No pending cancellation request exists
     * 4. Can cancel partial days (even if leave has started)
     */
    public function canBeCancelled()
    {
        return $this->status === 'approved' &&
            $this->status !== 'closed' &&
            ! $this->cancellations()->where('status', 'pending')->exists();
    }

    /**
     * Set auto conversion date for paid leave requests without supporting document
     */
    public function setAutoConversionDate()
    {
        if ($this->leaveType && $this->leaveType->category === 'paid' && ! $this->supporting_document) {
            $this->auto_conversion_at = $this->created_at->addDays(12);
            $this->save();
        }
    }

    /**
     * Clear auto conversion date when supporting document is uploaded
     */
    public function clearAutoConversionDate()
    {
        if ($this->supporting_document && $this->auto_conversion_at) {
            $this->auto_conversion_at = null;
            $this->save();
        }
    }

    /**
     * Get total cancelled days from approved cancellations
     */
    public function getTotalCancelledDays()
    {
        return $this->cancellations()
            ->where('status', 'approved')
            ->sum('days_to_cancel');
    }

    /**
     * Get effective days (total_days - cancelled_days)
     */
    public function getEffectiveDays()
    {
        return $this->total_days - $this->getTotalCancelledDays();
    }

    public function locksApprovedEditFields(): bool
    {
        return in_array($this->status, ['approved', 'auto_approved'], true);
    }

    /**
     * Assignment stored on this request. Older rows on the employee are only a fallback.
     */
    public function administrationForForm(): ?Administration
    {
        if ($this->relationLoaded('administration')) {
            $saved = $this->getRelation('administration');
        } elseif ($this->administration_id) {
            $saved = $this->administration;
        } else {
            $saved = null;
        }

        if ($saved) {
            return $saved;
        }

        $employee = $this->relationLoaded('employee')
            ? $this->getRelation('employee')
            : ($this->employee_id ? $this->employee : null);

        if (! $employee) {
            return null;
        }

        $admins = $employee->relationLoaded('administrations')
            ? $employee->getRelation('administrations')
            : $employee->administrations;

        if ($admins === null || $admins->isEmpty()) {
            return null;
        }

        return $admins->first(fn ($admin) => (int) $admin->is_active === 1) ?? $admins->first();
    }

    /**
     * Days this approved request already holds inside taken_days.
     */
    public function alreadyChargedDays(): int
    {
        if (! $this->locksApprovedEditFields()) {
            return 0;
        }

        $cancelled = $this->exists ? (int) $this->getTotalCancelledDays() : 0;

        return max(0, (int) $this->total_days - $cancelled);
    }

    public static function takenDaysAfterChargeEdit(int $takenDays, int $oldCharge, int $newCharge): int
    {
        return max(0, $takenDays + ($newCharge - $oldCharge));
    }

    public function isChargedStatus(?string $status = null): bool
    {
        return in_array($status ?? $this->status, self::CHARGED_STATUSES, true);
    }

    /**
     * Charge matching entitlement's taken_days once when a leave request transitions into a charged status.
     */
    public function chargeEntitlement(?string $previousStatus = null): bool
    {
        if (! $this->isChargedStatus() || ($previousStatus !== null && $this->isChargedStatus($previousStatus))) {
            return false;
        }

        if ($this->leaveType && ! $this->leaveType->tracksEntitlementBalance()) {
            return false;
        }

        $days = max(0, (int) $this->getEffectiveDays());
        if ($days <= 0) {
            return false;
        }

        $entitlement = $this->matchingEntitlement();
        if (! $entitlement) {
            \Illuminate\Support\Facades\Log::warning('No entitlement found when charging approved leave request', [
                'leave_request_id' => $this->id,
                'employee_id' => $this->employee_id,
                'leave_type_id' => $this->leave_type_id,
                'leave_period' => $this->leave_period,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
            ]);

            return false;
        }

        $oldTakenDays = (int) $entitlement->taken_days;
        $entitlement->taken_days = $oldTakenDays + $days;
        $entitlement->save();

        \Illuminate\Support\Facades\Log::info('Charged leave entitlement on approval', [
            'leave_request_id' => $this->id,
            'entitlement_id' => $entitlement->id,
            'days_charged' => $days,
            'old_taken_days' => $oldTakenDays,
            'new_taken_days' => $entitlement->taken_days,
        ]);

        return true;
    }

    /**
     * Check if this leave request is eligible for auto conversion
     */
    public function isEligibleForAutoConversion()
    {
        return $this->auto_conversion_at &&
            $this->auto_conversion_at <= now() &&
            ! $this->supporting_document &&
            $this->leaveType &&
            $this->leaveType->category === 'paid';
    }

    /**
     * Update auto conversion date when leave type changes
     */
    public function updateAutoConversionDate($newLeaveTypeId)
    {
        $newLeaveType = LeaveType::find($newLeaveTypeId);

        if ($newLeaveType && $newLeaveType->category === 'paid' && ! $this->supporting_document) {
            // Set new auto conversion date
            $this->auto_conversion_at = $this->created_at->addDays(12);
        } else {
            // Clear auto conversion date for unpaid leave or if document exists
            $this->auto_conversion_at = null;
        }

        $this->save();
    }

    /**
     * Check if this leave request is LSL flexible
     */
    public function isLSLFlexible()
    {
        return $this->leaveType &&
            ($this->leaveType->category === 'lsl' ||
                str_contains(strtolower($this->leaveType->name), 'lsl'));
    }

    /**
     * Get LSL leave days (for LSL flexible requests)
     */
    public function getLSLLeaveDays()
    {
        if ($this->isLSLFlexible()) {
            return $this->lsl_taken_days ?? 0;
        }

        return $this->total_days;
    }

    /**
     * Get LSL cashout days (for LSL flexible requests)
     */
    public function getLSLCashoutDays()
    {
        if ($this->isLSLFlexible()) {
            return $this->lsl_cashout_days ?? 0;
        }

        return 0;
    }

    public function isLSLCashoutOnly(): bool
    {
        return $this->isLSLFlexible()
            && (int) ($this->lsl_taken_days ?? 0) === 0
            && (int) ($this->lsl_cashout_days ?? 0) > 0;
    }

    public function cashoutOnlyDateLabel(): string
    {
        return '— (Cash out only, no leave taken)';
    }

    public function displayStartDate(string $format = 'd/m/Y'): string
    {
        if ($this->isLSLCashoutOnly()) {
            return $this->cashoutOnlyDateLabel();
        }

        return $this->start_date ? $this->start_date->format($format) : 'N/A';
    }

    public function displayEndDate(string $format = 'd/m/Y'): string
    {
        if ($this->isLSLCashoutOnly()) {
            return $this->cashoutOnlyDateLabel();
        }

        return $this->end_date ? $this->end_date->format($format) : 'N/A';
    }

    public function displayLeavePeriod(string $format = 'd M Y', string $separator = ' - '): string
    {
        if ($this->isLSLCashoutOnly()) {
            return $this->cashoutOnlyDateLabel();
        }

        return $this->displayStartDate($format).$separator.$this->displayEndDate($format);
    }

    public function displayTotalDaysLabel(): string
    {
        $days = (int) ($this->total_days ?? 0);
        $unit = $days === 1 ? 'day' : 'days';

        if ($this->isLSLCashoutOnly()) {
            return $days.' '.$unit.' (cash out)';
        }

        if ($this->isLSLFlexible() && (int) ($this->lsl_cashout_days ?? 0) > 0) {
            $leave = (int) ($this->lsl_taken_days ?? 0);
            $cash = (int) $this->lsl_cashout_days;

            return $days.' '.$unit.' ('.$leave.' leave + '.$cash.' cash out)';
        }

        return $days.' '.$unit;
    }

    public function listStartDateHtml(): string
    {
        if ($this->isLSLCashoutOnly()) {
            return '<span class="text-muted" title="Cash out only, no leave taken">—</span>';
        }

        return e($this->displayStartDate());
    }

    public function listEndDateHtml(): string
    {
        if ($this->isLSLCashoutOnly()) {
            return '<span class="text-muted" title="Cash out only, no leave taken">—</span>';
        }

        return e($this->displayEndDate());
    }

    public function listTotalDaysHtml(): string
    {
        if ($this->isLSLCashoutOnly()) {
            $days = (int) ($this->total_days ?? 0);
            $unit = $days === 1 ? 'day' : 'days';

            return e($days.' '.$unit).' <span class="badge badge-warning">Cash out</span>';
        }

        return e($this->displayTotalDaysLabel());
    }

    /**
     * Get total LSL days (leave + cashout)
     */
    public function getLSLTotalDays()
    {
        if ($this->isLSLFlexible()) {
            return ($this->lsl_taken_days ?? 0) + ($this->lsl_cashout_days ?? 0);
        }

        return $this->total_days;
    }

    // Get manual approvers as User collection
    public function getManualApprovers()
    {
        if (empty($this->manual_approvers)) {
            return collect();
        }

        return User::whereIn('id', $this->manual_approvers)->get();
    }

    public function notificationDocumentType(): string
    {
        return 'leave_request';
    }

    public function notificationDocumentLabel(): string
    {
        return config('document_notifications.labels.leave_request', 'Leave Request');
    }

    public function notificationReference(): string
    {
        return $this->register_number ?: ('LV-'.$this->getKey());
    }

    public function notificationTitle(): string
    {
        $this->loadNotificationRelations();

        $type = $this->leaveType->name ?? 'Leave';
        if ($this->leaveType?->code) {
            $type .= ' ('.$this->leaveType->code.')';
        }

        return $type;
    }

    /**
     * Eager-load relations used by approval-request show and email content.
     */
    public function loadNotificationRelations(): self
    {
        return $this->loadMissing([
            'employee.administrations.position.department',
            'employee.administrations.project',
            'administration.position.department',
            'administration.project',
            'leaveType',
            'requestedBy',
        ]);
    }

    /**
     * Active administration used on approval-requests/show employee card.
     */
    public function notificationActiveAdministration(): ?Administration
    {
        $this->loadNotificationRelations();

        if ($this->administration) {
            return $this->administration;
        }

        return $this->employee?->administrations
            ?->where('is_active', 1)
            ->first()
            ?? $this->employee?->activeAdministration;
    }

    /**
     * Summary aligned with approval-requests/show Leave Request cards.
     *
     * @return array<string, string|null>
     */
    public function notificationSummary(): array
    {
        $this->loadNotificationRelations();

        $admin = $this->notificationActiveAdministration();
        $entitlement = $this->matchingEntitlement();
        $remaining = $entitlement?->remaining_days;

        $leaveType = $this->leaveType?->name ?? '—';
        if ($this->leaveType?->code) {
            $leaveType .= ' ('.$this->leaveType->code.')';
        }

        $summary = [
            'Register Number' => $this->notificationReference(),
            'Employee' => $this->employee?->fullname ?? '—',
            'Leave Type' => $leaveType,
            'Start Date' => $this->isLSLCashoutOnly()
                ? $this->cashoutOnlyDateLabel()
                : ($this->start_date ? format_date_with_weekday($this->start_date) : '—'),
            'End Date' => $this->isLSLCashoutOnly()
                ? $this->cashoutOnlyDateLabel()
                : ($this->end_date ? format_date_with_weekday($this->end_date) : '—'),
            'Total Days' => $this->displayTotalDaysLabel(),
            'Sisa Cuti' => $remaining === null
                ? 'N/A'
                : $remaining.' '.(((float) $remaining) > 1 ? 'days' : 'day'),
            'Back to Work Date' => $this->back_to_work_date
                ? format_date_with_weekday($this->back_to_work_date)
                : 'N/A',
            'Requested At' => $this->created_at
                ? format_datetime_with_weekday($this->created_at)
                : 'N/A',
            'Leave Period' => $this->leave_period ?: '—',
            'NIK - Name' => trim(($admin?->nik ?? 'N/A').' - '.($this->employee?->fullname ?? 'Unknown Employee')),
            'Position' => $admin?->position?->position_name ?? 'No Position',
            'Business Unit' => trim(
                ($admin?->project?->project_code ?? 'No Code').' : '.($admin?->project?->project_name ?? 'No Project')
            ),
            'Division / Department' => $admin?->position?->department?->department_name ?? 'No Department',
        ];

        if (filled($this->reason)) {
            $summary['Reason'] = $this->reason;
        }

        return $summary;
    }

    public function notificationRequester(): ?User
    {
        return $this->requestedBy ?? User::find($this->requested_by);
    }

    public function notificationActionUrl(): string
    {
        return route('leave.requests.show', $this->getKey());
    }
}
