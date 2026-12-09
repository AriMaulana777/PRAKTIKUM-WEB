<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — {{ $title ?? (trim($__env->yieldContent('title')) ?: 'Dashboard') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
@php
    $nav = fn (string $pattern) => request()->routeIs($pattern) ? 'active' : '';
@endphp
<div class="d-flex min-vh-100">
    {{-- Sidebar --}}
    <aside id="sidebar" class="sidebar offcanvas-md offcanvas-start bg-dark text-white flex-shrink-0" style="--bs-offcanvas-width: 250px; width: 250px;" tabindex="-1">
        <div class="offcanvas-header border-bottom border-secondary">
            <span class="fs-5 fw-bold">{{ config('app.name') }}</span>
            <button type="button" class="btn-close btn-close-white d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-2 overflow-auto">
            <ul class="nav nav-pills flex-column gap-1">
                <li><a href="{{ route('dashboard') }}" class="nav-link {{ $nav('dashboard') }}">Dashboard</a></li>

                @canany(['orders.create', 'orders.view', 'payments.view', 'cash.manage'])
                    <li class="nav-heading">Kasir &amp; Order</li>
                    @can('orders.create')<li><a href="{{ route('orders.create') }}" class="nav-link {{ $nav('orders.create') }}">Order Baru</a></li>@endcan
                    @can('orders.view')<li><a href="{{ route('orders.index') }}" class="nav-link {{ $nav('orders.index') }}">Daftar Order</a></li>@endcan
                    @can('payments.view')<li><a href="{{ route('payments.index') }}" class="nav-link {{ $nav('payments.index') }}">Pembayaran</a></li>@endcan
                    @can('cash.manage')<li><a href="{{ route('cash.index') }}" class="nav-link {{ $nav('cash.*') }}">Sesi Kas</a></li>@endcan
                @endcanany

                @can('production.view')
                    <li class="nav-heading">Produksi</li>
                    <li><a href="{{ route('production.index') }}" class="nav-link {{ $nav('production.*') }}">Antrean Produksi</a></li>
                @endcan

                @canany(['master.manage', 'customers.view'])
                    <li class="nav-heading">Master Data</li>
                    @can('master.manage')
                        <li><a href="{{ route('service-categories.index') }}" class="nav-link {{ $nav('service-categories.*') }}">Kategori Layanan</a></li>
                        <li><a href="{{ route('services.index') }}" class="nav-link {{ $nav('services.*') }}">Layanan</a></li>
                        <li><a href="{{ route('branch-prices.index') }}" class="nav-link {{ $nav('branch-prices.*') }}">Harga Cabang</a></li>
                        <li><a href="{{ route('payment-methods.index') }}" class="nav-link {{ $nav('payment-methods.*') }}">Metode Pembayaran</a></li>
                    @endcan
                    @can('customers.view')
                        <li><a href="{{ route('customers.index') }}" class="nav-link {{ $nav('customers.*') }}">Pelanggan</a></li>
                    @endcan
                    @can('branches.manage')
                        <li><a href="{{ route('branches.index') }}" class="nav-link {{ $nav('branches.*') }}">Cabang</a></li>
                    @endcan
                @endcanany
                @can('complaints.view')
                    <li><a href="{{ route('complaints.index') }}" class="nav-link {{ $nav('complaints.*') }}">Komplain</a></li>
                @endcan

                @can('reports.view')
                    <li class="nav-heading">Laporan</li>
                    <li><a href="{{ route('reports.index') }}" class="nav-link {{ $nav('reports.*') }}">Laporan</a></li>
                @endcan

                @canany(['users.manage', 'audit.view'])
                    <li class="nav-heading">Pengaturan</li>
                    @can('users.manage')<li><a href="{{ route('users.index') }}" class="nav-link {{ $nav('users.*') }}">Pengguna &amp; Role</a></li>@endcan
                    @can('audit.view')<li><a href="{{ route('audit.index') }}" class="nav-link {{ $nav('audit.*') }}">Audit Log</a></li>@endcan
                @endcanany
            </ul>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-grow-1 min-w-0 d-flex flex-column">
        <nav class="navbar bg-white border-bottom px-3">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">☰</button>
                <span class="text-secondary small d-none d-sm-inline">Cabang aktif:</span>
                @include('partials.branch-selector')
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small d-none d-sm-inline">{{ auth()->user()->name }}</span>
                <span class="badge text-bg-light border">{{ auth()->user()->role->name ?? '-' }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none">Logout</button>
                </form>
            </div>
        </nav>

        <main class="p-3 p-md-4 flex-grow-1">
            @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
            @if(session('info'))<div class="alert alert-info py-2">{{ session('info') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif
            @if($errors->any() && !isset($slot))
                <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
