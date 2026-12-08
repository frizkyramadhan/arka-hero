<?php

namespace App\Support;

use App\Models\ApprovalPlan;
use App\Models\LeaveRequest;
use App\Models\User;
use RuntimeException;

class HclLeaveAcknowledge
{
    public const ROLE = 'hcl-director';

    public const DEPARTMENT = 'Management';

    public const MISSING_HOLDER = 'Role HCL Director belum di-assign. Cuti user department Management tidak dapat dikirim.';

    public const ACTOR = 'HCL Leave Acknowledge hanya bisa diselesaikan oleh pemegang role HCL Director.';

    public static function required(bool $inManagementDepartment, bool $applicantIsHolder): bool
    {
        return $inManagementDepartment && ! $applicantIsHolder;
    }

    /**
     * Regular approvers keep their order. The HCL step, when required, is always last.
     *
     * @param  array<int, int|string>  $regularApproverIds
     * @return array<int, array{approver_id: int, approval_order: int, is_hcl_acknowledge: bool}>
     */
    public static function plans(array $regularApproverIds, ?int $holderId, bool $required): array
    {
        $plans = [];
        foreach (array_values($regularApproverIds) as $index => $approverId) {
            $plans[] = [
                'approver_id' => (int) $approverId,
                'approval_order' => $index + 1,
                'is_hcl_acknowledge' => false,
            ];
        }

        if ($required) {
            $plans[] = [
                'approver_id' => (int) $holderId,
                'approval_order' => count($plans) + 1,
                'is_hcl_acknowledge' => true,
            ];
        }

        return $plans;
    }

    public static function holderId(): ?int
    {
        $id = User::role(self::ROLE)->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    public static function requiredFor(int|string $employeeId): bool
    {
        $applicant = User::query()->where('employee_id', $employeeId)->first();
        $holderId = self::holderId();
        $inManagement = $applicant
            && $applicant->departments()->where('departments.department_name', self::DEPARTMENT)->exists();

        return self::required(
            $inManagement,
            $applicant !== null && $holderId !== null && (int) $applicant->id === $holderId
        );
    }

    /**
     * @return array{applies: bool, tone: string, message: string}
     */
    public static function preview(int|string|null $employeeId): array
    {
        if ($employeeId === null || $employeeId === '') {
            return [
                'applies' => false,
                'tone' => 'info',
                'message' => '',
            ];
        }

        $applicant = User::query()->where('employee_id', $employeeId)->first();
        $holder = User::role(self::ROLE)->orderBy('id')->first();
        $inManagement = $applicant
            && $applicant->departments()->where('departments.department_name', self::DEPARTMENT)->exists();
        $isHolder = $applicant !== null && $holder !== null && (int) $applicant->id === (int) $holder->id;

        if (! $inManagement || $isHolder) {
            return [
                'applies' => false,
                'tone' => 'info',
                'message' => '',
            ];
        }

        if (! $holder) {
            return [
                'applies' => true,
                'tone' => 'warning',
                'message' => 'HCL Director belum ditunjuk, jadi permintaan cuti ini belum bisa dikirim.',
            ];
        }

        return [
            'applies' => true,
            'tone' => 'info',
            'message' => 'Setelah semua approval di atas disetujui, permintaan cuti ini akan diketahui oleh HCL Director.',
        ];
    }

    public static function submissionError(int|string $employeeId): ?string
    {
        if (! self::requiredFor($employeeId)) {
            return null;
        }

        return self::holderId() ? null : self::MISSING_HOLDER;
    }

    /**
     * Append the HCL step when this leave was stamped to require it and the step is missing.
     */
    public static function ensureLast(LeaveRequest $leave): int
    {
        if (! $leave->requires_hcl_acknowledge) {
            return 0;
        }

        $existing = ApprovalPlan::query()
            ->where('document_id', $leave->id)
            ->where('document_type', 'leave_request')
            ->where('is_hcl_acknowledge', true)
            ->first();

        if ($existing && (int) $existing->status !== 0) {
            return 0;
        }

        $holderId = self::holderId();
        if (! $holderId) {
            throw new RuntimeException(self::MISSING_HOLDER);
        }

        $maxRegular = (int) ApprovalPlan::query()
            ->where('document_id', $leave->id)
            ->where('document_type', 'leave_request')
            ->where('is_hcl_acknowledge', false)
            ->max('approval_order');

        if ($existing) {
            $existing->update([
                'approver_id' => $holderId,
                'approval_order' => $maxRegular + 1,
                'approver_position_name' => 'HCL Director',
            ]);

            return 0;
        }

        ApprovalPlan::create([
            'document_id' => $leave->id,
            'document_type' => 'leave_request',
            'approver_id' => $holderId,
            'status' => 0,
            'is_open' => true,
            'is_read' => false,
            'approval_order' => $maxRegular + 1,
            'is_hcl_acknowledge' => true,
            'approver_position_name' => 'HCL Director',
        ]);
        cache()->forget('pending_approvals_'.$holderId);

        return 1;
    }

    public static function claim(User $user): void
    {
        if (! $user->hasRole(self::ROLE)) {
            return;
        }

        User::role(self::ROLE)
            ->where('id', '!=', $user->id)
            ->get()
            ->each(fn (User $other) => $other->removeRole(self::ROLE));

        $plans = ApprovalPlan::query()
            ->where('is_hcl_acknowledge', true)
            ->where('status', 0)
            ->where('is_open', true)
            ->get();

        foreach ($plans as $plan) {
            cache()->forget('pending_approvals_'.$plan->approver_id);
            $plan->update(['approver_id' => $user->id]);
        }
        cache()->forget('pending_approvals_'.$user->id);
    }

    public static function actorError(ApprovalPlan $plan, ?int $userId): ?string
    {
        if (! $plan->is_hcl_acknowledge) {
            return null;
        }

        $holderId = self::holderId();
        if ($holderId === null || (int) $userId !== $holderId) {
            return self::ACTOR;
        }

        return null;
    }
}
