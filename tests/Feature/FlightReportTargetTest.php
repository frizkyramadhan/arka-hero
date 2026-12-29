<?php

namespace Tests\Feature;

use App\Http\Controllers\FlightReportController;
use App\Models\FlightRequest;
use App\Models\FlightRequestIssuanceDetail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FlightReportTargetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_target_counts_days_from_full_approval_to_issued_date(): void
    {
        $detail = FlightRequestIssuanceDetail::query()
            ->with(['issuance.businessPartner', 'employee.activeAdministration.project', 'flightRequestDetail'])
            ->whereHas('issuance')
            ->first();
        $this->assertNotNull($detail);

        $fr = FlightRequest::query()
            ->whereHas('issuances', fn ($q) => $q->where('flight_request_issuances.id', $detail->flight_request_issuance_id))
            ->first();
        $this->assertNotNull($fr);

        $fr->forceFill([
            'requested_at' => '2026-10-06 08:00:00',
            'approved_at' => '2026-10-20 09:00:00',
        ])->save();
        $detail->issuance->forceFill(['issued_date' => '2026-10-29'])->save();
        $detail->setRelation('issuance', $detail->issuance->fresh());
        $detail->flight_request_id = $fr->id;

        $controller = app(FlightReportController::class);
        $method = new \ReflectionMethod($controller, 'buildReportRows');
        $method->setAccessible(true);
        $rows = $method->invoke($controller, collect([$detail]), collect([$fr->id => $fr->fresh('details')]));

        $this->assertSame('20/10/2026', $rows[0]['tanggal_fr_masuk']);
        $this->assertSame('29/10/2026', $rows[0]['tanggal_issued']);
        $this->assertSame(9, $rows[0]['target']);
    }
}
