<?php

namespace Tests\Feature;

use App\Models\FlightRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FlightRequestApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_flight_request_and_issuance_api_cover_list_create_show_and_delete(): void
    {
        $headers = $this->apiHeaders();

        $this->getJson('/api/v1/flight-requests/meta', $headers)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['statuses', 'request_types', 'segment_types']]);

        $this->getJson('/api/v1/flight-requests?per_page=5', $headers)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'total']]);

        $this->getJson('/api/v1/flight-issuances?per_page=5', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/flight-issuances/eligible-flight-requests', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $userId = User::query()->value('id');
        $this->assertNotNull($userId);

        $create = $this->postJson('/api/v1/flight-requests', [
            'request_type' => 'standalone',
            'employee_name' => 'API Test Passenger',
            'nik' => 'API-TEST-001',
            'purpose_of_travel' => 'API coverage for FRF',
            'requested_by' => $userId,
            'submit_action' => 'draft',
            'details' => [[
                'segment_type' => 'departure',
                'flight_date' => now()->addDays(10)->toDateString(),
                'departure_city' => 'BPN',
                'arrival_city' => 'CGK',
                'airline' => 'GA',
                'flight_time' => '08:00',
            ]],
        ], $headers);

        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', FlightRequest::STATUS_DRAFT)
            ->assertJsonPath('data.details.0.departure_city', 'BPN');

        $id = $create->json('data.id');
        $this->assertNotEmpty($id);

        $this->getJson('/api/v1/flight-requests/'.$id, $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.capabilities.can_submit', true)
            ->assertJsonStructure(['data' => ['details', 'followers', 'approval_plans', 'issuances', 'capabilities']]);

        $this->deleteJson('/api/v1/flight-requests/'.$id, [], $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(FlightRequest::find($id));
    }

    public function test_flight_search_returns_frf_and_lg_by_nik_or_booking_code(): void
    {
        $headers = $this->apiHeaders();

        $this->getJson('/api/v1/flight-search', $headers)
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $byNik = $this->getJson('/api/v1/flight-search?nik=11829', $headers);
        $byNik->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [['frf' => ['form_number', 'nik', 'flights'], 'lg']],
                'meta' => ['frf_count', 'lg_count'],
            ])
            ->assertJsonMissingPath('data.0.frf.approval_plans');
        $this->assertGreaterThan(0, $byNik->json('meta.frf_count'));
        $this->assertSame('11829', $byNik->json('data.0.frf.nik'));

        $byBooking = $this->getJson('/api/v1/flight-search?booking_code=HDTYEG', $headers);
        $byBooking->assertOk()->assertJsonPath('success', true);
        $this->assertGreaterThan(0, $byBooking->json('meta.lg_count'));
        $this->assertGreaterThan(0, $byBooking->json('meta.frf_count'));
        $this->assertNotEmpty($byBooking->json('data.0.lg.0.issued_number'));
        $this->assertNotEmpty($byBooking->json('data.0.frf.form_number'));
        $this->assertContains('HDTYEG', array_column($byBooking->json('data.0.lg.0.tickets'), 'booking_code'));
        $byBooking->assertJsonStructure(['data' => [['lg' => [[
            'total_company_amount',
            'total_advance_amount',
            'tickets' => [['company_amount', 'advance_amount']],
        ]]]]]);

        $this->getJson('/api/v1/flight-requests?booking_code=HDTYEG', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/flight-issuances?booking_code=HDTYEG', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/flight-issuances?nik=11829', $headers)
            ->assertOk()
            ->assertJsonPath('success', true);

        $issuanceId = $byBooking->json('data.0.lg.0.id');
        $issuedNumber = $byBooking->json('data.0.lg.0.issued_number');
        $this->assertNotEmpty($issuanceId);

        $this->putJson('/api/v1/flight-issuances/'.$issuanceId.'/invoice', [
            'invoice_number' => 'INV-TEST-001',
            'invoice_date' => '2026-12-20',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.has_invoice', true)
            ->assertJsonPath('data.invoice_number', 'INV-TEST-001');

        $this->getJson('/api/v1/flight-search?booking_code=HDTYEG', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.lg.0.has_invoice', true)
            ->assertJsonPath('data.0.lg.0.invoice_number', 'INV-TEST-001');

        $this->getJson('/api/v1/flight-issuances?has_invoice=1&issued_number='.urlencode($issuedNumber), $headers)
            ->assertOk()
            ->assertJsonPath('data.0.has_invoice', true);

        $this->putJson('/api/v1/flight-issuances/invoice', [
            'issued_number' => $issuedNumber,
            'invoice_number' => null,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.has_invoice', false)
            ->assertJsonPath('data.invoice_number', null);
    }

    public function test_flight_api_rejects_missing_api_key(): void
    {
        if (! config('services.api.require_key', true)) {
            $this->markTestSkipped('API key is not required in this environment.');
        }

        $this->getJson('/api/v1/flight-requests')
            ->assertUnauthorized();
    }

    /**
     * @return array<string, string>
     */
    private function apiHeaders(): array
    {
        $key = config('services.api.key');

        return array_filter([
            'Accept' => 'application/json',
            'X-API-Key' => is_string($key) ? $key : null,
        ]);
    }
}
