<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Support\UserProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Facades\Excel;

class VehicleReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:vehicle-assignments.show')->only(['index', 'foa', 'foaData', 'exportFoa']);
    }

    public function index()
    {
        return view('vehicle-reports.index', [
            'title' => 'Vehicle Reports',
            'subtitle' => 'Vehicle Management Analytics & Reports',
        ]);
    }

    public function foa(Request $request)
    {
        return view('vehicle-reports.foa', [
            'title' => 'FOA Report',
            'projects' => UserProject::projectsForSelect(),
            'vehicles' => Vehicle::orderBy('kode')->get(['id', 'kode', 'license_plate']),
            'filters' => $request->only(['project_id', 'vehicle_id', 'status', 'date_from', 'date_to']),
        ]);
    }

    public function foaData(Request $request)
    {
        if (! $this->hasFilters($request)) {
            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        $query = $this->baseQuery();
        $this->applyFilters($query, $request);
        $filtered = (clone $query)->count();
        $start = (int) $request->input('start', 0);
        $length = min(max((int) $request->input('length', 10), 1), 500);
        $rows = $query->skip($start)->take($length)->get();

        $data = [];
        foreach ($rows as $i => $row) {
            $km = $row->tripKm();
            $data[] = [
                'DT_RowIndex' => $start + $i + 1,
                'form_number' => display_text($row->form_number),
                'date_fmt' => optional($row->assignment_date)->format('d M Y') ?? '—',
                'project_label' => display_text($row->projectLabel()),
                'driver_name' => display_text($row->driver_name),
                'vehicle_label' => display_text($row->vehicle_kode.' — '.$row->license_plate),
                'origin' => display_text($row->origin_destination),
                'destinations' => display_text($row->destinationSummary()),
                'km_start' => $km['start'] ?? '—',
                'km_end' => $km['end'] ?? '—',
                'km_distance' => $km['distance'] ?? '—',
                'status_badge' => '<span class="badge badge-'.$row->statusBadgeClass().'">'.e($row->statusLabel()).'</span>',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $filtered,
            'recordsFiltered' => $filtered,
            'data' => $data,
        ]);
    }

    public function exportFoa(Request $request)
    {
        if (! $this->hasFilters($request)) {
            return redirect()->route('vehicle-reports.foa')
                ->with('toast_error', 'Please apply at least one filter before exporting.');
        }

        $query = $this->baseQuery();
        $this->applyFilters($query, $request);
        $rows = $query->limit(5000)->get();

        $export = $rows->values()->map(function (VehicleAssignment $row, int $idx) {
            $km = $row->tripKm();

            return [
                'No' => $idx + 1,
                'FOA No' => $row->form_number,
                'Date' => optional($row->assignment_date)->format('Y-m-d') ?? '—',
                'Project' => $row->projectLabel(),
                'Driver' => $row->driver_name ?: '—',
                'Vehicle' => trim($row->vehicle_kode.' — '.$row->license_plate, ' —'),
                'Origin' => $row->origin_destination ?: '—',
                'Destinations' => $row->destinationSummary(),
                'KM Start' => $km['start'] ?? '—',
                'KM End' => $km['end'] ?? '—',
                'Distance' => $km['distance'] ?? '—',
                'Status' => $row->statusLabel(),
            ];
        });

        return Excel::download(new class($export) implements FromCollection, WithHeadings, WithStrictNullComparison
        {
            public function __construct(private $data) {}

            public function collection()
            {
                return $this->data;
            }

            public function headings(): array
            {
                return ['No', 'FOA No', 'Date', 'Project', 'Driver', 'Vehicle', 'Origin', 'Destinations', 'KM Start', 'KM End', 'Distance', 'Status'];
            }
        }, 'foa_report.xlsx');
    }

    private function baseQuery(): Builder
    {
        $query = VehicleAssignment::query()
            ->with(['project', 'letterNumber.project', 'stops'])
            ->orderByDesc('assignment_date')
            ->orderByDesc('form_number');

        $query->where(function (Builder $q) {
            $q->whereHas('letterNumber', function (Builder $letter) {
                UserProject::scopeToAssignedProjects($letter, 'project_id');
            })->orWhere(function (Builder $fallback) {
                $fallback->whereNull('letter_number_id');
                UserProject::scopeToAssignedProjects($fallback, 'project_id');
            });
        });

        return $query;
    }

    private function hasFilters(Request $request): bool
    {
        return $request->filled('project_id')
            || $request->filled('vehicle_id')
            || $request->filled('status')
            || $request->filled('date_from')
            || $request->filled('date_to');
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('project_id') && $request->project_id !== 'all') {
            $projectId = (int) $request->project_id;
            $query->where(function (Builder $q) use ($projectId) {
                $q->whereHas('letterNumber', fn (Builder $letter) => $letter->where('project_id', $projectId))
                    ->orWhere(function (Builder $fallback) use ($projectId) {
                        $fallback->whereNull('letter_number_id')->where('project_id', $projectId);
                    });
            });
        }
        if ($request->filled('vehicle_id') && $request->vehicle_id !== 'all') {
            $query->where('vehicle_id', $request->vehicle_id);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('assignment_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('assignment_date', '<=', $request->date_to);
        }
    }
}
