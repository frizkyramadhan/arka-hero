<?php

namespace Tests\Unit;

use App\Support\HclLeaveAcknowledge;
use PHPUnit\Framework\TestCase;

class HclLeaveAcknowledgeTest extends TestCase
{
    public function test_only_management_department_requires_the_step(): void
    {
        $this->assertTrue(HclLeaveAcknowledge::required(true, false));
        $this->assertFalse(HclLeaveAcknowledge::required(false, false));
    }

    public function test_holder_skips_own_leave(): void
    {
        $this->assertFalse(HclLeaveAcknowledge::required(true, true));
    }

    public function test_hcl_step_is_last_even_when_the_holder_already_approved(): void
    {
        $plans = HclLeaveAcknowledge::plans([8, 4], 4, true);

        $this->assertCount(3, $plans);
        $this->assertSame(8, $plans[0]['approver_id']);
        $this->assertFalse($plans[0]['is_hcl_acknowledge']);
        $this->assertSame(1, $plans[0]['approval_order']);
        $this->assertSame(4, $plans[1]['approver_id']);
        $this->assertFalse($plans[1]['is_hcl_acknowledge']);
        $this->assertSame(4, $plans[2]['approver_id']);
        $this->assertTrue($plans[2]['is_hcl_acknowledge']);
        $this->assertSame(3, $plans[2]['approval_order']);
    }

    public function test_regular_chain_is_unchanged_when_the_step_is_not_required(): void
    {
        $plans = HclLeaveAcknowledge::plans([8], 4, false);

        $this->assertCount(1, $plans);
        $this->assertFalse($plans[0]['is_hcl_acknowledge']);
    }
}
