@extends('layouts.main')

@section('title', $title)

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="m-0 font-weight-bold"><i class="fas fa-chart-bar text-primary mr-2"></i>{{ $title }}</h1>
                    <ol class="breadcrumb mb-0 py-0 bg-transparent small">
                        <li class="breadcrumb-item"><a href="{{ route('flight.reports.index') }}">Reports</a></li>
                        <li class="breadcrumb-item active">FR Status</li>
                    </ol>
                </div>
                <div class="col-auto">
                    <a href="{{ route('flight.reports.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to Reports</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header py-3 bg-white"><h5 class="card-title mb-0"><i class="fas fa-filter text-primary mr-2"></i>Filter Options</h5></div>
                <div class="card-body">
                    <form method="GET" action="{{ route('flight.reports.fr-status') }}" id="filterForm">
                        <div class="row align-items-end">
                            <div class="col-md-3 form-group">
                                <label class="small font-weight-bold text-muted">Status</label>
                                <select class="form-control" name="status" id="status">
                                    <option value="">Select Status</option>
                                    <option value="all" {{ ($filters['status'] ?? '') === 'all' ? 'selected' : '' }}>All</option>
                                    @foreach ($statuses as $value => $label)
                                        <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="small font-weight-bold text-muted">Project</label>
                                <select class="form-control select2" name="project_id" id="project_id">
                                    <option value="">Select Project</option>
                                    <option value="all" {{ ($filters['project_id'] ?? '') === 'all' ? 'selected' : '' }}>All</option>
                                    @foreach ($projects as $project)
                                        <option value="{{ $project->id }}" {{ ($filters['project_id'] ?? '') == $project->id ? 'selected' : '' }}>{{ $project->project_code }} — {{ $project->project_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label class="small font-weight-bold text-muted">Date From</label>
                                <input type="date" class="form-control" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}">
                            </div>
                            <div class="col-md-2 form-group">
                                <label class="small font-weight-bold text-muted">Date To</label>
                                <input type="date" class="form-control" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}">
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary mr-2"><i class="fas fa-search mr-1"></i> Filter</button>
                                <a href="{{ route('flight.reports.fr-status') }}" class="btn btn-outline-secondary"><i class="fas fa-undo mr-1"></i> Reset</a>
                            </div>
                        </div>
                        <a href="#" id="btn-export-excel" class="btn btn-success btn-sm"><i class="fas fa-file-excel mr-1"></i> Export to Excel</a>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="report-table" class="table table-hover table-bordered mb-0 flight-report-table" style="width:100%">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>Form Number</th>
                                    <th>Employee</th>
                                    <th>NIK</th>
                                    <th>Project</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Requested</th>
                                    <th>Approved</th>
                                    <th>Approval</th>
                                    <th>Pending Approver</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('styles')
    @include('flight-reports.partials.report-style')
@endsection

@section('scripts')
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/select2/js/select2.full.min.js') }}"></script>
    <script>
        $(function() {
            $('.select2').select2({ theme: 'bootstrap4', width: '100%' });
            var badges = { draft: 'secondary', submitted: 'info', approved: 'success', issued: 'primary', completed: 'dark', rejected: 'danger', cancelled: 'warning' };
            $('#report-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('flight.reports.fr-status.data') }}",
                    data: function(d) {
                        d.status = $('#status').val();
                        d.project_id = $('#project_id').val();
                        d.date_from = $('#date_from').val();
                        d.date_to = $('#date_to').val();
                    }
                },
                columns: [
                    { data: 'no' }, { data: 'form_number' }, { data: 'employee' }, { data: 'nik' },
                    { data: 'project' }, { data: 'type' },
                    { data: 'status', render: function(status, type, row) {
                        return '<span class="badge badge-' + (badges[status] || 'secondary') + '">' + row.status_label + '</span>';
                    }},
                    { data: 'requested' }, { data: 'approved' }, { data: 'approval' }, { data: 'pending_approver' }
                ],
                language: { emptyTable: 'Apply filter to load data.' }
            });
            $('#btn-export-excel').on('click', function(e) {
                e.preventDefault();
                var params = new URLSearchParams({
                    status: $('#status').val() || '',
                    project_id: $('#project_id').val() || '',
                    date_from: $('#date_from').val() || '',
                    date_to: $('#date_to').val() || ''
                });
                if (!$('#status').val() && !$('#project_id').val() && !$('#date_from').val() && !$('#date_to').val()) {
                    alert('Please apply at least one filter before exporting.');
                    return;
                }
                window.location.href = "{{ route('flight.reports.fr-status.export') }}?" + params.toString();
            });
        });
    </script>
@endsection
