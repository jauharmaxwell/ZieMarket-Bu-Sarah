@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Transaction History</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Transaction History</li>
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
            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Daftar Transaksi</h3>
                        <a href="{{ route('transactions.create') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> NEW ORDER
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div class="d-flex gap-2">
                                <button id="export-csv" type="button" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> Export CSV
                                </button>
                                <button id="export-json" type="button" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-filetype-json me-1" aria-hidden="true"></i> Export JSON
                                </button>
                                <button id="print-table" type="button" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-printer me-1" aria-hidden="true"></i> Print
                                </button>
                            </div>
                            <div class="d-flex gap-2 align-items-center">
                                <select id="status-filter" class="form-select form-select-sm" style="width: auto;">
                                    <option value="">All Status</option>
                                    <option value="completed">Completed</option>
                                    <option value="pending">Pending</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                                <input type="text" id="table-filter" class="form-control form-control-sm" placeholder="Filter rows...">
                            </div>
                        </div>

                        <div id="transaction-table" aria-label="Transactions"></div>
                        <div id="table-pagination" class="d-flex flex-wrap gap-2 justify-content-end mt-2"></div>
                    </div>
                    <div class="card-footer clearfix">
                        <small class="text-secondary" id="transaction-count-info">Memuat data transaksi...</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/css/tabulator_bootstrap5.min.css" crossorigin="anonymous" />
@endpush

@push('script')
<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/js/tabulator.min.js" crossorigin="anonymous"></script>
<script>
    function deleteTransaction(id) {
        if (confirm('Yakin ingin menghapus transaksi ini?')) {
            const form = document.createElement('form');
            form.action = "{{ url('transactions') }}/" + id;
            form.method = 'POST';

            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            form.appendChild(csrf);

            const method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'DELETE';
            form.appendChild(method);

            document.body.appendChild(form);
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const table = new Tabulator('#transaction-table', {
            ajaxURL: "{{ route('transactions.api') }}",
            layout: 'fitColumns',
            filterMode: 'local',
            pagination: 'local',
            paginationElement: document.getElementById('table-pagination'),
            paginationSize: 10,
            paginationSizeSelector: [10, 25, 50, 100],
            movableColumns: true,
            columns: [
                { title: 'Invoice', field: 'invoice_number', minWidth: 160 },
                { title: 'Tanggal', field: 'transaction_date', width: 145 },
                { title: 'Member', field: 'member_name' },
                { title: 'Kasir', field: 'cashier_name' },
                { title: 'Items', field: 'items_count', width: 85, hozAlign: 'center' },
                {
                    title: 'Metode',
                    field: 'payment_method',
                    width: 105,
                    formatter: (cell) => String(cell.getValue() ?? '').toUpperCase(),
                },
                {
                    title: 'Total',
                    field: 'total_amount',
                    formatter: (cell) => 'Rp ' + Number(cell.getValue() ?? 0).toLocaleString('id-ID'),
                },
                {
                    title: 'Status',
                    field: 'status',
                    width: 115,
                    formatter: function(cell) {
                        const status = cell.getValue();
                        const badges = {
                            completed: 'text-bg-success',
                            pending: 'text-bg-warning',
                            cancelled: 'text-bg-danger',
                        };
                        const badgeClass = badges[status] || 'text-bg-secondary';
                        const label = status ? status.charAt(0).toUpperCase() + status.slice(1) : '-';
                        return `<span class="badge ${badgeClass}">${label}</span>`;
                    },
                },
                {
                    title: 'Aksi',
                    field: 'id',
                    formatter: function(cell) {
                        const id = Number(cell.getValue());
                        const showUrl = "{{ url('transactions') }}/" + id;
                        return `
                            <a href="${showUrl}" class="btn btn-info btn-sm me-1 text-white">Detail</a>
                            <button type="button" onclick="deleteTransaction(${id})" class="btn btn-danger btn-sm">Hapus</button>
                        `;
                    },
                    headerSort: false,
                    download: false,
                    print: false,
                    borderless: true,
                    width: 170,
                    hozAlign: 'center',
                },
            ],
        });

        table.on('tableBuilt', () => {
            const grid = document.getElementById('transaction-table');
            grid.removeAttribute('aria-owns');
            grid.querySelector('.tabulator-tableholder').setAttribute('role', 'rowgroup');
            grid.querySelector('.tabulator-table').setAttribute('role', 'presentation');
        });

        table.on('dataLoaded', (data) => {
            const info = document.getElementById('transaction-count-info');
            if (info) info.textContent = `Total ${data.length} transaksi`;
        });

        table.on('dataFiltered', (filters, rows) => {
            const info = document.getElementById('transaction-count-info');
            if (info) info.textContent = `Menampilkan ${rows.length} transaksi`;
        });

        table.on('renderComplete', () => {
            document.querySelectorAll('#table-pagination button').forEach((button) => {
                button.classList.add('btn', 'btn-sm', 'btn-outline-secondary');
            });
        });

        function applyFilters() {
            const query = document.getElementById('table-filter').value.trim().toLowerCase();
            const statusFilter = document.getElementById('status-filter').value;

            table.clearFilter();

            table.setFilter((data) => {
                let matchesQuery = true;
                if (query) {
                    const haystack = [
                        data.invoice_number,
                        data.transaction_date,
                        data.member_name,
                        data.cashier_name,
                        data.payment_method,
                        data.total_amount,
                        data.status,
                    ].join(' ').toLowerCase();
                    matchesQuery = haystack.includes(query);
                }

                const matchesStatus = !statusFilter || data.status === statusFilter;

                return matchesQuery && matchesStatus;
            });
        }

        document.getElementById('table-filter').addEventListener('input', applyFilters);
        document.getElementById('status-filter').addEventListener('change', applyFilters);

        document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'transactions.csv'));
        document.getElementById('export-json').addEventListener('click', () => table.download('json', 'transactions.json'));
        document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
    });
</script>
@endpush
