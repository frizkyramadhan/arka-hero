@extends('layouts.main')

@section('title', $title ?? 'Levels')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ $title }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                        <li class="breadcrumb-item active">Levels</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <strong>{{ $subtitle }}</strong>
                            </h3>
                            <div class="card-tools">
                                <a class="btn btn-warning" data-toggle="modal" data-target="#add-level-modal"><i
                                        class="fas fa-plus"></i> Add</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="levels-table" width="100%" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th class="align-middle text-center" width="5%">No</th>
                                            <th class="align-middle" width="25%">Name</th>
                                            <th class="align-middle text-center" width="12%">Order</th>
                                            <th class="align-middle text-center" width="15%">Roster Cycle</th>
                                            <th class="align-middle text-center" width="12%">Status</th>
                                            <th class="align-middle text-center" width="10%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Add Level Modal --}}
        <div class="modal fade" id="add-level-modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Add Level</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="add-level-form" action="{{ route('levels.store') }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="name">Level Name</label>
                                <input type="text" name="name" class="form-control" id="name" required>
                            </div>
                            <div class="form-group">
                                <label for="level_order">Level Order</label>
                                <input type="number" name="level_order" class="form-control" id="level_order"
                                    min="1" required>
                                <small class="form-text text-muted">1 = Lowest, Higher number = Higher hierarchy</small>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="off_days">Off Days</label>
                                        <input type="number" name="off_days" class="form-control" id="off_days"
                                            min="0" max="30">
                                        <small class="form-text text-muted">Days off per cycle (default: 14)</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="work_days">Work Days</label>
                                        <input type="number" name="work_days" class="form-control" id="work_days"
                                            min="0" max="100">
                                        <small class="form-text text-muted">Days work per cycle (leave empty for
                                            non-roster)</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="cycle_length">Cycle Length</label>
                                        <input type="number" name="cycle_length" class="form-control" id="cycle_length"
                                            min="0" max="150">
                                        <small class="form-text text-muted">Total cycle days (auto-calculated)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_active" class="form-check-input" id="is_active_add"
                                    checked>
                                <label class="form-check-label" for="is_active_add">Active</label>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Edit Level Modal --}}
        <div class="modal fade" id="edit-level-modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Edit Level</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="edit-level-form" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="name_edit">Level Name</label>
                                <input type="text" name="name" class="form-control" id="name_edit" required>
                            </div>
                            <div class="form-group">
                                <label for="level_order_edit">Level Order</label>
                                <input type="number" name="level_order" class="form-control" id="level_order_edit"
                                    min="1" required>
                                <small class="form-text text-muted">1 = Lowest, Higher number = Higher hierarchy</small>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="off_days_edit">Off Days</label>
                                        <input type="number" name="off_days" class="form-control" id="off_days_edit"
                                            min="0" max="30">
                                        <small class="form-text text-muted">Days off per cycle (default: 14)</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="work_days_edit">Work Days</label>
                                        <input type="number" name="work_days" class="form-control" id="work_days_edit"
                                            min="0" max="100">
                                        <small class="form-text text-muted">Days work per cycle (leave empty for
                                            non-roster)</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="cycle_length_edit">Cycle Length</label>
                                        <input type="number" name="cycle_length" class="form-control"
                                            id="cycle_length_edit" min="0" max="150">
                                        <small class="form-text text-muted">Total cycle days (auto-calculated)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_active" class="form-check-input" id="is_active_edit">
                                <label class="form-check-label" for="is_active_edit">Active</label>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Update</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('styles')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('scripts')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('assets/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/pdfmake/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/datatables-buttons/js/buttons.colVis.min.js') }}"></script>
    <script>
        $(function() {
            var table = $("#levels-table").DataTable({
                scrollX: true,
                autoWidth: true,
                lengthChange: true,
                lengthMenu: [
                        [10, 25, 50, 100, -1],
                        ['10', '25', '50', '100', 'Show all']
                    ]
                    //, dom: 'lBfrtpi'
                    ,
                dom: 'frtpi',
                buttons: ["copy", "csv", "excel", "pdf", "print", "colvis"],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('levels.data') }}",
                    data: function(d) {
                        d.search = $("input[type=search][aria-controls=levels-table]").val()
                        console.log(d);
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: "name",
                        name: "name"
                    },
                    {
                        data: "level_order",
                        name: "level_order",
                        className: "text-center"
                    },
                    {
                        data: "roster_config",
                        name: "roster_config",
                        className: "text-center"
                    },
                    {
                        data: "is_active",
                        name: "is_active",
                        className: "text-center"
                    },
                    {
                        data: "action",
                        name: "action",
                        orderable: false,
                        searchable: false,
                        className: "text-center"
                    }
                ],
                order: [
                    [2, 'asc']
                ]
            });

            $('#edit-level-modal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var levelId = button.data('id');
                var levelName = button.data('name');
                var levelOrder = button.data('order');
                var levelStatus = button.data('status');
                var offDays = button.data('off-days') || '';
                var workDays = button.data('work-days') || '';
                var cycleLength = button.data('cycle-length') || '';

                var modal = $(this);
                modal.find('#name_edit').val(levelName);
                modal.find('#level_order_edit').val(levelOrder);
                modal.find('#off_days_edit').val(offDays);
                modal.find('#work_days_edit').val(workDays);
                modal.find('#cycle_length_edit').val(cycleLength);
                if (levelStatus == 1) {
                    modal.find('#is_active_edit').prop('checked', true);
                } else {
                    modal.find('#is_active_edit').prop('checked', false);
                }

                var form = modal.find('#edit-level-form');
                var action = '{{ route('levels.update', ':id') }}';
                action = action.replace(':id', levelId);
                form.attr('action', action);
            });

            // Auto suggest next level order
            $('#level_order').on('focus', function() {
                if (!$(this).val()) {
                    // Get the highest level order and suggest next
                    $.get('{{ route('levels.data') }}', function(data) {
                        var maxOrder = 0;
                        if (data.data && data.data.length > 0) {
                            data.data.forEach(function(level) {
                                if (level.level_order > maxOrder) {
                                    maxOrder = level.level_order;
                                }
                            });
                        }
                        $('#level_order').val(maxOrder + 1);
                    });
                }
            });

            // Auto calculate cycle length
            function calculateCycleLength() {
                var offDays = parseInt($('#off_days').val()) || 0;
                var workDays = parseInt($('#work_days').val()) || 0;
                var cycleLength = offDays + workDays;
                $('#cycle_length').val(cycleLength > 0 ? cycleLength : '');
            }

            function calculateCycleLengthEdit() {
                var offDays = parseInt($('#off_days_edit').val()) || 0;
                var workDays = parseInt($('#work_days_edit').val()) || 0;
                var cycleLength = offDays + workDays;
                $('#cycle_length_edit').val(cycleLength > 0 ? cycleLength : '');
            }

            $('#off_days, #work_days').on('input', calculateCycleLength);
            $('#off_days_edit, #work_days_edit').on('input', calculateCycleLengthEdit);
        });
    </script>
@endsection
