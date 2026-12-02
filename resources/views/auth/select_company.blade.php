@extends('layouts.auth')

@section('title', 'Pilih Company')

@section('content')
<style>
    .select-company-wrapper {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: radial-gradient(circle at 10% 20%, #1a1e24 0%, #080c10 90%);
        padding: 2rem;
    }
    .select-company-card {
        max-width: 540px;
        width: 100%;
        background: rgba(18, 24, 33, 0.95);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 18px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
        padding: 2.5rem;
        color: #ffffff;
    }
    .company-option {
        display: block;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 1.1rem 1.4rem;
        margin-bottom: 1rem;
        color: #ffffff;
        text-decoration: none;
        transition: all 0.25s ease;
        cursor: pointer;
    }
    .company-option:hover {
        background: rgba(218, 37, 29, 0.15);
        border-color: #da251d;
        color: #ffffff;
        transform: translateY(-2px);
    }
    .company-option.active-item {
        border-color: #2dce89;
        background: rgba(45, 206, 137, 0.12);
    }
    .company-code-badge {
        background: rgba(255, 255, 255, 0.15);
        padding: 0.2rem 0.6rem;
        border-radius: 6px;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
</style>

<div class="select-company-wrapper">
    <div class="select-company-card">
        <div class="text-center mb-4">
            <div class="mb-3">
                <i class="fas fa-building fa-3x text-danger"></i>
            </div>
            <h3 class="text-white font-weight-bold">Pilih Company / Tenant</h3>
            <p class="text-muted small">
                Selamat datang, <strong>{{ auth()->user()->name }}</strong>.<br>
                Silakan pilih company yang ingin Anda masuki untuk sesi kerja ini:
            </p>
        </div>

        @if (session('error'))
            <div class="alert alert-danger py-2 mb-3">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('companies.switch') }}" method="POST">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ auth()->user()->can('menu-dashboard') ? route('home') : route('home_user') }}">

            <div class="mb-4">
                @foreach ($companies as $comp)
                    <label class="company-option {{ ($currentCompany && $currentCompany->id == $comp->id) ? 'active-item' : '' }}">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <input type="radio" name="company_id" value="{{ $comp->id }}" class="mr-3" {{ ($currentCompany && $currentCompany->id == $comp->id) ? 'checked' : ($loop->first ? 'checked' : '') }}>
                                <div>
                                    <div class="font-weight-bold text-white">{{ $comp->name }}</div>
                                    <small class="text-muted">{{ $comp->address ?: 'Indonesia' }}</small>
                                </div>
                            </div>
                            <span class="company-code-badge">{{ $comp->code }}</span>
                        </div>
                    </label>
                @endforeach
            </div>

            <button type="submit" class="btn btn-danger btn-block py-2 font-weight-bold" style="border-radius: 10px;">
                Masuk ke Company <i class="fas fa-arrow-right ml-2"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="text-muted small">
                <i class="fas fa-sign-out-alt mr-1"></i> Logout / Ganti Akun
            </a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>
        </div>
    </div>
</div>
@endsection
