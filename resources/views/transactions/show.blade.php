@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Detail Transaksi</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('transactions.index') }}">Transactions</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $transaction->invoice_number }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        @include('templates.alerts')
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h3 class="card-title mb-0">{{ $transaction->invoice_number }}</h3>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-printer me-1" aria-hidden="true"></i> Print
                            </button>
                            <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Tanggal:</strong> {{ $transaction->transaction_date?->format('d M Y H:i') }}</p>
                                <p class="mb-1"><strong>Member:</strong> {{ $transaction->member?->name ?? 'Umum (Guest)' }}</p>
                                <p class="mb-0"><strong>Kasir:</strong> {{ $transaction->user?->name ?? '-' }}</p>
                            </div>
                            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                                @php
                                    $statusBadges = [
                                        'completed' => 'text-bg-success',
                                        'pending' => 'text-bg-warning',
                                        'cancelled' => 'text-bg-danger',
                                    ];
                                @endphp
                                <p class="mb-1">
                                    <strong>Status:</strong>
                                    <span class="badge {{ $statusBadges[$transaction->status] ?? 'text-bg-secondary' }}">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </p>
                                <p class="mb-1"><strong>Metode Pembayaran:</strong> {{ strtoupper($transaction->payment_method) }}</p>
                                <p class="mb-0"><strong>Catatan:</strong> {{ $transaction->notes ?: '-' }}</p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 60px">#</th>
                                        <th>Produk</th>
                                        <th class="text-end">Harga</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                        @if ($transaction->status === 'pending')
                                            <th class="text-center" style="width: 90px">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($transaction->items as $index => $item)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $item->product_name }}</td>
                                            <td class="text-end">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                            <td class="text-center">{{ $item->quantity }}</td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                            @if ($transaction->status === 'pending')
                                                <td class="text-center">
                                                    <form action="{{ route('transactions.items.destroy', [$transaction, $item]) }}" method="POST" onsubmit="return confirm('Hapus item ini dari transaksi?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" @disabled($transaction->items->count() <= 1)>
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="{{ $transaction->status === 'pending' ? 4 : 4 }}" class="text-end">Total Belanja</th>
                                        <th class="text-end text-primary fs-5">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</th>
                                        @if ($transaction->status === 'pending')
                                            <th></th>
                                        @endif
                                    </tr>
                                    <tr>
                                        <th colspan="4" class="text-end">Jumlah Bayar</th>
                                        <th class="text-end">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</th>
                                        @if ($transaction->status === 'pending')
                                            <th></th>
                                        @endif
                                    </tr>
                                    <tr>
                                        <th colspan="4" class="text-end">Kembalian</th>
                                        <th class="text-end">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</th>
                                        @if ($transaction->status === 'pending')
                                            <th></th>
                                        @endif
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        @if ($transaction->status === 'pending')
                            <hr>
                            <h5 class="mb-3">Tambah Item ke Transaksi Pending</h5>
                            <form action="{{ route('transactions.items.store', $transaction) }}" method="POST" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-7">
                                    <label for="add-item-product" class="form-label">Produk</label>
                                    <select name="product_id" id="add-item-product" class="form-select" required>
                                        <option value="">-- Pilih Produk --</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}">
                                                {{ $product->name }} (Stok: {{ $product->stock }} - Rp {{ number_format($product->price, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="add-item-qty" class="form-label">Qty</label>
                                    <input type="number" name="quantity" id="add-item-qty" class="form-control" min="1" value="1" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Tambah</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Kelola Status & Pembayaran</h3>
                    </div>
                    <form action="{{ route('transactions.update', $transaction) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="edit-status" class="form-label">Status</label>
                                <select name="status" id="edit-status" class="form-select" required>
                                    <option value="completed" @selected(old('status', $transaction->status) === 'completed')>Completed</option>
                                    <option value="pending" @selected(old('status', $transaction->status) === 'pending')>Pending</option>
                                    <option value="cancelled" @selected(old('status', $transaction->status) === 'cancelled')>Cancelled</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="edit-payment-method" class="form-label">Metode Pembayaran</label>
                                <select name="payment_method" id="edit-payment-method" class="form-select" required>
                                    <option value="cash" @selected(old('payment_method', $transaction->payment_method) === 'cash')>Cash</option>
                                    <option value="transfer" @selected(old('payment_method', $transaction->payment_method) === 'transfer')>Transfer</option>
                                    <option value="qris" @selected(old('payment_method', $transaction->payment_method) === 'qris')>QRIS</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="edit-paid-amount" class="form-label">Jumlah Bayar</label>
                                <input
                                    type="number"
                                    name="paid_amount"
                                    id="edit-paid-amount"
                                    class="form-control"
                                    min="0"
                                    value="{{ old('paid_amount', $transaction->paid_amount) }}"
                                >
                            </div>

                            <div class="mb-0">
                                <label for="edit-notes" class="form-label">Catatan</label>
                                <textarea name="notes" id="edit-notes" class="form-control" rows="3">{{ old('notes', $transaction->notes) }}</textarea>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1" aria-hidden="true"></i> Update Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
