@extends('layouts.app')

@section('title', 'Manajemen Company')

@section('content')
<div class="header bg-primary pb-6">
    <div class="container-fluid">
        <div class="header-body">
            <div class="row align-items-center py-4">
                <div class="col-lg-6 col-7">
                    <h6 class="h2 text-white d-inline-block mb-0">Manajemen Company / Multi-Tenant</h6>
                </div>
                <div class="col-lg-6 col-5 text-right">
                    <a href="{{ route('companies.create') }}" class="btn btn-sm btn-neutral">
                        <i class="fas fa-plus mr-1"></i> Tambah Company Baru
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt--6">
    <div class="row">
        <div class="col">
            <div class="card shadow">
                <div class="card-header border-0 d-flex justify-content-between align-items-center">
                    <h3 class="mb-0">Daftar Company Terdaftar</h3>
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show mb-0 py-2" role="alert">
                            {{ session('status') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table align-items-center table-flush">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Company</th>
                                <th>Kode</th>
                                <th>Status</th>
                                <th>User Terdaftar</th>
                                <th>Project</th>
                                <th>Perangkat</th>
                                <th>Cases</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($companies as $comp)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if ($comp->logo)
                                                <img src="{{ asset($comp->logo) }}" alt="Logo {{ $comp->name }}" class="mr-2" style="max-width: 42px; max-height: 42px; object-fit: contain;">
                                            @else
                                                <i class="fas fa-building mr-2 text-muted"></i>
                                            @endif
                                            <div>
                                                <strong class="text-primary">{{ $comp->name }}</strong>
                                                @if (isset($currentCompany) && $currentCompany->id == $comp->id)
                                                    <span class="badge badge-success ml-2">Aktif Sekarang</span>
                                                @endif
                                                <div class="small text-muted font-weight-normal">
                                                    {{ collect([$comp->phone, $comp->address, $comp->city])->filter()->implode(' · ') ?: 'Informasi profil belum diisi' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-secondary">{{ $comp->code }}</span></td>
                                    <td>
                                        @if ($comp->is_active)
                                            <span class="badge badge-dot mr-4">
                                                <i class="bg-success"></i> Aktif
                                            </span>
                                        @else
                                            <span class="badge badge-dot mr-4">
                                                <i class="bg-danger"></i> Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $comp->users_count }}</td>
                                    <td>{{ $comp->projects_count }}</td>
                                    <td>{{ $comp->perangkats_count }}</td>
                                    <td>{{ $comp->cases_count }}</td>
                                    <td>
                                        <a href="{{ route('companies.edit', $comp->id) }}" class="btn btn-sm btn-info">
                                            <i class="fas fa-edit"></i> Edit & Akses User
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer py-4">
                    {{ $companies->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
