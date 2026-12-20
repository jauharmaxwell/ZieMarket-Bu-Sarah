@extends('templates.layoutApp')

@section('content')
<!--begin::App Content Header-->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Page Products</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Page Products</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
    <div class="container-fluid">
        @include('templates.alerts')
        <div class="row">
            <div class="col-12">
                <!--begin::Card-->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Product List</h3>
                        <!-- Tombol Tambah Product / Modal (Langkah 16) -->
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createProductModal">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> PRODUCT
                        </button>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <!-- Filter dan Tombol Export -->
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
                                <select id="stock-filter" class="form-select form-select-sm" style="width: auto;">
                                    <option value="">All Stock</option>
                                    <option value="available">In Stock (&gt; 0)</option>
                                    <option value="low">Low Stock (&le; 10)</option>
                                    <option value="empty">Out of Stock (0)</option>
                                </select>
                                <input type="text" id="table-filter" class="form-control form-control-sm" placeholder="Filter rows...">
                            </div>
                        </div>
                        
                        <!-- Elemen Tabulator -->
                        <div id="product-table" aria-label="Products"></div>

                        <!-- Custom Pagination Tabulator -->
                        <div id="table-pagination" class="d-flex flex-wrap gap-2 justify-content-end mt-2"></div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer clearfix">
                        <small class="text-secondary" id="product-count-info">Memuat data produk...</small>
                    </div>
                </div>
                <!--end::Card-->
            </div>
        </div>
    </div>
</div>
<!--end::App Content-->
@endsection

@section('modal')
    @include('products.modal')
@endsection

@push('style')
<!-- Tabulator CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/css/tabulator_bootstrap5.min.css" crossorigin="anonymous" />
@endpush

@push('script')
<!-- Tabulator JS -->
<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/js/tabulator.min.js" crossorigin="anonymous"></script>
<script>
    // Fungsi hapus global
    function deleteProduct(id) {
        if(confirm('Yakin ingin menghapus produk ini?')) {
            let form = document.createElement('form');
            form.action = "{{ url('products') }}/" + id;
            form.method = 'POST';
            
            let csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            form.appendChild(csrf);

            let method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'DELETE';
            form.appendChild(method);

            document.body.appendChild(form);
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const table = new Tabulator('#product-table', {
            ajaxURL: "{{ route('products.api') }}", // Mengambil data langsung dari Route JSON Laravel
            layout: 'fitColumns',
            filterMode: 'local',
            pagination: 'local',
            paginationElement: document.getElementById('table-pagination'),
            paginationSize: 10,
            paginationSizeSelector: [10, 25, 50, 100],
            movableColumns: true,
            columns: [
                {
                    title: 'ID',
                    field: 'id',
                    width: 80,
                    headerSort: true
                },
                {
                    title: 'Product Name',
                    field: 'name',
                },
                {
                    title: 'Price',
                    field: 'price',
                    formatter: function(cell) {
                        return 'Rp ' + Number(cell.getValue() ?? 0).toLocaleString('id-ID');
                    },
                },
                {
                    title: 'Stock',
                    field: 'stock',
                    width: 120,
                },
                {
                    title: 'Aksi',
                    field: 'id',
                    formatter: function(cell) {
                        var id = cell.getValue();
                        var editUrl = "{{ url('products') }}/" + id + "/edit";
                        return `
                            <a href="${editUrl}" class="btn btn-success btn-sm me-1">Edit</a>
                            <button type="button" onclick="deleteProduct(${id})" class="btn btn-danger btn-sm">Hapus</button>
                        `;
                    },
                    headerSort: false,
                    download: false,
                    print: false,
                    borderless: true,
                    width: 200,
                    hozAlign: 'center',
                }
            ],
        });

        table.on('tableBuilt', () => {
            const grid = document.getElementById('product-table');
            grid.removeAttribute('aria-owns');
            grid.querySelector('.tabulator-tableholder').setAttribute('role', 'rowgroup');
            grid.querySelector('.tabulator-table').setAttribute('role', 'presentation');
        });

        table.on('dataLoaded', (data) => {
            const info = document.getElementById('product-count-info');
            if (info) info.textContent = `Total ${data.length} produk`;

            const urlParams = new URLSearchParams(window.location.search);
            const q = urlParams.get('q');
            if (q) {
                const filterInput = document.getElementById('table-filter');
                filterInput.value = q;
                applyFilters();
            }
        });

        table.on('dataFiltered', (filters, rows) => {
            const info = document.getElementById('product-count-info');
            if (info) info.textContent = `Menampilkan ${rows.length} produk`;
        });

        table.on('renderComplete', () => {
            document.querySelectorAll('#table-pagination button').forEach((button) => {
                button.classList.add('btn', 'btn-sm', 'btn-outline-secondary');
            });
        });

        function applyFilters() {
            const query = document.getElementById('table-filter').value.trim().toLowerCase();
            const stockFilter = document.getElementById('stock-filter').value;

            table.clearFilter();

            table.setFilter((data) => {
                let matchesQuery = true;
                if (query) {
                    const haystack = [
                        data.id,
                        data.name,
                        data.price,
                        data.stock,
                        data.description
                    ].join(' ').toLowerCase();
                    matchesQuery = haystack.includes(query);
                }

                let matchesStock = true;
                const stock = Number(data.stock ?? 0);
                if (stockFilter === 'available') matchesStock = stock > 0;
                if (stockFilter === 'low') matchesStock = stock > 0 && stock <= 10;
                if (stockFilter === 'empty') matchesStock = stock === 0;

                return matchesQuery && matchesStock;
            });
        }

        document.getElementById('table-filter').addEventListener('input', applyFilters);
        document.getElementById('stock-filter').addEventListener('change', applyFilters);

        document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'products.csv'));
        document.getElementById('export-json').addEventListener('click', () => table.download('json', 'products.json'));
        document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
    });
</script>
@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('createProductModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
</script>
@endif
@endpush