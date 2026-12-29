@extends('layouts.main')

@section('title', $title ?? 'Vehicle Reports')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>{{ $subtitle ?? 'Vehicle Reports' }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Vehicle Reports</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-car"></i>
                                FOA Report
                            </h3>
                        </div>
                        <div class="card-body">
                            <p>Laporan Form of Assignment: nomor FOA, tanggal, project, driver, kendaraan, origin, tujuan, KM start/end, jarak, dan status.</p>
                            <p><strong>Fitur:</strong> Filter project, kendaraan, status, rentang tanggal. Klik <strong>Tampilkan data</strong> untuk memuat tabel, lalu ekspor Excel bila perlu.</p>
                        </div>
                        <div class="card-footer">
                            <a href="{{ route('vehicle-reports.foa') }}" class="btn btn-warning">
                                <i class="fas fa-table"></i> View Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
