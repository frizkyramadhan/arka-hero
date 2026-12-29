<?php

namespace Tests\Feature;

use App\Http\Controllers\FlightReportController;
use App\Models\ApprovalPlan;
use App\Models\FlightRequest;
use App\Models\FlightRequestIssuance;
use App\Models\FlightRequestIssuanceDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FlightReportTargetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_target_counts_days_from_full_approval_to_issued_date(): void
    {
        $detail = FlightRequestIssuanceDetail::query()
            ->with([
                'issuance.businessPartner',
                'issuance.flightRequests.details',
                'issuance.flightRequests.followers.employee',
                'issuance.flightRequests.approvalPlans',
                'employee.activeAdministration.project',
                'flightRequestDetail.flightRequest.details',
                'flightRequestDetail.flightRequest.approvalPlans',
            ])
            ->whereHas('issuance')
            ->first();
        $this->assertNotNull($detail);

        $fr = $detail->flightRequestDetail?->flightRequest
            ?? $detail->issuance->flightRequests->firstWhere('employee_id', $detail->employee_id)
            ?? $detail->issuance->flightRequests->first();
        $this->assertNotNull($fr);

        $fr->forceFill([
            'requested_at' => '2026-10-06 08:00:00',
            'approved_at' => '2026-10-20 09:00:00',
        ])->save();
        ApprovalPlan::query()
            ->where('document_id', $fr->id)
            ->where('document_type', 'flight_request')
            ->update(['acted_at' => '2026-10-20 09:00:00', 'updated_at' => '2026-10-20 09:00:00']);
        $detail->issuance->forceFill(['issued_date' => '2026-10-29'])->save();
        $detail->unsetRelation('issuance');
        $detail->unsetRelation('flightRequestDetail');
        $detail->load([
            'issuance.businessPartner',
            'issuance.flightRequests.details',
            'issuance.flightRequests.followers.employee',
            'issuance.flightRequests.approvalPlans',
            'employee.activeAdministration.project',
            'flightRequestDetail.flightRequest.details',
            'flightRequestDetail.flightRequest.approvalPlans',
        ]);

        $controller = app(FlightReportController::class);
        $method = new \ReflectionMethod($controller, 'buildReportRows');
        $method->setAccessible(true);
        $rows = $method->invoke($controller, collect([$detail]));

        $this->assertSame('20/10/2026', $rows[0]['tanggal_fr_masuk']);
        $this->assertSame('29/10/2026', $rows[0]['tanggal_issued']);
        $this->assertSame(9, $rows[0]['target']);
    }

    public function test_shared_lg_uses_each_frf_full_approval_date(): void
    {
        $issuance = FlightRequestIssuance::query()
            ->where('issued_number', 'FR0006/ARKA/LG/II/2026')
            ->first();
        $this->assertNotNull($issuance);

        $frs = $issuance->flightRequests()->orderBy('requested_at')->get();
        $this->assertCount(2, $frs);

        $early = $frs[0];
        $late = $frs[1];
        $early->forceFill([
            'requested_at' => '2026-11-25 08:00:00',
            'approved_at' => '2026-11-25 10:00:00',
        ])->save();
        $late->forceFill([
            'requested_at' => '2026-11-25 09:00:00',
            'approved_at' => '2026-12-28 16:00:00',
        ])->save();
        ApprovalPlan::query()
            ->where('document_id', $early->id)
            ->where('document_type', 'flight_request')
            ->update(['acted_at' => '2026-11-25 10:00:00', 'updated_at' => '2026-11-25 10:00:00']);
        ApprovalPlan::query()
            ->where('document_id', $late->id)
            ->where('document_type', 'flight_request')
            ->update(['acted_at' => '2026-12-28 16:00:00', 'updated_at' => '2026-12-28 16:00:00']);

        $this->actingAs(User::findOrFail(1));
        $response = $this->getJson(route('flight.reports.flight-management.data', [
            'draw' => 1,
            'issued_number' => 'FR0006/ARKA/LG/II/2026',
            'length' => 10,
        ]))->assertOk();

        $rows = collect($response->json('data'));
        $this->assertCount(2, $rows);

        $earlyRow = $rows->firstWhere('nama', $early->employee_name);
        $lateRow = $rows->firstWhere('nama', $late->employee_name);
        $this->assertNotNull($earlyRow);
        $this->assertNotNull($lateRow);
        $this->assertSame('25/11/2026', $earlyRow['tanggal_fr_masuk']);
        $this->assertSame('28/12/2026', $lateRow['tanggal_fr_masuk']);
    }
}
