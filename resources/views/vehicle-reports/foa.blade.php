@extends('layouts.main')

@section('title', $title ?? 'FOA Report')

@section('styles')
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endsection

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="m-0 font-weight-bold">
                        <i class="fas fa-car text-warning mr-2"></i>
                        {{ $title }}
                    </h1>
                    <nav aria-label="breadcrumb" class="mt-1">
                        <ol class="breadcrumb mb-0 py-0 bg-transparent small">
                            <li class="breadcrumb-item"><a href="{{ route('vehicle-reports.index') }}">Reports</a></li>
                            <li class="breadcrumb-item active">FOA</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-auto">
                    <a href="{{ route('vehicle-reports.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Reports
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-outline card-warning shadow-sm mb-4">
                <div class="card-header py-3 bg-white border-bottom">
                    <h5 class="card-title mb-0 text-dark">
                        <i class="fas fa-filter text-warning mr-2"></i>Filter Options
                    </h5>
                </div>
                <div class="card-body">
                    @php
                        $projectChoice = isset($filters['project_id']) && (string) $filters['project_id'] !== '' ? (string) $filters['project_id'] : null;
                        $vehicleChoice = isset($filters['vehicle_id']) && (string) $filters['vehicle_id'] !== '' ? (string) $filters['vehicle_id'] : null;
                        $statusChoice = isset($filters['status']) && (string) $filters['status'] !== '' ? (string) $filters['status'] : null;
                    @endphp
                    <form id="filterForm" onsubmit="return false">
                        <div class="row align-items-end">
                            <div class="col-md-4 form-group mb-lg-0">
                                <label class="small font-weight-bold text-muted">Project</label>
                                <select class="form-control select2bs4" id="project_id" style="width: 100%;">
                                    <option value="" {{ $projectChoice === null ? 'selected' : '' }}>Select project</option>
                                    <option value="all" {{ $projectChoice === 'all' ? 'selected' : '' }}>All projects</option>
                                    @foreach ($projects as $p)
                                        <option value="{{ $p->id }}" {{ $projectChoice !== null && $projectChoice !== 'all' && (string) $p->id === $projectChoice ? 'selected' : '' }}>
                                            {{ $p->project_code }} - {{ $p->project_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group mb-lg-0">
                                <label class="small font-weight-bold text-muted">Vehicle</label>
                                <select class="form-control select2bs4" id="vehicle_id" style="width: 100%;">
                                    <option value="" {{ $vehicleChoice === null ? 'selected' : '' }}>Select vehicle</option>
                                    <option value="all" {{ $vehicleChoice === 'all' ? 'selected' : '' }}>All vehicles</option>
                                    @foreach ($vehicles as $v)
                                        <option value="{{ $v->id }}" {{ $vehicleChoice !== null && $vehicleChoice !== 'all' && (string) $v->id === $vehicleChoice ? 'selected' : '' }}>
                                            {{ $v->kode }} — {{ $v->license_plate }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group mb-lg-0">
                                <label class="small font-weight-bold text-muted">Status</label>
                                <select class="form-control select2bs4" id="status" style="width: 100%;">
                                    <option value="" {{ $statusChoice === null ? 'selected' : '' }}>Select status</option>
                                    <option value="all" {{ $statusChoice === 'all' ? 'selected' : '' }}>All status</option>
                                    @foreach (['draft' => 'Draft', 'issued' => 'Issued', 'in_progress' => 'In Progress', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)
                                        <option value="{{ $value }}" {{ $statusChoice === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group mb-lg-0">
                                <label class="small font-weight-bold text-muted">From</label>
                                <input type="date" class="form-control" id="date_from" value="{{ $filters['date_from'] ?? '' }}">
                            </div>
                            <div class="col-md-4 form-group mb-lg-0">
                                <label class="small font-weight-bold text-muted">To</label>
                                <input type="date" class="form-control" id="date_to" value="{{ $filters['date_to'] ?? '' }}">
                            </div>
                        </div>
                        <div class="row mt-3 pt-3 border-top">
                            <div class="col-12 d-flex flex-wrap align-items-center">
                                <button type="button" id="btn-show-data" class="btn btn-warning mr-2 mb-1">
                                    <i class="fas fa-search mr-1"></i> Tampilkan data
                                </button>
                                <a href="{{ route('vehicle-reports.foa') }}" class="btn btn-outline-secondary mb-1 mr-2">
                                    <i class="fas fa-undo mr-1"></i> Reset
                                </a>
                                <a href="#" id="btn-export-excel" class="btn btn-success btn-sm mb-1">
                                    <i class="fas fa-file-excel mr-1"></i> Export to Excel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="foa-report-table" class="table table-bordered table-striped" width="100%">
                            <thead>
                                <tr>
                                    <th class="text-center" width="5%">No</th>
                                    <th>FOA No</th>
                                    <th>Date</th>
                                    <th>Project</th>
                                    <th>Driver</th>
                                    <th>Vehicle</th>
                                    <th>Origin</th>
                                    <th>Destinations</th>
                                    <th>KM Start</th>
                                    <th>KM End</th>
                                    <th>Distance</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $(function() {
            $('.select2bs4').select2({ theme: 'bootstrap4', width: '100%' });

            function filterParams() {
                return {
                    project_id: $('#project_id').val(),
                    vehicle_id: $('#vehicle_id').val(),
                    status: $('#status').val(),
                    date_from: $('#date_from').val(),
                    date_to: $('#date_to').val()
                };
            }

            function hasFilter() {
                var p = filterParams();
                return p.project_id || p.vehicle_id || p.status || p.date_from || p.date_to;
            }

            var table = $('#foa-report-table').DataTable({
                scrollX: true,
                processing: true,
                serverSide: true,
                searching: false,
                deferLoading: 0,
                dom: 'rtip',
                ajax: {
                    url: "{{ route('vehicle-reports.foa.data') }}",
                    data: function(d) {
                        Object.assign(d, filterParams());
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'form_number' },
                    { data: 'date_fmt' },
                    { data: 'project_label' },
                    { data: 'driver_name' },
                    { data: 'vehicle_label', orderable: false },
                    { data: 'origin', orderable: false },
                    { data: 'destinations', orderable: false },
                    { data: 'km_start', orderable: false, className: 'text-center' },
                    { data: 'km_end', orderable: false, className: 'text-center' },
                    { data: 'km_distance', orderable: false, className: 'text-center' },
                    { data: 'status_badge', orderable: false, className: 'text-center' }
                ],
                order: [[2, 'desc']]
            });

            $('#btn-show-data').on('click', function() {
                if (!hasFilter()) {
                    alert('Pilih minimal satu filter.');
                    return;
                }
                table.ajax.reload();
            });

            $('#btn-export-excel').on('click', function(e) {
                e.preventDefault();
                if (!hasFilter()) {
                    alert('Pilih minimal satu filter sebelum export.');
                    return;
                }
                window.location = "{{ route('vehicle-reports.foa.export') }}?" + $.param(filterParams());
            });
        });
    </script>
@endsection
