<?php

namespace App\Http\Controllers;

use App\Models\BusinessPartner;
use App\Models\FlightRequest;
use App\Models\FlightRequestIssuance;
use App\Models\FlightRequestIssuanceDetail;
use App\Models\Project;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class FlightReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:flight-issuances.show');
    }

    /**
     * Reports index - daftar report flight management (referensi: leave.reports.index)
     */
    public function index()
    {
        return view('flight-reports.index', [
            'title' => 'Flight Reports',
            'subtitle' => 'Flight Management Analytics & Reports',
        ]);
    }

    /**
     * Flight Management Report - halaman report, data dimuat via DataTables (server-side) setelah filter
     * Referensi: leave.reports.monitoring - data tidak dimuat di awal, hanya setelah filter
     */
    public function flightManagement(Request $request)
    {
        $title = 'Report Flight Management';
        $businessPartners = BusinessPartner::active()->get();
        $filters = $request->only(['issued_number', 'business_partner_id', 'date_from', 'date_to']);

        return view('flight-reports.flight-management', compact('title', 'businessPartners', 'filters'));
    }

    /**
     * Data untuk DataTables server-side Report Flight Management.
     * Mengembalikan kosong jika tidak ada filter (sama seperti leave report).
     */
    public function flightManagementData(Request $request)
    {
        $hasFilter = $request->filled('date_from') || $request->filled('date_to')
            || $request->filled('business_partner_id') || $request->filled('issued_number');

        if (! $hasFilter) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        $query = $this->flightManagementDetailsQuery($request);
        $filteredRecords = $query->count();

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);
        $length = min(max($length, 1), 500);

        $details = $query->skip($start)->take($length)->get();
        $rows = $this->buildReportRows($details, $start);

        $data = array_map(function ($row) {
            return [
                'DT_RowIndex' => $row['no'],
                'nama' => $row['nama'],
                'nik' => $row['nik'],
                'site' => $row['site'],
                'rute' => $row['rute'],
                'kode_booking' => $row['kode_booking'],
                'flight_segment' => $row['flight_segment'],
                'flight_date' => $row['flight_date'],
                'advance_display' => $row['advance_display'],
                'company_amount' => $row['company_amount'],
                'tanggal_fr_masuk' => $row['tanggal_fr_masuk'],
                'tanggal_issued' => $row['tanggal_issued'],
                'target' => $row['target'],
                'no_lg' => $row['no_lg'],
                'vendor' => $row['vendor'],
                'harga' => $row['harga'],
                'service_charge' => $row['service_charge'],
                'jumlah' => $row['jumlah'],
            ];
        }, $rows);

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $filteredRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
        ]);
    }

    /**
     * Export Flight Management report to Excel (same filters as report; requires at least one filter).
     */
    public function exportFlightManagement(Request $request)
    {
        $hasFilter = $request->filled('date_from') || $request->filled('date_to')
            || $request->filled('business_partner_id') || $request->filled('issued_number');

        if (! $hasFilter) {
            return redirect()->route('flight.reports.flight-management')
                ->with('toast_error', 'Please apply at least one filter before exporting.');
        }

        $details = $this->flightManagementDetailsQuery($request)->get();
        $rows = $this->buildReportRows($details, 0);

        $exportData = collect($rows)->map(function ($row) {
            return [
                'No' => $row['no'],
                'Name' => $row['nama'],
                'NIK' => $row['nik'],
                'Site' => $row['site'],
                'Route' => $row['rute'],
                'Booking Code' => $row['kode_booking'],
                'Flight Segment' => $row['flight_segment'],
                'Flight Date' => $row['flight_date'],
                '151 (Advance)' => $row['advance_display'] !== '-' ? 'Rp '.$row['advance_display'] : '-',
                '622 (Company)' => $row['company_amount'] !== '-' ? 'Rp '.$row['company_amount'] : '-',
                'FR Approved Date' => $row['tanggal_fr_masuk'],
                'Issued Date' => $row['tanggal_issued'],
                'Target' => $row['target'],
                'No. LG' => $row['no_lg'],
                'Vendor' => $row['vendor'],
                'Price' => 'Rp '.$row['harga'],
                'Service Charge' => $row['service_charge'] !== '-' ? 'Rp '.$row['service_charge'] : '-',
                'Total' => 'Rp '.$row['jumlah'],
            ];
        });

        return Excel::download(new class($exportData) implements FromCollection, WithHeadings
        {
            private $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function collection()
            {
                return $this->data;
            }

            public function headings(): array
            {
                return [
                    'No', 'Name', 'NIK', 'Site', 'Route', 'Booking Code', 'Flight Segment', 'Flight Date',
                    '151 (Advance)', '622 (Company)', 'FR Approved Date', 'Issued Date', 'Target',
                    'No. LG', 'Vendor', 'Price', 'Service Charge', 'Total',
                ];
            }
        }, 'flight_management_report.xlsx');
    }

    private function flightManagementDetailsQuery(Request $request)
    {
        $query = FlightRequestIssuanceDetail::query()
            ->with([
                'issuance.businessPartner',
                'issuance.flightRequests.details',
                'issuance.flightRequests.followers.employee',
                'issuance.flightRequests.approvalPlans',
                'employee.activeAdministration.project',
                'flightRequestDetail.flightRequest.details',
                'flightRequestDetail.flightRequest.followers.employee',
                'flightRequestDetail.flightRequest.approvalPlans',
            ])
            ->join('flight_request_issuances', 'flight_request_issuance_details.flight_request_issuance_id', '=', 'flight_request_issuances.id')
            ->orderBy('flight_request_issuances.issued_number', 'asc')
            ->orderBy('flight_request_issuance_details.ticket_order', 'asc')
            ->select('flight_request_issuance_details.*');

        if ($request->filled('date_from')) {
            $query->where('flight_request_issuances.issued_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('flight_request_issuances.issued_date', '<=', $request->date_to);
        }
        if ($request->filled('business_partner_id') && $request->business_partner_id !== 'all') {
            $query->where('flight_request_issuances.business_partner_id', $request->business_partner_id);
        }
        if ($request->filled('issued_number')) {
            $query->where('flight_request_issuances.issued_number', 'like', '%'.$request->issued_number.'%');
        }

        return $query;
    }

    private function buildReportRows($details, int $startIndex = 0): array
    {
        $rows = [];
        $index = 0;
        foreach ($details as $detail) {
            $index++;
            $no = $startIndex + $index;
            $issuance = $detail->issuance;
            $fr = $this->flightRequestForTicket($detail);
            $fallbackSegments = $fr ? $fr->details : collect();
            $segment = $detail->resolveFlightSegment($fallbackSegments);

            $rute = '-';
            $flightSegmentLabel = '-';
            $flightDateDisplay = '-';
            if ($segment) {
                $rute = trim(($segment->departure_city ?? '').' '.($segment->arrival_city ?? '')) ?: '-';
                $flightSegmentLabel = $segment->typeLabel();
                $flightDateDisplay = $segment->flight_date ? $segment->flight_date->format('j-M-y') : '-';
            }

            // Target starts when this ticket's own FRF is fully approved.
            $frReadyAt = $this->frFullyApprovedAt($fr);
            $tanggalFrMasuk = $frReadyAt ? $frReadyAt->format('d/m/Y') : '-';
            $tanggalIssued = $issuance->issued_date ? $issuance->issued_date->format('d/m/Y') : '-';

            $target = '-';
            if ($issuance->issued_date && $frReadyAt) {
                $target = (int) $frReadyAt->copy()->startOfDay()->diffInDays($issuance->issued_date->copy()->startOfDay(), false);
            }

            $companyAmount = $detail->company_amount !== null && $detail->company_amount !== '' ? (float) $detail->company_amount : null;
            $advanceAmount = $detail->advance_amount !== null && $detail->advance_amount !== '' ? (float) $detail->advance_amount : null;
            $ticketPrice = $detail->ticket_price !== null ? (float) $detail->ticket_price : 0;
            $serviceCharge = $detail->service_charge !== null ? (float) $detail->service_charge : 0;
            $jumlah = $ticketPrice + $serviceCharge;

            $hasCompany = $companyAmount !== null && $companyAmount != 0;
            $companyFormatted = $hasCompany ? number_format($companyAmount, 0, ',', '.') : '-';
            $hasAdvance = $advanceAmount !== null && $advanceAmount != 0;
            $advanceFormatted = $hasAdvance ? number_format($advanceAmount, 0, ',', '.') : '-';

            $hargaFormatted = number_format($ticketPrice, 0, ',', '.');
            $serviceChargeFormatted = $serviceCharge > 0 ? number_format($serviceCharge, 0, ',', '.') : '-';
            $jumlahFormatted = number_format($jumlah, 0, ',', '.');

            // NIK dan Site dari employee (administration active); jika penumpang manual isi '-'
            $nik = '-';
            $site = '-';
            if ($detail->employee_id && $detail->employee) {
                $admin = $detail->employee->activeAdministration;
                $nik = $admin && $admin->nik !== null && $admin->nik !== '' ? $admin->nik : '-';
                $site = $admin && $admin->project
                    ? ($admin->project->project_code ?? '-')
                    : '-';
            }

            $rows[] = [
                'no' => $no,
                'nama' => $detail->resolved_passenger_name ?? '-',
                'nik' => $nik,
                'site' => $site,
                'rute' => $rute,
                'kode_booking' => $detail->booking_code ?? '-',
                'flight_segment' => $flightSegmentLabel,
                'flight_date' => $flightDateDisplay,
                'company_amount' => $companyFormatted,
                'advance_display' => $advanceFormatted,
                'tanggal_fr_masuk' => $tanggalFrMasuk,
                'tanggal_issued' => $tanggalIssued,
                'target' => $target,
                'no_lg' => $issuance->issued_number ?? '-',
                'vendor' => $issuance->businessPartner->bp_name ?? '-',
                'harga' => $hargaFormatted,
                'service_charge' => $serviceChargeFormatted,
                'jumlah' => $jumlahFormatted,
            ];
        }

        return $rows;
    }

    private function flightRequestForTicket(FlightRequestIssuanceDetail $detail): ?FlightRequest
    {
        $linked = $detail->flightRequestDetail?->flightRequest;
        if ($linked) {
            return $linked;
        }

        $candidates = $detail->issuance?->flightRequests ?? collect();
        if ($candidates->isEmpty()) {
            return null;
        }

        if ($detail->employee_id) {
            $byEmployee = $candidates->filter(function (FlightRequest $fr) use ($detail) {
                return $fr->employee_id === $detail->employee_id
                    || $fr->followers->contains(fn ($follower) => $follower->employee_id === $detail->employee_id);
            })->values();
            if ($byEmployee->count() === 1) {
                return $byEmployee->first();
            }
        }

        $passenger = mb_strtolower(trim((string) ($detail->resolved_passenger_name ?? '')));
        if ($passenger !== '') {
            $byName = $candidates->filter(function (FlightRequest $fr) use ($passenger) {
                if (mb_strtolower(trim((string) $fr->employee_name)) === $passenger) {
                    return true;
                }

                return $fr->followers->contains(function ($follower) use ($passenger) {
                    $names = [
                        $follower->follower_name,
                        $follower->employee?->fullname,
                    ];

                    foreach ($names as $name) {
                        if ($name && mb_strtolower(trim((string) $name)) === $passenger) {
                            return true;
                        }
                    }

                    return false;
                });
            })->values();
            if ($byName->count() === 1) {
                return $byName->first();
            }
        }

        return $candidates->count() === 1 ? $candidates->first() : null;
    }

    private function frFullyApprovedAt(?FlightRequest $fr): ?\Illuminate\Support\Carbon
    {
        if (! $fr) {
            return null;
        }

        $plans = $fr->approvalPlans;
        if ($plans->isNotEmpty() && $plans->every(fn ($plan) => (int) $plan->status === 1)) {
            $lastDecision = $plans
                ->map(fn ($plan) => $plan->decisionAt())
                ->filter()
                ->sortBy(fn ($at) => $at->getTimestamp())
                ->last();
            if ($lastDecision) {
                return $lastDecision;
            }
        }

        return $fr->approved_at;
    }

    public function frStatus(Request $request)
    {
        return view('flight-reports.fr-status', [
            'title' => 'FR Status Monitoring',
            'projects' => Project::active()->orderBy('project_name')->get(),
            'statuses' => FlightRequest::getStatusOptions(),
            'filters' => $request->only(['status', 'project_id', 'date_from', 'date_to']),
        ]);
    }

    public function frStatusData(Request $request)
    {
        if (! $this->hasAnyFilter($request, ['status', 'project_id', 'date_from', 'date_to'])) {
            return $this->emptyTable($request);
        }

        $query = $this->frStatusQuery($request);
        $total = $query->count();
        $start = (int) $request->input('start', 0);
        $length = min(max((int) $request->input('length', 10), 1), 500);
        $rows = $query->skip($start)->take($length)->get()
            ->values()
            ->map(fn (FlightRequest $fr, int $i) => $this->frStatusRow($fr, $start + $i + 1));

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $rows,
        ]);
    }

    public function exportFrStatus(Request $request)
    {
        if (! $this->hasAnyFilter($request, ['status', 'project_id', 'date_from', 'date_to'])) {
            return redirect()->route('flight.reports.fr-status')->with('toast_error', 'Please apply at least one filter before exporting.');
        }

        $rows = $this->frStatusQuery($request)->get()->values()->map(function (FlightRequest $fr, int $i) {
            $row = $this->frStatusRow($fr, $i + 1);

            return [
                'No' => $row['no'],
                'Form Number' => $row['form_number'],
                'Employee' => $row['employee'],
                'NIK' => $row['nik'],
                'Project' => $row['project'],
                'Type' => $row['type'],
                'Status' => $row['status_label'],
                'Requested' => $row['requested'],
                'Approved' => $row['approved'],
                'Approval' => $row['approval'],
                'Pending Approver' => $row['pending_approver'],
            ];
        });

        return $this->excel($rows, ['No', 'Form Number', 'Employee', 'NIK', 'Project', 'Type', 'Status', 'Requested', 'Approved', 'Approval', 'Pending Approver'], 'fr_status_report.xlsx');
    }

    public function vendorSummary(Request $request)
    {
        return view('flight-reports.vendor-summary', [
            'title' => 'LG Summary by Vendor / Period',
            'businessPartners' => BusinessPartner::active()->get(),
            'filters' => $request->only(['business_partner_id', 'date_from', 'date_to']),
        ]);
    }

    public function vendorSummaryData(Request $request)
    {
        return $this->groupedTable($request, $this->vendorSummaryRows($request), ['business_partner_id', 'date_from', 'date_to']);
    }

    public function exportVendorSummary(Request $request)
    {
        if (! $this->hasAnyFilter($request, ['business_partner_id', 'date_from', 'date_to'])) {
            return redirect()->route('flight.reports.vendor-summary')->with('toast_error', 'Please apply at least one filter before exporting.');
        }

        $rows = collect($this->vendorSummaryRows($request))->map(fn ($row) => [
            'No' => $row['no'],
            'Vendor' => $row['vendor'],
            'LG Count' => $row['lg_count'],
            'Tickets' => $row['tickets'],
            'Company Amount' => $row['company_amount'],
            'Advance Amount' => $row['advance_amount'],
            'Total' => $row['total'],
        ]);

        return $this->excel($rows, ['No', 'Vendor', 'LG Count', 'Tickets', 'Company Amount', 'Advance Amount', 'Total'], 'lg_vendor_summary.xlsx');
    }

    public function siteUsage(Request $request)
    {
        return view('flight-reports.site-usage', [
            'title' => 'Flight by Site / Project',
            'projects' => Project::active()->orderBy('project_name')->get(),
            'filters' => $request->only(['project_id', 'date_from', 'date_to']),
        ]);
    }

    public function siteUsageData(Request $request)
    {
        return $this->groupedTable($request, $this->siteUsageRows($request), ['project_id', 'date_from', 'date_to']);
    }

    public function exportSiteUsage(Request $request)
    {
        if (! $this->hasAnyFilter($request, ['project_id', 'date_from', 'date_to'])) {
            return redirect()->route('flight.reports.site-usage')->with('toast_error', 'Please apply at least one filter before exporting.');
        }

        $rows = collect($this->siteUsageRows($request))->map(fn ($row) => [
            'No' => $row['no'],
            'Site / Project' => $row['site'],
            'Tickets' => $row['tickets'],
            'Passengers' => $row['passengers'],
            'Top Route' => $row['top_route'],
            'Total' => $row['total'],
            'Trend' => $row['trend'],
        ]);

        return $this->excel($rows, ['No', 'Site / Project', 'Tickets', 'Passengers', 'Top Route', 'Total', 'Trend'], 'flight_site_usage.xlsx');
    }

    private function frStatusQuery(Request $request)
    {
        $query = FlightRequest::query()
            ->with(['approvalPlans.approver'])
            ->orderByDesc('requested_at');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('project_id') && $request->project_id !== 'all') {
            $project = Project::find($request->project_id);
            if ($project) {
                $query->where(function ($q) use ($project) {
                    $q->where('project', $project->project_name)
                        ->orWhereHas('administration', fn ($a) => $a->where('project_id', $project->id));
                });
            }
        }
        if ($request->filled('date_from')) {
            $query->whereDate('requested_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('requested_at', '<=', $request->date_to);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function frStatusRow(FlightRequest $fr, int $no): array
    {
        $plans = $fr->approvalPlans->sortBy('approval_order')->values();
        $approved = $plans->where('status', 1)->count();
        $pending = $plans->first(fn ($plan) => (int) $plan->status === 0);

        return [
            'no' => $no,
            'form_number' => $fr->form_number,
            'employee' => $fr->employee_name ?: '-',
            'nik' => $fr->nik ?: '-',
            'project' => $fr->project ?: '-',
            'type' => FlightRequest::getRequestTypeOptions()[$fr->request_type] ?? $fr->request_type,
            'status' => $fr->status,
            'status_label' => FlightRequest::getStatusOptions()[$fr->status] ?? $fr->status,
            'requested' => $fr->requested_at?->format('d/m/Y') ?? '-',
            'approved' => $fr->approved_at?->format('d/m/Y') ?? '-',
            'approval' => $plans->isEmpty() ? '-' : $approved.'/'.$plans->count(),
            'pending_approver' => $pending?->approver?->name ?? '-',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function vendorSummaryRows(Request $request): array
    {
        if (! $this->hasAnyFilter($request, ['business_partner_id', 'date_from', 'date_to'])) {
            return [];
        }

        $query = FlightRequestIssuance::query()->with(['businessPartner', 'issuanceDetails']);
        if ($request->filled('date_from')) {
            $query->whereDate('issued_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('issued_date', '<=', $request->date_to);
        }
        if ($request->filled('business_partner_id') && $request->business_partner_id !== 'all') {
            $query->where('business_partner_id', $request->business_partner_id);
        }

        return $query->get()
            ->groupBy(fn (FlightRequestIssuance $lg) => $lg->business_partner_id ?: 'none')
            ->values()
            ->map(function ($group, int $i) {
                $tickets = $group->flatMap->issuanceDetails;

                return [
                    'no' => $i + 1,
                    'vendor' => $group->first()->businessPartner?->bp_name ?? '-',
                    'lg_count' => $group->count(),
                    'tickets' => $tickets->count(),
                    'company_amount' => $this->money($tickets->sum('company_amount')),
                    'advance_amount' => $this->money($tickets->sum('advance_amount')),
                    'total' => $this->money($tickets->sum('ticket_price')),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function siteUsageRows(Request $request): array
    {
        if (! $this->hasAnyFilter($request, ['project_id', 'date_from', 'date_to'])) {
            return [];
        }

        $query = FlightRequestIssuanceDetail::query()
            ->with([
                'issuance.flightRequests.details',
                'employee.activeAdministration.project',
                'flightRequestDetail.flightRequest.details',
            ])
            ->whereHas('issuance', function ($q) use ($request) {
                if ($request->filled('date_from')) {
                    $q->whereDate('issued_date', '>=', $request->date_from);
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('issued_date', '<=', $request->date_to);
                }
            });

        $project = $request->filled('project_id') && $request->project_id !== 'all'
            ? Project::find($request->project_id)
            : null;
        $projectsByName = Project::query()->get(['id', 'project_code', 'project_name'])->keyBy('project_name');

        return $query->get()->groupBy(function (FlightRequestIssuanceDetail $detail) use ($projectsByName) {
            return $this->ticketSite($detail, $projectsByName);
        })->filter(function ($group, $site) use ($project) {
            return ! $project || $site === $project->lotDestinationLabel();
        })->values()->map(function ($group, int $i) use ($projectsByName) {
            $routes = $group->map(function (FlightRequestIssuanceDetail $detail) {
                $fallback = $detail->flightRequestDetail?->flightRequest?->details
                    ?: $detail->issuance?->flightRequests->first(fn ($fr) => $fr->details->isNotEmpty())?->details;
                $segment = $detail->resolveFlightSegment($fallback);

                return $segment
                    ? trim(($segment->departure_city ?? '').' → '.($segment->arrival_city ?? ''))
                    : '-';
            })->filter(fn ($route) => $route !== '' && $route !== '→' && $route !== '-');
            $top = $routes->countBy()->sortDesc()->keys()->first() ?? '-';
            $trend = $group->sortBy(fn ($detail) => optional($detail->issuance?->issued_date)->format('Y-m') ?: '9999-99')
                ->groupBy(fn ($detail) => optional($detail->issuance?->issued_date)->format('M Y') ?: '-')
                ->map(fn ($items, $month) => $month.' ('.$items->count().')')
                ->implode(', ');

            return [
                'no' => $i + 1,
                'site' => $group->first() ? $this->ticketSite($group->first(), $projectsByName) : '-',
                'tickets' => $group->count(),
                'passengers' => $group->map(fn ($detail) => $detail->employee_id ?: $detail->passenger_name)->filter()->unique()->count(),
                'top_route' => $top,
                'total' => $this->money($group->sum('ticket_price')),
                'trend' => $trend ?: '-',
            ];
        })->all();
    }

    private function ticketSite(FlightRequestIssuanceDetail $detail, $projectsByName): string
    {
        $project = $detail->employee?->activeAdministration?->project;
        if ($project) {
            return $project->lotDestinationLabel();
        }

        $name = $detail->flightRequestDetail?->flightRequest?->project
            ?: $detail->issuance?->flightRequests->first()?->project;
        $matched = $name ? $projectsByName->get($name) : null;

        return $matched?->lotDestinationLabel() ?: ($name ?: '-');
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $keys
     */
    private function groupedTable(Request $request, array $rows, array $keys)
    {
        if (! $this->hasAnyFilter($request, $keys)) {
            return $this->emptyTable($request);
        }

        $start = (int) $request->input('start', 0);
        $length = min(max((int) $request->input('length', 10), 1), 500);
        $page = array_slice($rows, $start, $length);

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => count($rows),
            'recordsFiltered' => count($rows),
            'data' => $page,
        ]);
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function hasAnyFilter(Request $request, array $keys): bool
    {
        foreach ($keys as $key) {
            if ($request->filled($key)) {
                return true;
            }
        }

        return false;
    }

    private function emptyTable(Request $request)
    {
        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'data' => [],
        ]);
    }

    private function money($value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    private function excel($rows, array $headings, string $filename)
    {
        return Excel::download(new class($rows, $headings) implements FromCollection, WithHeadings
        {
            public function __construct(private $rows, private array $headings) {}

            public function collection()
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headings;
            }
        }, $filename);
    }
}
