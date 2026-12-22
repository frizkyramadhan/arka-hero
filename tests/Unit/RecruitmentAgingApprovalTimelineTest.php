<?php

namespace Tests\Unit;

use App\Models\ApprovalPlan;
use App\Models\RecruitmentRequest;
use App\Models\RecruitmentRequestHold;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class RecruitmentAgingApprovalTimelineTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_each_approver_wait_is_measured_from_the_previous_step(): void
    {
        Carbon::setTestNow('2026-12-09 16:00:00');

        $fptk = $this->fptkWithSteps('approved', [
            $this->plan(1, 1, 'Zainuri Wahid', '2026-12-08 15:44:12'),
            $this->plan(2, 1, 'Muhammad Ali Wahab', '2026-12-08 16:20:37'),
            $this->plan(3, 1, 'Achmad Faonizan', '2026-12-09 14:21:08'),
            $this->plan(4, 1, 'Eddy Nasri', '2026-12-09 15:28:26'),
        ]);

        $steps = $fptk->approvalAgingSteps();

        $this->assertCount(4, $steps);
        $this->assertSame(1936, $steps[0]['seconds']); // 32 min 16 sec from 15:11:56
        $this->assertSame(2185, $steps[1]['seconds']);
        $this->assertSame(79231, $steps[2]['seconds']);
        $this->assertSame(4038, $steps[3]['seconds']);
        $this->assertSame('approved', $steps[3]['state']);
    }

    public function test_hold_time_is_excluded_from_approver_wait_and_open_days(): void
    {
        Carbon::setTestNow('2026-12-12 15:11:56');

        $hold = new RecruitmentRequestHold([
            'held_at' => Carbon::parse('2026-12-09 15:11:56'),
            'released_at' => Carbon::parse('2026-12-11 15:11:56'),
        ]);

        $fptk = $this->fptkWithSteps('approved', [
            $this->plan(1, 1, 'Approver One', '2026-12-12 15:11:56'),
        ], [$hold]);

        $this->assertSame(2, $fptk->adjustedDaysBetween($fptk->created_at, now()));
        $this->assertSame(2 * 86400, $fptk->approvalAgingSteps()[0]['seconds']);
    }

    public function test_current_pending_approver_is_shown_as_waiting(): void
    {
        Carbon::setTestNow('2026-12-08 18:11:56');

        $fptk = $this->fptkWithSteps('submitted', [
            $this->plan(1, 1, 'Approver One', '2026-12-08 16:11:56'),
            $this->plan(2, 0, 'Approver Two', null),
            $this->plan(3, 0, 'Approver Three', null),
        ]);

        $steps = $fptk->approvalAgingSteps();

        $this->assertCount(2, $steps);
        $this->assertSame('waiting', $steps[1]['state']);
        $this->assertSame(2 * 3600, $steps[1]['seconds']);
        $this->assertSame('Approver Two', $steps[1]['name']);
    }

    private function fptkWithSteps(string $status, array $plans, array $holds = []): RecruitmentRequest
    {
        $fptk = new RecruitmentRequest;
        $fptk->status = $status;
        $fptk->created_at = Carbon::parse('2026-12-08 15:11:56');
        $fptk->setRelation('approval_plans', collect($plans));
        $fptk->setRelation('holds', collect($holds));

        return $fptk;
    }

    private function plan(int $order, int $status, string $name, ?string $actedAt): ApprovalPlan
    {
        $plan = new ApprovalPlan([
            'approval_order' => $order,
            'status' => $status,
            'acted_at' => $actedAt,
            'approver_position_name' => 'Approver',
        ]);
        $plan->id = $order;
        $plan->setRelation('approver', new User(['name' => $name]));

        return $plan;
    }
}
