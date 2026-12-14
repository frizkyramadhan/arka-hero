<?php

namespace Tests\Unit;

use App\Models\RecruitmentRequest;
use App\Models\RecruitmentRequestHold;
use Carbon\Carbon;
use Tests\TestCase;

class FptkAutoCloseHoldTest extends TestCase
{
    public function test_auto_close_deadline_excludes_hold_time(): void
    {
        $startedAt = Carbon::parse('2025-01-01 00:00:00');
        $asOf = Carbon::parse('2025-08-01 00:00:00'); // 7 calendar months later
        $hold = new RecruitmentRequestHold([
            'held_at' => Carbon::parse('2025-03-01 00:00:00'),
            'released_at' => Carbon::parse('2025-05-01 00:00:00'), // ~61 days hold
        ]);

        $fptk = new RecruitmentRequest;
        $fptk->setRelation('holds', collect([$hold]));

        $plainExpiry = $startedAt->copy()->addMonthsNoOverflow(6); // 2025-07-01
        $expiry = $fptk->autoCloseAt($startedAt, $asOf);

        $this->assertTrue($asOf->greaterThan($plainExpiry), 'calendar clock would already be expired');
        $this->assertTrue($asOf->lessThanOrEqualTo($expiry), 'hold must extend the 6-month deadline');
        $this->assertSame(
            $hold->overlapSeconds($startedAt, $asOf),
            $plainExpiry->diffInSeconds($expiry)
        );
    }

    public function test_auto_close_without_hold_matches_six_months(): void
    {
        $startedAt = Carbon::parse('2025-01-15 12:00:00');
        $fptk = new RecruitmentRequest;
        $fptk->setRelation('holds', collect());

        $expiry = $fptk->autoCloseAt($startedAt, $startedAt->copy()->addMonths(8));

        $this->assertTrue($expiry->equalTo($startedAt->copy()->addMonthsNoOverflow(6)));
    }
}
