@extends('layouts.main')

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
                        <li class="breadcrumb-item">Systems</li>
                        <li class="breadcrumb-item active">Companies</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><strong>Companies</strong></h3>
                    <div class="card-tools">
                        <a href="{{ route('companies.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Company
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" width="5%">No</th>
                                    <th>Name</th>
                                    <th class="text-center" width="12%">Code</th>
                                    <th class="text-center" width="10%">Users</th>
                                    <th class="text-center" width="10%">Projects</th>
                                    <th class="text-center" width="10%">Employees</th>
                                    <th class="text-center" width="12%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($companies as $company)
                                    <tr>
                                        <td class="text-center align-middle">{{ $loop->iteration }}</td>
                                        <td class="align-middle">
                                            <a href="{{ route('companies.show', $company) }}">{{ $company->name }}</a>
                                        </td>
                                        <td class="text-center align-middle">
                                            @if ($company->code)
                                                <span class="{{ $company->codeBadgeClass() }}">{{ $company->code }}</span>
                                            @else
                                                <span class="badge badge-light border" title="Letter numbers stay without a suffix">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">{{ $company->users_count }}</td>
                                        <td class="text-center align-middle">{{ $company->projects_count }}</td>
                                        <td class="text-center align-middle">{{ $company->employees_count }}</td>
                                        <td class="text-center align-middle text-nowrap">
                                            <a class="btn btn-icon btn-info" href="{{ route('companies.show', $company) }}" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a class="btn btn-icon btn-warning" href="{{ route('companies.edit', $company) }}" title="Edit">
                                                <i class="fas fa-pen-square"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No companies yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
