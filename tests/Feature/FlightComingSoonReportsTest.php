<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FlightComingSoonReportsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_new_flight_reports_require_a_filter_and_return_rows_when_filtered(): void
    {
        $this->actingAs(User::findOrFail(1));

        $this->get(route('flight.reports.index'))->assertOk()->assertSee('View Report', false);
        $this->get(route('flight.reports.fr-status'))->assertOk();
        $this->get(route('flight.reports.vendor-summary'))->assertOk();
        $this->get(route('flight.reports.site-usage'))->assertOk();

        $this->getJson(route('flight.reports.fr-status.data', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('data', []);

        $fr = $this->getJson(route('flight.reports.fr-status.data', [
            'draw' => 1,
            'status' => 'all',
            'length' => 10,
        ]))->assertOk();
        $this->assertNotEmpty($fr->json('data'));
        $this->assertArrayHasKey('form_number', $fr->json('data.0'));
        $this->assertArrayHasKey('approval', $fr->json('data.0'));

        $vendor = $this->getJson(route('flight.reports.vendor-summary.data', [
            'draw' => 1,
            'business_partner_id' => 'all',
            'length' => 10,
        ]))->assertOk();
        $this->assertNotEmpty($vendor->json('data'));
        $this->assertArrayHasKey('lg_count', $vendor->json('data.0'));
        $this->assertArrayHasKey('total', $vendor->json('data.0'));

        $site = $this->getJson(route('flight.reports.site-usage.data', [
            'draw' => 1,
            'project_id' => 'all',
            'length' => 10,
        ]))->assertOk();
        $this->assertNotEmpty($site->json('data'));
        $this->assertArrayHasKey('top_route', $site->json('data.0'));
        $this->assertNotSame('-', $site->json('data.0.top_route'));
        $this->assertArrayHasKey('trend', $site->json('data.0'));

        $this->get(route('flight.reports.fr-status.export'))
            ->assertRedirect(route('flight.reports.fr-status'));

        $this->get(route('flight.reports.fr-status.export', ['status' => 'all']))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->get(route('flight.reports.vendor-summary.export', ['business_partner_id' => 'all']))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->get(route('flight.reports.site-usage.export', ['project_id' => 'all']))
            ->assertOk()
            ->assertHeader('content-disposition');
    }
}
