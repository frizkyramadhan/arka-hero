@extends('layouts.main')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        {{ $company->name }}
                        @if ($company->code)
                            <span class="{{ $company->codeBadgeClass() }} align-middle">{{ $company->code }}</span>
                        @else
                            <span class="badge badge-light border align-middle">no code</span>
                        @endif
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">Companies</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box">
                        <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Users</span>
                            <span class="info-box-number">{{ $company->users_count }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box">
                        <span class="info-box-icon bg-primary"><i class="fas fa-project-diagram"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Projects</span>
                            <span class="info-box-number">{{ $company->projects_count }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box">
                        <span class="info-box-icon bg-success"><i class="fas fa-id-badge"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Employees</span>
                            <span class="info-box-number">{{ $company->employees_count }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning"><i class="fas fa-file-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Letter templates</span>
                            <span class="info-box-number">{{ $company->document_templates_count }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><strong>Letter number</strong></h3>
                    <div class="card-tools">
                        <a href="{{ route('companies.edit', $company) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-pen-square"></i> Edit
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @php $letterLabel = $company->code ?: 'ARKA'; @endphp
                    @if ($company->address)
                        <p class="mb-3" style="white-space: pre-line">{{ $company->address }}</p>
                    @endif
                    <p class="mb-1">Sequence is the same for every company. The code is only the label.</p>
                    <p class="mb-1"><code>PAR0001</code></p>
                    <p class="mb-1">LOT <code>{{ $letterLabel }}/PAR0001/HR-…</code></p>
                    <p class="mb-0">LG <code>PAR0001/{{ $letterLabel }}/LG/…</code></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><strong>Users who can enter</strong></h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-center">No</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Roles</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>
                                            <a href="{{ route('users.edit', $user) }}">{{ $user->name }}</a>
                                        </td>
                                        <td>{{ $user->email }}</td>
                                        <td>
                                            @forelse ($user->roles as $role)
                                                <span class="badge badge-info">{{ $role->name }}</span>
                                            @empty
                                                <span class="text-muted">—</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No users granted yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('companies.index') }}" class="btn btn-default btn-sm">Back to list</a>
                </div>
            </div>
        </div>
    </section>
@endsection
