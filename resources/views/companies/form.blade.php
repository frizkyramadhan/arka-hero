@extends('layouts.main')

@php
    $lockedCode = $company->exists && $company->code === null;
    $codeValue = old('code', $company->code);
@endphp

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
                        <li class="breadcrumb-item"><a href="{{ route('companies.index') }}">Companies</a></li>
                        <li class="breadcrumb-item active">{{ $company->exists ? 'Edit' : 'Create' }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card {{ $company->exists ? 'card-warning' : 'card-primary' }}">
                        <div class="card-header">
                            <h3 class="card-title">{{ $company->exists ? 'Edit Company' : 'New Company' }}</h3>
                        </div>
                        <form action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}" method="POST">
                            @csrf
                            @if ($company->exists)
                                @method('PUT')
                            @endif
                            <div class="card-body">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Name <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="name"
                                            class="form-control @error('name') is-invalid @enderror"
                                            value="{{ old('name', $company->name) }}" maxlength="255" required
                                            placeholder="Legal name">
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Letter code <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" name="code" id="company-code"
                                            class="form-control text-uppercase @error('code') is-invalid @enderror"
                                            value="{{ $codeValue }}" maxlength="20"
                                            placeholder="AM"
                                            {{ $lockedCode ? 'disabled' : 'required' }}
                                            autocomplete="off">
                                        @error('code')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">
                                            Letter sequence stays <strong>PAR0001</strong>. This code is the label:
                                            <strong id="letter-preview">{{ strtoupper($codeValue ?: 'ARKA') }}/PAR0001/HR-…</strong>
                                            and
                                            <strong id="lg-preview">PAR0001/{{ strtoupper($codeValue ?: 'ARKA') }}/LG/…</strong>
                                        </small>
                                        <small class="form-text text-muted">Letters, numbers, and dash. Stored in uppercase.</small>
                                    </div>
                                </div>
                                <div class="form-group row mb-0">
                                    <label class="col-sm-3 col-form-label">Letterhead</label>
                                    <div class="col-sm-9">
                                        <textarea name="address" rows="4"
                                            class="form-control @error('address') is-invalid @enderror"
                                            maxlength="1000"
                                            placeholder="Street, phone, email">{{ old('address', $company->address) }}</textarea>
                                        @error('address')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">Printed under the company name on the flight issuance letter. One line per row.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-between">
                                <a href="{{ $company->exists ? route('companies.show', $company) : route('companies.index') }}" class="btn btn-default">Cancel</a>
                                <button type="submit" class="btn {{ $company->exists ? 'btn-warning' : 'btn-primary' }}">
                                    {{ $company->exists ? 'Update' : 'Save' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            var input = document.getElementById('company-code');
            var preview = document.getElementById('letter-preview');
            if (!input || !preview || input.disabled) {
                return;
            }
            var lg = document.getElementById('lg-preview');
            var render = function () {
                var code = (input.value || '').toUpperCase() || 'ARKA';
                preview.textContent = code + '/PAR0001/HR-…';
                if (lg) {
                    lg.textContent = 'PAR0001/' + code + '/LG/…';
                }
            };
            input.addEventListener('input', render);
            render();
        })();
    </script>
@endpush
