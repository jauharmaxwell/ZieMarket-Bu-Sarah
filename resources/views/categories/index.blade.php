@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Page Categories</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Page Categories</li>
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
                        <h3 class="card-title">Category List</h3>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> CATEGORY
                        </button>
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
                                <input type="text" id="table-filter" class="form-control form-control-sm" placeholder="Filter rows...">
                            </div>
                        </div>

                        <div id="category-table" aria-label="Categories"></div>
                        <div id="table-pagination" class="d-flex flex-wrap gap-2 justify-content-end mt-2"></div>
                    </div>
                    <div class="card-footer clearfix">
                        <small class="text-secondary" id="category-count-info">Memuat data kategori...</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modal')
    @include('categories.modal')
@endsection

@push('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/css/tabulator_bootstrap5.min.css" crossorigin="anonymous" />
@endpush

@push('script')
<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/js/tabulator.min.js" crossorigin="anonymous"></script>
<script>
    function deleteCategory(id) {
        if (confirm('Yakin ingin menghapus kategori ini?')) {
            const form = document.createElement('form');
            form.action = "{{ url('categories') }}/" + id;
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
        const table = new Tabulator('#category-table', {
            ajaxURL: "{{ route('categories.api') }}",
            layout: 'fitColumns',
            filterMode: 'local',
            pagination: 'local',
            paginationElement: document.getElementById('table-pagination'),
            paginationSize: 10,
            paginationSizeSelector: [10, 25, 50, 100],
            movableColumns: true,
            columns: [
                { title: 'ID', field: 'id', width: 80, headerSort: true },
                { title: 'Category Name', field: 'name' },
                { title: 'Slug', field: 'slug' },
                { title: 'Description', field: 'description' },
                {
                    title: 'Aksi',
                    field: 'id',
                    formatter: function(cell) {
                        const id = Number(cell.getValue());
                        const editUrl = "{{ url('categories') }}/" + id + "/edit";
                        return `
                            <a href="${editUrl}" class="btn btn-success btn-sm me-1">Edit</a>
                            <button type="button" onclick="deleteCategory(${id})" class="btn btn-danger btn-sm">Hapus</button>
                        `;
                    },
                    headerSort: false,
                    download: false,
                    print: false,
                    borderless: true,
                    width: 180,
                    hozAlign: 'center',
                },
            ],
        });

        table.on('tableBuilt', () => {
            const grid = document.getElementById('category-table');
            grid.removeAttribute('aria-owns');
            grid.querySelector('.tabulator-tableholder').setAttribute('role', 'rowgroup');
            grid.querySelector('.tabulator-table').setAttribute('role', 'presentation');
        });

        table.on('dataLoaded', (data) => {
            const info = document.getElementById('category-count-info');
            if (info) info.textContent = `Total ${data.length} kategori`;
        });

        table.on('dataFiltered', (filters, rows) => {
            const info = document.getElementById('category-count-info');
            if (info) info.textContent = `Menampilkan ${rows.length} kategori`;
        });

        table.on('renderComplete', () => {
            document.querySelectorAll('#table-pagination button').forEach((button) => {
                button.classList.add('btn', 'btn-sm', 'btn-outline-secondary');
            });
        });

        document.getElementById('table-filter').addEventListener('input', () => {
            const query = document.getElementById('table-filter').value.trim().toLowerCase();
            table.clearFilter();
            if (query) {
                table.setFilter((data) => {
                    const haystack = [
                        data.id,
                        data.name,
                        data.slug,
                        data.description,
                    ].join(' ').toLowerCase();
                    return haystack.includes(query);
                });
            }
        });

        document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'categories.csv'));
        document.getElementById('export-json').addEventListener('click', () => table.download('json', 'categories.json'));
        document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
    });
</script>
@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('createCategoryModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
</script>
@endif
@endpush
