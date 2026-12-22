@extends('layouts.main')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>{{ $subtitle }}</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-right">
                        <a href="{{ route('recruitment.reports.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-filter"></i> Filter Options
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('recruitment.reports.aging') }}" class="row" id="filterForm">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="date1">Date From</label>
                                <input type="date" name="date1" id="date1" class="form-control"
                                    value="{{ $date1 }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="date2">Date To</label>
                                <input type="date" name="date2" id="date2" class="form-control"
                                    value="{{ $date2 }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="department">Department</label>
                                <select name="department" id="department" class="form-control">
                                    <option value="">All Departments</option>
                                    @foreach (\App\Models\Department::orderBy('department_name')->get() as $dept)
                                        <option value="{{ $dept->id }}"
                                            {{ $department == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->department_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="project">Project</label>
                                <select name="project" id="project" class="form-control">
                                    <option value="">All Projects</option>
                                    @foreach (\App\Models\Project::orderBy('project_name')->get() as $proj)
                                        <option value="{{ $proj->id }}" {{ $project == $proj->id ? 'selected' : '' }}>
                                            {{ $proj->project_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="submitted" {{ $status == 'submitted' ? 'selected' : '' }}>Submitted
                                    </option>
                                    <option value="approved" {{ $status == 'approved' ? 'selected' : '' }}>Approved
                                    </option>
                                    <option value="rejected" {{ $status == 'rejected' ? 'selected' : '' }}>Rejected
                                    </option>
                                    <option value="on_hold" {{ $status == 'on_hold' ? 'selected' : '' }}>On Hold
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="d-flex">
                                    <button type="submit" class="btn btn-primary mr-2">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <button type="button" id="exportExcelBtn" class="btn btn-success">
                                        <i class="fas fa-file-excel"></i> Export
                                    </button>
                                </div>
                            </div>
                        </div>
                </div>
            </div>
            <div class="card-body">
                <!-- SLA Summary -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <!-- SLA Alert Warning -->
                        <div class="alert alert-warning d-none" id="slaAlert">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Warning:</strong> There are <span id="overdueAlertCount">0</span> requests that have
                            exceeded the SLA period. Please review and take action.
                        </div>

                        <!-- SLA Summary - Ultra Compact Design -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-gradient-primary text-white py-1">
                                <h6 class="mb-0">
                                    <i class="fas fa-chart-pie mr-2"></i> SLA Summary
                                </h6>
                            </div>
                            <div class="card-body py-2">
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <div class="sla-metric-compact active">
                                            <div class="metric-icon-compact">
                                                <i class="fas fa-check-circle text-success"></i>
                                            </div>
                                            <div class="metric-number-compact" id="activeCount">0</div>
                                            <div class="metric-label-compact">Active</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="sla-metric-compact overdue">
                                            <div class="metric-icon-compact">
                                                <i class="fas fa-exclamation-triangle text-danger"></i>
                                            </div>
                                            <div class="metric-number-compact" id="overdueCount">0</div>
                                            <div class="metric-label-compact">Overdue</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="sla-metric-compact pending">
                                            <div class="metric-icon-compact">
                                                <i class="fas fa-clock text-warning"></i>
                                            </div>
                                            <div class="metric-number-compact" id="pendingCount">0</div>
                                            <div class="metric-label-compact">Pending</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="sla-metric-compact total">
                                            <div class="metric-icon-compact">
                                                <i class="fas fa-list-alt text-secondary"></i>
                                            </div>
                                            <div class="metric-number-compact" id="totalCount">0</div>
                                            <div class="metric-label-compact">Total</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive aging-table-wrap">
                    <table id="agingTable" class="table table-bordered table-striped aging-table">
                        <colgroup>
                            <col style="width: 270px">
                            <col style="width: 180px">
                            <col style="width: 180px">
                            <col style="width: 170px">
                            <col style="width: 160px">
                            <col style="width: 150px">
                            <col style="width: 110px">
                            <col style="width: 100px">
                            <col style="width: 100px">
                            <col style="width: 170px">
                            <col style="width: 150px">
                            <col style="width: 140px">
                            <col style="width: 300px">
                            <col style="width: 100px">
                            <col style="width: 130px">
                            <col style="width: 170px">
                            <col style="width: 180px">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="align-middle">Request No</th>
                                <th class="align-middle">Department</th>
                                <th class="align-middle">Position</th>
                                <th class="align-middle">Project</th>
                                <th class="align-middle">Requested By</th>
                                <th class="align-middle">Requested At</th>
                                <th class="align-middle">Status</th>
                                <th class="align-middle">Days Open</th>
                                <th class="align-middle">Hold Days</th>
                                <th class="align-middle">Latest Approval</th>
                                <th class="align-middle">Approved At</th>
                                <th class="align-middle">Days to Approve</th>
                                <th class="align-middle">Approval Timeline</th>
                                <th class="align-middle">SLA Target</th>
                                <th class="align-middle">SLA Status</th>
                                <th class="align-middle">SLA Days Remaining</th>
                                <th class="align-middle">Remarks</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        <strong>SLA Information:</strong>
                        SLA period is calculated based on approval flow type and request reason.
                        Days Open, Days to Approve, Approval Timeline, and SLA exclude On Hold time.
                    </small>
                </div>
            </div>
        </div>
        </div>
    </section>
@endsection

@push('styles')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <style>
        .aging-table-wrap {
            overflow-x: visible;
        }

        .aging-table-wrap > .dataTables_wrapper {
            overflow-x: visible;
        }

        .aging-table-wrap .dataTables_scrollHeadInner,
        .aging-table-wrap .dataTables_scrollHeadInner > table.dataTable,
        .aging-table-wrap .dataTables_scrollBody > table.dataTable,
        .aging-table-wrap table.aging-table {
            width: 2760px !important;
            min-width: 2760px !important;
            table-layout: fixed !important;
        }

        .aging-table-wrap table.dataTable th,
        .aging-table-wrap table.dataTable td {
            box-sizing: border-box !important;
            padding: 0.85rem 0.9rem;
            line-height: 1.45;
            vertical-align: top;
        }

        .aging-table-wrap table.dataTable th {
            white-space: nowrap;
            vertical-align: middle;
            padding-right: 1.75rem;
        }

        .aging-table-wrap table.dataTable td {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .aging-table-wrap table.dataTable td:first-child {
            white-space: nowrap;
        }

        .aging-approval-list {
            min-width: 240px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .aging-approval-list li {
            padding: 0.55rem 0.7rem;
            margin-bottom: 0.55rem;
            background: #f8f9fa;
            border-left: 3px solid #6c757d;
            border-radius: 0.25rem;
        }

        .aging-approval-list li:last-child {
            margin-bottom: 0;
        }

        .aging-approval-list li.is-waiting {
            border-left-color: #ffc107;
            background: #fff8e6;
        }

        .aging-approval-list li.is-rejected {
            border-left-color: #dc3545;
            background: #fdecee;
        }

        .aging-approval-name {
            font-weight: 600;
            margin-bottom: 0.15rem;
        }

        .aging-approval-meta {
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 0.2rem;
        }

        .aging-approval-duration {
            font-size: 0.92rem;
        }
    </style>
@endpush

@push('scripts')
    <!-- DataTables -->
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pdfmake/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.colVis.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            var agingColumnWidths = [270, 180, 180, 170, 160, 150, 110, 100, 100, 170, 150, 140, 300, 100, 130, 170, 180];

            function lockAgingColumnWidths() {
                var $wrap = $('#agingTable').closest('.dataTables_wrapper');
                $wrap.find('table').each(function() {
                    var tableEl = this;
                    tableEl.style.setProperty('width', '2760px', 'important');
                    tableEl.style.setProperty('table-layout', 'fixed', 'important');
                    var colgroup = tableEl.querySelector('colgroup');
                    if (!colgroup) {
                        colgroup = document.createElement('colgroup');
                        tableEl.insertBefore(colgroup, tableEl.firstChild);
                    }
                    colgroup.innerHTML = agingColumnWidths.map(function(width) {
                        return '<col style="width:' + width + 'px">';
                    }).join('');
                });
                $wrap.find('.dataTables_scrollHeadInner').css({
                    width: '2760px',
                    minWidth: '2760px'
                });
            }

            var table = $('#agingTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('recruitment.reports.aging.data') }}',
                    type: 'GET',
                    data: function(d) {
                        d.date1 = '{{ $date1 }}';
                        d.date2 = '{{ $date2 }}';
                        d.department = $('select[name="department"]').val();
                        d.project = $('select[name="project"]').val();
                        d.status = $('select[name="status"]').val();
                    }
                },
                columns: [{
                        data: 'request_no',
                        render: function(data, type, row) {
                            return '<a href="{{ route('recruitment.sessions.show', '') }}/' +
                                row.request_id +
                                '" target="_blank" title="View Request Details">' + data + '</a>';
                        }
                    },
                    {
                        data: 'department'
                    },
                    {
                        data: 'position'
                    },
                    {
                        data: 'project'
                    },
                    {
                        data: 'requested_by'
                    },
                    {
                        data: 'requested_at'
                    },
                    {
                        data: 'status'
                    },
                    {
                        data: 'days_open'
                    },
                    {
                        data: 'hold_days'
                    },
                    {
                        data: 'latest_approval'
                    },
                    {
                        data: 'approved_at'
                    },
                    {
                        data: 'days_to_approve'
                    },
                    {
                        data: 'approval_steps',
                        orderable: false,
                        render: function(data, type, row) {
                            if (type !== 'display') {
                                return row.approval_timeline || '-';
                            }
                            if (!data || !data.length) {
                                return '-';
                            }

                            var html = '<ol class="aging-approval-list">';
                            data.forEach(function(step) {
                                var stateClass = step.state === 'waiting' ? ' is-waiting' :
                                    (step.state === 'rejected' ? ' is-rejected' : '');
                                var duration = step.state === 'waiting' ?
                                    'Menunggu ' + step.duration :
                                    (step.state === 'rejected' ? 'Ditolak · ' + step.duration : step.duration);
                                html += '<li class="' + stateClass.trim() + '">';
                                html += '<div class="aging-approval-name">' + step.order + '. ' +
                                    $('<div>').text(step.name || '-').html() + '</div>';
                                if (step.position) {
                                    html += '<div class="aging-approval-meta">' +
                                        $('<div>').text(step.position).html() + '</div>';
                                }
                                if (step.acted_at) {
                                    html += '<div class="aging-approval-meta">' + step.acted_at + '</div>';
                                }
                                html += '<div class="aging-approval-duration">' + duration + '</div>';
                                html += '</li>';
                            });
                            html += '</ol>';
                            return html;
                        }
                    },
                    {
                        data: 'sla_target'
                    },
                    {
                        data: 'sla_status',
                        render: function(data, type, row) {
                            if (data === 'Active') {
                                return '<span class="badge badge-success">' + data + '</span>';
                            } else if (data === 'Overdue') {
                                return '<span class="badge badge-danger">' + data + '</span>';
                            } else if (data === 'Pending Approval') {
                                return '<span class="badge badge-warning">' + data + '</span>';
                            } else if (data === 'On Hold') {
                                return '<span class="badge badge-dark">' + data + '</span>';
                            } else {
                                return data || '-';
                            }
                        }
                    },
                    {
                        data: 'sla_days_remaining',
                        render: function(data, type, row) {
                            if (data === null || data === undefined || data === '-') {
                                return '-';
                            } else if (data < 0) {
                                return '<span class="text-danger">' + data + ' days overdue</span>';
                            } else {
                                return '<span class="text-success">' + data +
                                    ' days remaining</span>';
                            }
                        }
                    },
                    {
                        data: 'remarks'
                    }
                ],
                pageLength: 10,
                order: [
                    [5, 'desc']
                ],
                autoWidth: false,
                language: {
                    processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Loading...</span>'
                },
                drawCallback: function() {
                    lockAgingColumnWidths();
                }
            });

            // Refresh table when form is submitted
            $('#filterForm').on('submit', function(e) {
                e.preventDefault();
                table.ajax.reload();
            });

            // Export Excel with current filters
            $('#exportExcelBtn').on('click', function() {
                var params = $.param({
                    date1: $('input[name="date1"]').val(),
                    date2: $('input[name="date2"]').val(),
                    department: $('select[name="department"]').val(),
                    project: $('select[name="project"]').val(),
                    status: $('select[name="status"]').val()
                });
                window.open('{{ route('recruitment.reports.aging.export') }}?' + params, '_blank');
            });

            // Update SLA summary counts
            function updateSLASummary() {
                var activeCount = 0;
                var overdueCount = 0;
                var pendingCount = 0;
                var totalCount = 0;

                table.rows().every(function() {
                    var data = this.data();
                    totalCount++;

                    if (data.sla_status === 'Active') {
                        activeCount++;
                    } else if (data.sla_status === 'Overdue') {
                        overdueCount++;
                    } else if (data.sla_status === 'Pending Approval') {
                        pendingCount++;
                    }
                });

                $('#activeCount').text(activeCount);
                $('#overdueCount').text(overdueCount);
                $('#pendingCount').text(pendingCount);
                $('#totalCount').text(totalCount);

                // Show alert if there are overdue items
                if (overdueCount > 0) {
                    $('#overdueAlertCount').text(overdueCount);
                    $('#slaAlert').removeClass('d-none');
                } else {
                    $('#slaAlert').addClass('d-none');
                }
            }

            // Update summary after table load
            table.on('draw', function() {
                lockAgingColumnWidths();
                updateSLASummary();
            });

            // Initial summary update
            updateSLASummary();
        });
    </script>
@endpush
