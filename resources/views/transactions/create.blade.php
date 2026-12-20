@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">New Order / Transaction</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('transactions.index') }}">Transactions</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Order</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        @include('templates.alerts')
        <form action="{{ route('transactions.store') }}" method="POST" id="order-form">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">Item Belanja</h3>
                            <button type="button" id="add-item-row" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Baris Produk
                            </button>
                        </div>
                        <div class="card-body">
                            @if ($products->isEmpty())
                                <div class="alert alert-warning mb-0">
                                    Belum ada produk dengan stok tersedia. Silakan tambah stok di menu <a href="{{ route('products.index') }}">Products</a>.
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0" id="order-items-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 45%">Produk</th>
                                                <th style="width: 18%">Harga</th>
                                                <th style="width: 15%">Qty</th>
                                                <th style="width: 17%">Subtotal</th>
                                                <th style="width: 5%">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="order-items-body">
                                            @php
                                                $oldItems = old('items', [['product_id' => '', 'quantity' => 1]]);
                                            @endphp
                                            @foreach ($oldItems as $index => $oldItem)
                                                <tr class="order-item-row">
                                                    <td>
                                                        <select name="items[{{ $index }}][product_id]" class="form-select product-select" required>
                                                            <option value="" data-price="0" data-stock="0">-- Pilih Produk --</option>
                                                            @foreach ($products as $product)
                                                                <option
                                                                    value="{{ $product->id }}"
                                                                    data-price="{{ $product->price }}"
                                                                    data-stock="{{ $product->stock }}"
                                                                    @selected((string) ($oldItem['product_id'] ?? '') === (string) $product->id)
                                                                >
                                                                    {{ $product->name }} (Stok: {{ $product->stock }} - Rp {{ number_format($product->price, 0, ',', '.') }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td class="item-price text-end">Rp 0</td>
                                                    <td>
                                                        <input
                                                            type="number"
                                                            name="items[{{ $index }}][quantity]"
                                                            class="form-control item-qty"
                                                            min="1"
                                                            value="{{ $oldItem['quantity'] ?? 1 }}"
                                                            required
                                                        >
                                                    </td>
                                                    <td class="item-subtotal text-end fw-semibold">Rp 0</td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-outline-danger btn-sm remove-item-row" title="Hapus baris">
                                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Ringkasan & Pembayaran</h3>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="transaction-user" class="form-label">Kasir / User</label>
                                <select name="user_id" id="transaction-user" class="form-select">
                                    <option value="">-- Pilih Kasir --</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>
                                            {{ $user->name }} ({{ ucfirst($user->role ?? 'staff') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="transaction-member" class="form-label">Member / Pelanggan</label>
                                <select name="member_id" id="transaction-member" class="form-select">
                                    <option value="">Umum (Guest)</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->id }}" @selected((string) old('member_id') === (string) $member->id)>
                                            {{ $member->name }} ({{ $member->phone }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="transaction-payment-method" class="form-label">Metode Bayar <span class="text-danger">*</span></label>
                                    <select name="payment_method" id="transaction-payment-method" class="form-select" required>
                                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                                        <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer</option>
                                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="transaction-status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select name="status" id="transaction-status" class="form-select" required>
                                        <option value="completed" @selected(old('status', 'completed') === 'completed')>Completed</option>
                                        <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                                    </select>
                                </div>
                            </div>

                            <div class="border rounded p-3 mb-3 bg-body-tertiary">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-secondary">Total Belanja</span>
                                    <strong class="fs-5 text-primary" id="grand-total-display">Rp 0</strong>
                                </div>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="paid-amount-input" class="form-label mb-0">Jumlah Bayar</label>
                                        <button type="button" id="exact-payment-btn" class="btn btn-link btn-sm p-0 text-decoration-none">Uang Pas</button>
                                    </div>
                                    <input
                                        type="number"
                                        name="paid_amount"
                                        id="paid-amount-input"
                                        class="form-control"
                                        min="0"
                                        value="{{ old('paid_amount', 0) }}"
                                    >
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-secondary">Kembalian</span>
                                    <strong id="change-display">Rp 0</strong>
                                </div>
                            </div>

                            <div class="mb-0">
                                <label for="transaction-notes" class="form-label">Catatan</label>
                                <textarea name="notes" id="transaction-notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-between">
                            <a href="{{ route('transactions.index') }}" class="btn btn-secondary">History</a>
                            <button type="submit" class="btn btn-primary" @disabled($products->isEmpty())>
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i> Simpan Transaksi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('script')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.getElementById('order-items-body');
        const addBtn = document.getElementById('add-item-row');
        const paidInput = document.getElementById('paid-amount-input');
        const exactBtn = document.getElementById('exact-payment-btn');
        const grandTotalEl = document.getElementById('grand-total-display');
        const changeEl = document.getElementById('change-display');

        let rowIndex = {{ count(old('items', [['product_id' => '', 'quantity' => 1]])) }};
        let currentGrandTotal = 0;

        const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

        function recalculateTotals() {
            currentGrandTotal = 0;
            document.querySelectorAll('.order-item-row').forEach((row) => {
                const select = row.querySelector('.product-select');
                const qtyInput = row.querySelector('.item-qty');
                const selectedOption = select.options[select.selectedIndex];
                const price = Number(selectedOption?.dataset.price || 0);
                const stock = Number(selectedOption?.dataset.stock || 0);
                const qty = Math.max(1, Number(qtyInput.value || 1));

                if (stock > 0) {
                    qtyInput.max = stock;
                } else {
                    qtyInput.removeAttribute('max');
                }

                const subtotal = price * qty;
                currentGrandTotal += subtotal;

                row.querySelector('.item-price').textContent = formatRupiah(price);
                row.querySelector('.item-subtotal').textContent = formatRupiah(subtotal);
            });

            grandTotalEl.textContent = formatRupiah(currentGrandTotal);
            const paid = Number(paidInput.value || 0);
            changeEl.textContent = formatRupiah(Math.max(0, paid - currentGrandTotal));
        }

        function bindRowEvents(row) {
            row.querySelector('.product-select').addEventListener('change', recalculateTotals);
            row.querySelector('.item-qty').addEventListener('input', recalculateTotals);
            row.querySelector('.remove-item-row').addEventListener('click', () => {
                if (document.querySelectorAll('.order-item-row').length > 1) {
                    row.remove();
                    recalculateTotals();
                }
            });
        }

        if (tbody) {
            document.querySelectorAll('.order-item-row').forEach(bindRowEvents);

            addBtn?.addEventListener('click', () => {
                const templateRow = document.querySelector('.order-item-row');
                const newRow = templateRow.cloneNode(true);
                newRow.querySelector('.product-select').name = `items[${rowIndex}][product_id]`;
                newRow.querySelector('.product-select').selectedIndex = 0;
                newRow.querySelector('.item-qty').name = `items[${rowIndex}][quantity]`;
                newRow.querySelector('.item-qty').value = 1;
                newRow.querySelector('.item-price').textContent = 'Rp 0';
                newRow.querySelector('.item-subtotal').textContent = 'Rp 0';
                rowIndex++;

                tbody.appendChild(newRow);
                bindRowEvents(newRow);
                recalculateTotals();
            });
        }

        paidInput?.addEventListener('input', recalculateTotals);
        exactBtn?.addEventListener('click', () => {
            paidInput.value = currentGrandTotal;
            recalculateTotals();
        });

        recalculateTotals();
    });
</script>
@endpush
