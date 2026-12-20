@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Sales Report</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Sales Report</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('reports.sales') }}" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Dari Tanggal</label>
                        <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $startDate }}">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">Sampai Tanggal</label>
                        <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $endDate }}">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status Transaksi</label>
                        <select id="status" name="status" class="form-select">
                            <option value="completed" @selected($status === 'completed')>Completed</option>
                            <option value="pending" @selected($status === 'pending')>Pending</option>
                            <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
                            <option value="all" @selected($status === 'all')>Semua Status</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1" aria-hidden="true"></i> Filter
                        </button>
                        <a
                            href="{{ route('reports.sales', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $status, 'export' => 'csv']) }}"
                            class="btn btn-outline-secondary"
                        >
                            <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> CSV
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                            <i class="bi bi-printer" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3>Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</h3>
                        <p>Total Pendapatan</p>
                    </div>
                    <i class="small-box-icon bi bi-cash-stack" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3>{{ $summary['total_transactions'] }}</h3>
                        <p>Total Transaksi</p>
                    </div>
                    <i class="small-box-icon bi bi-receipt" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-warning">
                    <div class="inner">
                        <h3>{{ $summary['total_items_sold'] }}</h3>
                        <p>Total Item Terjual</p>
                    </div>
                    <i class="small-box-icon bi bi-box-seam" aria-hidden="true"></i>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box text-bg-info">
                    <div class="inner">
                        <h3>Rp {{ number_format($summary['average_transaction'], 0, ',', '.') }}</h3>
                        <p>Rata-rata Transaksi</p>
                    </div>
                    <i class="small-box-icon bi bi-graph-up" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Produk Terlaris (Data Aktual)</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Produk</th>
                                        <th class="text-center">Qty Terjual</th>
                                        <th class="text-end">Total Penjualan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($topProducts as $index => $item)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $item->product_name }}</td>
                                            <td class="text-center">{{ $item->total_qty }}</td>
                                            <td class="text-end">Rp {{ number_format($item->total_sales, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-secondary py-3">Belum ada data penjualan pada periode ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Ringkasan Metode Pembayaran</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Metode</th>
                                        <th class="text-center">Transaksi</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($paymentBreakdown as $row)
                                        <tr>
                                            <td>{{ strtoupper($row['method']) }}</td>
                                            <td class="text-center">{{ $row['count'] }}</td>
                                            <td class="text-end">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-secondary py-3">Belum ada transaksi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Daftar Transaksi ({{ $startDate }} s/d {{ $endDate }})</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice</th>
                                <th>Tanggal</th>
                                <th>Member</th>
                                <th>Kasir</th>
                                <th class="text-center">Item</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td>
                                        <a href="{{ route('transactions.show', $transaction) }}">{{ $transaction->invoice_number }}</a>
                                    </td>
                                    <td>{{ $transaction->transaction_date?->format('d M Y H:i') }}</td>
                                    <td>{{ $transaction->member?->name ?? 'Umum (Guest)' }}</td>
                                    <td>{{ $transaction->user?->name ?? '-' }}</td>
                                    <td class="text-center">{{ $transaction->items_count }}</td>
                                    <td>{{ strtoupper($transaction->payment_method) }}</td>
                                    <td>
                                        @php
                                            $badge = match ($transaction->status) {
                                                'completed' => 'text-bg-success',
                                                'pending' => 'text-bg-warning',
                                                default => 'text-bg-danger',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }}">{{ ucfirst($transaction->status) }}</span>
                                    </td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-secondary py-4">Tidak ada transaksi sesuai filter.</td>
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
