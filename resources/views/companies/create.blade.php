@extends('layouts.app')

@section('title', 'Tambah Company Baru')

@section('content')
<div class="header bg-primary pb-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">Tambah Company Baru</h6>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--6">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header border-0">
                    <h3 class="mb-0">Informasi Company / Tenant Baru</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('companies.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label class="form-control-label" for="name">Nama Perusahaan / Company <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: SMAS, ANDK" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-control-label" for="code">Kode Singkatan / Unik <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" placeholder="Contoh: SMAS, ANDK" value="{{ old('code') }}" required>
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="phone">Telepon / Kontak</label>
                                <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-control-label" for="address">Alamat Perusahaan</label>
                            <textarea name="address" id="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address') }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="city">Kota</label>
                                <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city') }}">
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="logo">Logo Company</label>
                                <div class="input-group">
                                    <input type="text" name="logo" id="logo" class="form-control @error('logo') is-invalid @enderror" value="{{ old('logo') }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" id="choose-company-logo" data-input="logo" data-preview="company-logo-preview" class="btn btn-secondary">Pilih Logo</button>
                                    </div>
                                </div>
                                @error('logo')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                                <div id="company-logo-preview" class="mt-2"></div>
                            </div>
                        </div>

                        <div class="custom-control custom-checkbox mb-4">
                            <input type="checkbox" name="is_active" class="custom-control-input" id="is_active" value="1" checked>
                            <label class="custom-control-label" for="is_active">Status Aktif</label>
                        </div>

                        <div class="text-right">
                            <a href="{{ route('companies.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Company</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/laravel-filemanager/js/stand-alone-button.js') }}"></script>
    <script>
        jQuery(function ($) {
            $('#choose-company-logo').filemanager('image');
        });
    </script>
@endpush
