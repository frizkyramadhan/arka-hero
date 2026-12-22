<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use App\Contracts\NotifiableDocument;
use App\Models\Concerns\BelongsToCompany;
use App\Traits\Uuids;
use App\Traits\HasLetterNumber;



class RecruitmentRequest extends Model implements NotifiableDocument
{
    use Uuids, HasLetterNumber, BelongsToCompany;

    protected $fillable = [
        'letter_number_id',
        'letter_number',
        'request_number',
        'department_id',
        'project_id',
        'position_id',
        'level_id',
        'required_qty',
        'required_date',
        'employment_type',
        'request_reason',
        'other_reason',
        'job_description',
        'required_gender',
        'required_age_min',
        'required_age_max',
        'required_marital_status',
        'required_education',
        'required_skills',
        'required_experience',
        'required_physical',
        'required_mental',
        'other_requirements',
        'requires_theory_test',
        'created_by',
        'status',
        'status_before_hold',
        'submitted_by_user',
        'positions_filled',
        'submit_at',
        'approved_at',
        // HR Acknowledgment fields
        'known_by',
        'known_status',
        'known_at',
        'known_remark',
        'known_timestamps',
        // Project Manager Approval fields
        'approved_by_pm',
        'pm_approval_status',
        'pm_approved_at',
        'pm_approval_remark',
        'pm_approval_timestamps',
        // Director Approval fields
        'approved_by_director',
        'director_approval_status',
        'director_approved_at',
        'director_approval_remark',
        'director_approval_timestamps',
        'manual_approvers',
    ];

    protected $casts = [
        'required_date' => 'date',
        'positions_filled' => 'integer',
        'required_qty' => 'integer',
        'required_age_min' => 'integer',
        'required_age_max' => 'integer',
        'submitted_by_user' => 'boolean',
        'submit_at' => 'datetime',
        'approved_at' => 'datetime',
        'manual_approvers' => 'array',
        // HR Acknowledgment casts
        'known_at' => 'datetime',
        'known_timestamps' => 'datetime',
        // Project Manager Approval casts
        'pm_approved_at' => 'datetime',
        'pm_approval_timestamps' => 'datetime',
        // Director Approval casts
        'director_approved_at' => 'datetime',
        'director_approval_timestamps' => 'datetime',
    ];

    protected $dates = [
        'required_date',
        'created_at',
        'updated_at',
        'deleted_at',
        'approved_at',
        // HR Acknowledgment dates
        'known_at',
        'known_timestamps',
        // Project Manager Approval dates
        'pm_approved_at',
        'pm_approval_timestamps',
        // Director Approval dates
        'director_approved_at',
        'director_approval_timestamps',
    ];

    // Enums for validation
    public const EMPLOYMENT_TYPES = ['pkwtt', 'pkwt', 'harian', 'magang'];
    public const REQUEST_REASONS = [
        'replacement_resign',
        'replacement_promotion',
        'additional_workplan',
        'other'
    ];
    public const GENDERS = ['male', 'female', 'any'];
    public const MARITAL_STATUSES = ['single', 'married', 'any'];

    // Status constants
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_ON_HOLD = 'on_hold';
    public const STATUSES = ['draft', 'submitted', 'approved', 'rejected', 'cancelled', 'closed', 'on_hold'];
    public const HOLDABLE_STATUSES = ['submitted', 'approved'];

    public const CLOSE_REASONS = [
        'promotion' => 'Promosi / Mutasi Internal',
        'void' => 'Void',
        'fulfilled' => 'Terpenuhi',
        'expired' => 'Kedaluwarsa',
    ];
    public const MANUAL_CLOSE_REASONS = ['promotion', 'void'];

    /**
     * Get status options for forms
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_CLOSED => 'Closed',
            self::STATUS_ON_HOLD => 'On Hold',
        ];
    }

    /**
     * Relationships
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acknowledger()
    {
        return $this->belongsTo(User::class, 'known_by');
    }

    public function projectManagerApprover()
    {
        return $this->belongsTo(User::class, 'approved_by_pm');
    }

    public function directorApprover()
    {
        return $this->belongsTo(User::class, 'approved_by_director');
    }




    public function holds()
    {
        return $this->hasMany(RecruitmentRequestHold::class, 'recruitment_request_id')->orderByDesc('held_at');
    }

    public function activeHold()
    {
        return $this->hasOne(RecruitmentRequestHold::class, 'recruitment_request_id')->whereNull('released_at');
    }

    public function closures()
    {
        return $this->hasMany(RecruitmentRequestClosure::class, 'recruitment_request_id')->orderByDesc('closed_at');
    }

    public function activeClosure()
    {
        return $this->hasOne(RecruitmentRequestClosure::class, 'recruitment_request_id')->whereNull('reopened_at');
    }

    // Core relationship: FPTK has many sessions
    public function sessions()
    {
        return $this->hasMany(RecruitmentSession::class, 'fptk_id');
    }

    // Through sessions, get all candidates who applied
    public function candidates()
    {
        return $this->belongsToMany(RecruitmentCandidate::class, 'recruitment_sessions', 'fptk_id', 'candidate_id')
            ->withPivot('id', 'session_number', 'current_stage', 'status', 'applied_date')
            ->withTimestamps();
    }

    // Get active (in_process) sessions
    public function activeSessions()
    {
        return $this->hasMany(RecruitmentSession::class, 'fptk_id')
            ->where('status', 'in_process');
    }

    // Get hired candidates
    public function hiredCandidates()
    {
        return $this->belongsToMany(RecruitmentCandidate::class, 'recruitment_sessions', 'fptk_id', 'candidate_id')
            ->wherePivot('status', 'hired')
            ->withPivot('id', 'session_number', 'final_decision_date')
            ->withTimestamps();
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['submitted', 'approved']);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'approved')
            ->whereRaw('positions_filled < required_qty');
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeByPosition($query, $positionId)
    {
        return $query->where('position_id', $positionId);
    }

    /**
     * Accessors & Mutators
     */
    public function getIsOpenAttribute()
    {
        return $this->status === 'approved' && $this->positions_filled < $this->required_qty;
    }

    public function getRemainingPositionsAttribute()
    {
        return max(0, $this->required_qty - $this->positions_filled);
    }

    public function getSuccessRateAttribute()
    {
        $totalSessions = $this->sessions()->count();
        if ($totalSessions === 0) return 0;

        $hiredSessions = $this->sessions()->where('status', 'hired')->count();
        return round(($hiredSessions / $totalSessions) * 100, 2);
    }

    public function getApplicationsCountAttribute()
    {
        return $this->sessions()->count();
    }

    /**
     * Business Logic Methods
     */
    public function canReceiveApplications()
    {
        // Allow applications as long as FPTK is approved (not on hold), regardless of required_qty and positions_filled
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Magang and harian FPTK skip CV review through offering; sessions start at MCU then Hiring.
     */
    public function usesSimplifiedRecruitmentFlow(): bool
    {
        return in_array($this->employment_type, ['magang', 'harian'], true);
    }

    public function isOnHold(): bool
    {
        return $this->status === self::STATUS_ON_HOLD;
    }

    public function canBeHeld(): bool
    {
        return in_array($this->status, self::HOLDABLE_STATUSES, true) && ! $this->activeHold()->exists();
    }

    /**
     * Total hold seconds overlapping [$from, $to]. Active holds use now() as end.
     */
    public function totalHoldSecondsBetween($from, $to): int
    {
        if (! $from || ! $to) {
            return 0;
        }

        $holds = $this->relationLoaded('holds') ? $this->holds : $this->holds()->get();

        return (int) $holds->sum(fn (RecruitmentRequestHold $hold) => $hold->overlapSeconds($from, $to));
    }

    public function totalHoldDaysBetween($from, $to): int
    {
        return (int) floor($this->totalHoldSecondsBetween($from, $to) / 86400);
    }

    /**
     * Calendar days between dates minus overlapping hold days (never negative).
     */
    public function adjustedDaysBetween($from, $to): int
    {
        if (! $from || ! $to) {
            return 0;
        }

        $from = \Carbon\Carbon::parse($from);
        $to = \Carbon\Carbon::parse($to);
        $calendarDays = (int) $from->diffInDays($to);
        $holdDays = $this->totalHoldDaysBetween($from, $to);

        return max(0, $calendarDays - $holdDays);
    }

    /**
     * Elapsed seconds between dates minus overlapping hold time (never negative).
     */
    public function adjustedSecondsBetween($from, $to): int
    {
        if (! $from || ! $to) {
            return 0;
        }

        $from = \Carbon\Carbon::parse($from);
        $to = \Carbon\Carbon::parse($to);
        if ($to->lte($from)) {
            return 0;
        }

        return max(0, (int) $from->diffInSeconds($to) - $this->totalHoldSecondsBetween($from, $to));
    }

    /**
     * Per-approver wait from request (or previous step) to decision.
     * Hold overlap is excluded. The current pending step is included while approval is still open.
     *
     * @return array<int, array{order:int,name:string,position:?string,acted_at:?string,seconds:int,state:string}>
     */
    public function approvalAgingSteps($asOf = null): array
    {
        $asOf = \Carbon\Carbon::parse($asOf ?? now());
        $plans = $this->relationLoaded('approval_plans')
            ? $this->approval_plans
            : $this->approval_plans()->with('approver')->get();

        if ($plans->isEmpty()) {
            return [];
        }

        $groups = $plans
            ->sortBy([
                ['approval_order', 'asc'],
                ['id', 'asc'],
            ])
            ->groupBy(fn ($plan) => $plan->approval_order ?? 0);

        $cursor = $this->created_at ? \Carbon\Carbon::parse($this->created_at) : $asOf->copy();
        $canWait = in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_ON_HOLD], true);
        $steps = [];

        foreach ($groups as $order => $group) {
            $groupEnds = [];
            $groupWaiting = false;
            $groupRejected = false;

            foreach ($group as $plan) {
                $status = (int) $plan->status;
                $name = $plan->approver->name ?? '-';
                $position = $plan->approver_position_name ?: null;

                if (in_array($status, [1, 2], true)) {
                    $end = $plan->decisionAt() ?? $asOf->copy();
                    $steps[] = [
                        'order' => (int) $order,
                        'name' => $name,
                        'position' => $position,
                        'acted_at' => $end->format('d/m/Y H:i'),
                        'seconds' => $this->adjustedSecondsBetween($cursor, $end),
                        'state' => $status === 2 ? 'rejected' : 'approved',
                    ];
                    $groupEnds[] = $end;
                    if ($status === 2) {
                        $groupRejected = true;
                    }
                } elseif ($canWait) {
                    $steps[] = [
                        'order' => (int) $order,
                        'name' => $name,
                        'position' => $position,
                        'acted_at' => null,
                        'seconds' => $this->adjustedSecondsBetween($cursor, $asOf),
                        'state' => 'waiting',
                    ];
                    $groupWaiting = true;
                }
            }

            if ($groupRejected || $groupWaiting || empty($groupEnds)) {
                break;
            }

            $cursor = collect($groupEnds)->max();
        }

        return $steps;
    }

    /**
     * Auto-close deadline: 6 calendar months from $startedAt, extended by hold overlap up to $asOf.
     * Hold time does not count toward the 6-month active window.
     */
    public function autoCloseAt($startedAt, $asOf = null): \Carbon\Carbon
    {
        $startedAt = \Carbon\Carbon::parse($startedAt);
        $asOf = \Carbon\Carbon::parse($asOf ?? now());
        $holdSeconds = $this->totalHoldSecondsBetween($startedAt, $asOf);

        return $startedAt->copy()->addMonthsNoOverflow(6)->addSeconds($holdSeconds);
    }

    public function incrementPositionsFilled()
    {
        $this->increment('positions_filled');

        // Auto-close if all positions filled
        if ($this->positions_filled >= $this->required_qty && $this->status !== self::STATUS_CLOSED) {
            $this->closeWith('fulfilled', null, auth()->id());
        }
    }

    public function closeWith(string $reason, ?string $notes = null, ?int $userId = null): void
    {
        $label = self::CLOSE_REASONS[$reason] ?? $reason;
        $cancelNote = match ($reason) {
            'fulfilled' => 'FPTK fulfilled — another candidate hired',
            'expired' => 'FPTK closed (expired)',
            default => $notes
                ? 'FPTK closed ('.$label.'): '.$notes
                : 'FPTK closed ('.$label.')',
        };

        // Cancel remaining in-process sessions so Summary In Process drops and candidates become reusable.
        $this->activeSessions()->with('candidate')->get()
            ->each(fn (RecruitmentSession $session) => $session->cancel($cancelNote));

        $this->closures()->create([
            'close_reason' => $reason,
            'close_notes' => $notes,
            'closed_by' => $userId,
            'closed_at' => now(),
        ]);

        $this->update(['status' => self::STATUS_CLOSED]);
    }

    /**
     * Fulfilled and expired closes are system outcomes; reopening them would be undone by the next hire or expiry run.
     */
    public function canBeReopened(): bool
    {
        if ($this->status !== self::STATUS_CLOSED) {
            return false;
        }

        $reason = $this->activeClosure()->value('close_reason');

        return ! in_array($reason, ['fulfilled', 'expired'], true);
    }

    public function reopen(?int $userId, ?string $reason = null): void
    {
        $this->activeClosure()->update([
            'reopened_by' => $userId,
            'reopened_at' => now(),
            'reopen_reason' => $reason,
        ]);

        $this->update(['status' => self::STATUS_APPROVED]);
    }

    public function approve($approverId, $notes = null)
    {
        // Auto-assign letter number jika belum ada
        if (!$this->hasLetterNumber()) {
            try {
                $this->assignFPTKLetterNumber();
            } catch (\Exception $e) {
                Log::error('Failed to assign letter number to FPTK: ' . $e->getMessage());
            }
        }

        $this->update([
            'status' => 'approved',
        ]);
    }

    public function reject($approverId, $reason)
    {
        $this->update([
            'status' => 'rejected',
        ]);
    }

    /**
     * Implementation of HasLetterNumber trait
     */
    protected function getDocumentType(): string
    {
        return 'recruitment_request';
    }

    /**
     * Auto-assign letter number from FPTK category
     *
     * @return bool
     */
    public function assignFPTKLetterNumber()
    {
        // Cari category FPTK
        $fptkCategory = LetterCategory::where('category_code', 'FPTK')
            ->where('is_active', 1)
            ->first();

        if (!$fptkCategory) {
            throw new \Exception('FPTK Letter Category not found or inactive');
        }

        // Buat letter number baru
        $letterNumber = new LetterNumber([
            'letter_category_id' => $fptkCategory->id,
            'letter_date' => now(),
            'subject_id' => null, // FPTK tidak memerlukan subject
            'administration_id' => null, // FPTK tidak terkait dengan employee
            'project_id' => $this->project_id,
            'user_id' => $this->created_by,
            'is_active' => 1,
        ]);

        $letterNumber->save();

        // Assign ke FPTK
        return $this->assignLetterNumber($letterNumber->id);
    }

    /**
     * Get formatted FPTK letter number
     *
     * @return string
     */
    public function getFPTKLetterNumber()
    {
        if ($this->hasLetterNumber()) {
            return $this->letter_number;
        }

        return $this->request_number ?: 'No Number';
    }

    /**
     * Check if FPTK has proper letter number assignment
     *
     * @return bool
     */
    public function hasValidLetterNumber()
    {
        return $this->hasLetterNumber() &&
            $this->letterNumber &&
            $this->letterNumber->category &&
            $this->letterNumber->category->category_code === 'FPTK';
    }

    /**
     * Get letter number info for display
     *
     * @return array
     */
    public function getLetterNumberInfo()
    {
        if (!$this->hasLetterNumber()) {
            return [
                'number' => $this->request_number ?: 'No Number',
                'status' => 'no_letter_number',
                'category' => 'Manual Request Number',
                'date' => $this->created_at->format('Y-m-d'),
            ];
        }

        $letterNumber = $this->letterNumber;
        return [
            'number' => $this->letter_number,
            'status' => $letterNumber->status,
            'category' => $letterNumber->category->category_name,
            'date' => $letterNumber->letter_date->format('Y-m-d'),
            'sequence' => $letterNumber->sequence_number,
        ];
    }



    /**
     * Generate request number (fallback jika tidak ada letter number)
     */
    public static function generateRequestNumber()
    {
        $year = date('Y');
        $month = date('m');

        // Get last sequence for this year
        $lastRequest = static::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('created_at', 'desc')
            ->first();

        $sequence = 1;
        if ($lastRequest && $lastRequest->request_number) {
            // Extract sequence from request number
            preg_match('/(\d+)/', $lastRequest->request_number, $matches);
            if ($matches) {
                $sequence = (int)$matches[1] + 1;
            }
        }

        return sprintf('REQ/%04d/FPTK/%02d/%s', $sequence, $month, $year);
    }

    /**
     * Check if this FPTK requires theory test
     *
     * @return bool
     */
    public function requiresTheoryTest(): bool
    {
        return $this->requires_theory_test;
    }

    /**
     * Boot method
     */
    public function approval_plans()
    {
        return $this->hasMany(ApprovalPlan::class, 'document_id', 'id')
            ->where('document_type', 'recruitment_request');
    }

    /**
     * True when no approval plan has moved past pending (status 0).
     */
    public function hasNoApprovalActionsYet(): bool
    {
        if ($this->relationLoaded('approval_plans')) {
            return $this->approval_plans->every(fn (ApprovalPlan $plan) => (int) $plan->status === 0);
        }

        return ! $this->approvalPlans()->where('status', '!=', 0)->exists();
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
        if ($this->status !== 'submitted') {
            return false;
        }

        return $this->approvalPlans()->where('status', 0)->exists();
    }

    /**
     * Pending approvers may be changed while FPTK is submitted and at least one step is still pending.
     */
    public function canChangeApprovers(): bool
    {
        return $this->hasPendingApprovers();
    }

    public function approvalPlans()
    {
        return $this->approval_plans();
    }

    // Get manual approvers as User collection
    public function getManualApprovers()
    {
        if (empty($this->manual_approvers)) {
            return collect();
        }

        return User::whereIn('id', $this->manual_approvers)->get();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Generate request number sebagai fallback
            if (empty($model->request_number)) {
                $model->request_number = static::generateRequestNumber();
            }
        });

        static::created(function ($model) {
            // Auto-assign letter number setelah FPTK dibuat
            if ($model->status === 'submitted' || $model->status === 'approved') {
                try {
                    $model->assignFPTKLetterNumber();
                } catch (\Exception $e) {
                    // Log error tapi tidak menghentikan proses
                    Log::error('Failed to auto-assign letter number to FPTK: ' . $e->getMessage());
                }
            }
        });
    }

    public function notificationDocumentType(): string
    {
        return 'recruitment_request';
    }

    public function notificationDocumentLabel(): string
    {
        return config('document_notifications.labels.recruitment_request', 'Recruitment Request (FPTK)');
    }

    public function notificationReference(): string
    {
        return $this->request_number
            ?: ($this->getFPTKLetterNumber() ?: ('FPTK-'.$this->getKey()));
    }

    public function notificationTitle(): string
    {
        $this->loadNotificationRelations();

        $position = $this->position?->position_name;

        return $position
            ? trim($position)
            : ('FPTK '.$this->notificationReference());
    }

    /**
     * Eager-load relations used by approval-request show and email content.
     */
    public function loadNotificationRelations(): self
    {
        return $this->loadMissing([
            'department',
            'project',
            'position',
            'level',
            'createdBy',
        ]);
    }

    /**
     * Summary aligned with approval-requests/show FPTK cards.
     *
     * @return array<string, string|null>
     */
    public function notificationSummary(): array
    {
        $this->loadNotificationRelations();

        $qty = (int) ($this->required_qty ?? 0);
        $age = '—';
        if ($this->required_age_min && $this->required_age_max) {
            $age = $this->required_age_min.' - '.$this->required_age_max.' years';
        } elseif ($this->required_age_min) {
            $age = 'Min '.$this->required_age_min.' years';
        } elseif ($this->required_age_max) {
            $age = 'Max '.$this->required_age_max.' years';
        }

        $summary = [
            'Request Number' => $this->request_number ?: '—',
            'Letter Number' => $this->letter_number ?: '—',
            'Department' => $this->department?->department_name ?: '—',
            'Project' => $this->project
                ? trim(($this->project->project_code ?? '').' - '.($this->project->project_name ?? ''))
                : '—',
            'Position' => $this->position?->position_name ?: '—',
            'Level' => $this->level?->name ?: '—',
            'Required Quantity' => $qty.' '.($qty > 1 ? 'persons' : 'person'),
            'Required Date' => $this->required_date
                ? format_date_with_weekday($this->required_date)
                : '—',
            'Employment Type' => $this->employment_type
                ? ucfirst(str_replace('_', ' ', $this->employment_type))
                : '—',
            'Request Reason' => formatRequestReason($this->request_reason, $this->other_reason ?? null),
            'Theory Test' => $this->requires_theory_test ? 'Required' : 'Not Required',
            'Gender' => $this->required_gender ? ucfirst($this->required_gender) : '—',
            'Marital Status' => $this->required_marital_status ? ucfirst($this->required_marital_status) : '—',
            'Age Range' => $age,
            'Education' => $this->required_education ?: '—',
            'Job Description' => $this->job_description ?: '—',
        ];

        if (filled($this->required_skills)) {
            $summary['Required Skills'] = $this->required_skills;
        }
        if (filled($this->required_experience)) {
            $summary['Required Experience'] = $this->required_experience;
        }
        if (filled($this->required_physical)) {
            $summary['Physical Requirements'] = $this->required_physical;
        }
        if (filled($this->required_mental)) {
            $summary['Mental Requirements'] = $this->required_mental;
        }
        if (filled($this->other_requirements)) {
            $summary['Other Requirements'] = $this->other_requirements;
        }

        return $summary;
    }

    public function notificationRequester(): ?User
    {
        return $this->createdBy ?? User::find($this->created_by);
    }

    public function notificationActionUrl(): string
    {
        return route('recruitment.requests.show', $this->getKey());
    }
}
