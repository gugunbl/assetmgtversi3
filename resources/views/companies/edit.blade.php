@extends('layouts.app')

@section('title', 'Edit Company')

@section('content')
<div class="header bg-primary pb-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">Edit Company: {{ $company->name }}</h6>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--6">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow">
                <div class="card-header border-0">
                    <h3 class="mb-0">Edit Data Company & Hak Akses Pengguna</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('companies.update', $company->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label class="form-control-label" for="name">Nama Perusahaan <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $company->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-control-label" for="code">Kode Singkatan / Unik <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $company->code) }}" required>
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $company->email) }}">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="phone">Telepon / Kontak</label>
                                <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $company->phone) }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-control-label" for="address">Alamat Perusahaan</label>
                            <textarea name="address" id="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $company->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="city">Kota</label>
                                <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $company->city) }}">
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-control-label" for="logo">Logo Company</label>
                                <div class="input-group">
                                    <input type="text" name="logo" id="logo" class="form-control @error('logo') is-invalid @enderror" value="{{ old('logo', $company->logo) }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" id="choose-company-logo" data-input="logo" data-preview="company-logo-preview" class="btn btn-secondary">Pilih Logo</button>
                                    </div>
                                </div>
                                @error('logo')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                                <div id="company-logo-preview" class="mt-2">
                                    @if ($company->logo)
                                        <img src="{{ asset($company->logo) }}" alt="Logo {{ $company->name }}" class="img-thumbnail" style="max-height: 100px;">
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="custom-control custom-checkbox mb-4">
                            <input type="checkbox" name="is_active" class="custom-control-input" id="is_active" value="1" {{ $company->is_active ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_active">Status Aktif</label>
                        </div>

                        <hr class="my-4">
                        <h4 class="heading-small text-muted mb-3"><i class="fas fa-users mr-1"></i> Membership Pengguna (User yang Memiliki Akses ke Company Ini)</h4>
                        
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 50px;" class="text-center">Akses</th>
                                        <th>Nama User</th>
                                        <th>Email</th>
                                        <th>Role Utama</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($users as $user)
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" name="members[]" value="{{ $user->id }}" {{ in_array($user->id, $companyUserIds) ? 'checked' : '' }}>
                                            </td>
                                            <td>{{ $user->name }}</td>
                                            <td>{{ $user->email }}</td>
                                            <td>
                                                @foreach ($user->roles as $role)
                                                    <span class="badge badge-secondary">{{ $role->name }}</span>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="text-right mt-4">
                            <a href="{{ route('companies.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
