@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Dashboard</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3>{{ $stats['members'] }}</h3>
                        <p>Members</p>
                    </div>
                    <i class="small-box-icon bi bi-people-fill" aria-hidden="true"></i>
                    <a href="{{ route('members.index') }}" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                        Kelola Members <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3>{{ $stats['categories'] }}</h3>
                        <p>Categories</p>
                    </div>
                    <i class="small-box-icon bi bi-tags-fill" aria-hidden="true"></i>
                    <a href="{{ route('categories.index') }}" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                        Kelola Categories <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-warning">
                    <div class="inner">
                        <h3>{{ $stats['products'] }}</h3>
                        <p>Products</p>
                    </div>
                    <i class="small-box-icon bi bi-box-seam-fill" aria-hidden="true"></i>
                    <a href="{{ route('products.index') }}" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                        Kelola Products <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-danger">
                    <div class="inner">
                        <h3>{{ $stats['users'] }}</h3>
                        <p>Users</p>
                    </div>
                    <i class="small-box-icon bi bi-person-badge-fill" aria-hidden="true"></i>
                    <a href="{{ route('users.index') }}" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                        Kelola Users <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="row mt-2">
            <div class="col-md-6">
                <div class="info-box">
                    <span class="info-box-icon text-bg-info shadow-sm"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Transaksi</span>
                        <span class="info-box-number">{{ $stats['transactions'] }}</span>
                        <a href="{{ route('transactions.index') }}" class="small text-decoration-none">Lihat History Transaksi &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="info-box">
                    <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-cash-coin" aria-hidden="true"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Omzet (Completed)</span>
                        <span class="info-box-number">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</span>
                        <a href="{{ route('reports.sales') }}" class="small text-decoration-none">Buka Sales Report &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
