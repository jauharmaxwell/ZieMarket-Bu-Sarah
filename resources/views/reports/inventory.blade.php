@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Inventory &amp; Stock Report</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Inventory Report</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3>{{ $summary['total_products'] }}</h3>
                        <p>Total Produk</p>
                    </div>
                    <i class="small-box-icon bi bi-boxes" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3>{{ number_format($summary['total_stock_units'], 0, ',', '.') }}</h3>
                        <p>Total Unit Stok</p>
                    </div>
                    <i class="small-box-icon bi bi-stack" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-warning">
                    <div class="inner">
                        <h3>{{ $summary['low_stock_count'] }} / {{ $summary['out_of_stock_count'] }}</h3>
                        <p>Menipis / Habis</p>
                    </div>
                    <i class="small-box-icon bi bi-exclamation-triangle" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-info">
                    <div class="inner">
                        <h3>Rp {{ number_format($summary['inventory_value'], 0, ',', '.') }}</h3>
                        <p>Total Nilai Inventori</p>
                    </div>
                    <i class="small-box-icon bi bi-currency-dollar" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title">Laporan Stok Produk Aktual</h3>
                <form action="{{ route('reports.inventory') }}" method="GET" class="d-flex gap-2 align-items-center">
                    <select name="stock_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" @selected($stockStatus === 'all')>Semua Stok</option>
                        <option value="available" @selected($stockStatus === 'available')>Tersedia (&gt; 0)</option>
                        <option value="low" @selected($stockStatus === 'low')>Stok Menipis (&le; 10)</option>
                        <option value="empty" @selected($stockStatus === 'empty')>Stok Habis (0)</option>
                    </select>
                    <a href="{{ route('reports.inventory', ['stock_status' => $stockStatus, 'export' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> CSV
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer me-1" aria-hidden="true"></i> Print
                    </button>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Nama Produk</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-center">Stok Saat Ini</th>
                                <th class="text-center">Total Terjual</th>
                                <th class="text-end">Nilai Inventori</th>
                                <th>Status Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($products as $product)
                                <tr>
                                    <td>{{ $product->id }}</td>
                                    <td>
                                        <a href="{{ route('products.edit', $product) }}">{{ $product->name }}</a>
                                    </td>
                                    <td class="text-end">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                    <td class="text-center fw-semibold">{{ $product->stock }}</td>
                                    <td class="text-center">{{ (int) ($product->sold_qty ?? 0) }}</td>
                                    <td class="text-end">Rp {{ number_format($product->price * $product->stock, 0, ',', '.') }}</td>
                                    <td>
                                        @if ($product->stock === 0)
                                            <span class="badge text-bg-danger">Out of Stock</span>
                                        @elseif ($product->stock <= 10)
                                            <span class="badge text-bg-warning">Low Stock</span>
                                        @else
                                            <span class="badge text-bg-success">Available</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-secondary py-4">Tidak ada produk untuk filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
