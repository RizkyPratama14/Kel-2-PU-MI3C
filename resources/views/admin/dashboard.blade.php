@extends('layouts.app')

@section('title', 'Dashboard Admin - Digicam Padang')

@section('content')
<section class="section">
    <div class="container">
        <div style="background: var(--color-bg-card); border: 1px solid var(--color-border); border-radius: var(--radius-lg); padding: 28px;">
            <h2 style="text-align: left; margin-bottom: 10px;">🖥️ Dashboard Admin</h2>
            <p style="color: var(--color-text-muted); margin-bottom: 24px;">
                Selamat datang, <strong>{{ Auth::user()->name }}</strong>!
            </p>

            <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('admin.cameras.index') }}" class="btn">
                    📷 Kelola Unit Kamera
                </a>

                <a href="{{ route('katalog') }}" class="btn btn-outline">
                    🌐 Lihat Katalog Publik
                </a>

                <form method="POST" action="{{ route('admin.logout') }}" style="margin-left: auto;">
                    @csrf
                    <button type="submit" class="btn btn-outline" style="border-color: rgba(231,76,60,0.4); color: var(--color-error);">
                        🚪 Logout Admin
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
