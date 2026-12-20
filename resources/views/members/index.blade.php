@extends('templates.layoutApp')

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Page Members</h1>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Page Members</li>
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
                        <h3 class="card-title">Member List</h3>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createMemberModal">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> MEMBER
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
                                <select id="status-filter" class="form-select form-select-sm" style="width: auto;">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                <input type="text" id="table-filter" class="form-control form-control-sm" placeholder="Filter rows...">
                            </div>
                        </div>

                        <div id="member-table" aria-label="Members"></div>
                        <div id="table-pagination" class="d-flex flex-wrap gap-2 justify-content-end mt-2"></div>
                    </div>
                    <div class="card-footer clearfix">
                        <small class="text-secondary" id="member-count-info">Memuat data member...</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modal')
    @include('members.modal')
@endsection

@push('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/css/tabulator_bootstrap5.min.css" crossorigin="anonymous" />
@endpush

@push('script')
<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@6.6.1/dist/js/tabulator.min.js" crossorigin="anonymous"></script>
<script>
    function deleteMember(id) {
        if (confirm('Yakin ingin menghapus member ini?')) {
            const form = document.createElement('form');
            form.action = "{{ url('members') }}/" + id;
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
        const table = new Tabulator('#member-table', {
            ajaxURL: "{{ route('members.api') }}",
            layout: 'fitColumns',
            filterMode: 'local',
            pagination: 'local',
            paginationElement: document.getElementById('table-pagination'),
            paginationSize: 10,
            paginationSizeSelector: [10, 25, 50, 100],
            movableColumns: true,
            columns: [
                { title: 'ID', field: 'id', width: 80, headerSort: true },
                { title: 'Name', field: 'name' },
                { title: 'Phone', field: 'phone' },
                { title: 'Email', field: 'email' },
                { title: 'Points', field: 'points', width: 100 },
                {
                    title: 'Status',
                    field: 'status',
                    width: 110,
                    formatter: function(cell) {
                        const status = cell.getValue();
                        const badgeClass = status === 'active' ? 'text-bg-success' : 'text-bg-secondary';
                        const label = status === 'active' ? 'Active' : 'Inactive';
                        return `<span class="badge ${badgeClass}">${label}</span>`;
                    },
                },
                {
                    title: 'Aksi',
                    field: 'id',
                    formatter: function(cell) {
                        const id = Number(cell.getValue());
                        const editUrl = "{{ url('members') }}/" + id + "/edit";
                        return `
                            <a href="${editUrl}" class="btn btn-success btn-sm me-1">Edit</a>
                            <button type="button" onclick="deleteMember(${id})" class="btn btn-danger btn-sm">Hapus</button>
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
            const grid = document.getElementById('member-table');
            grid.removeAttribute('aria-owns');
            grid.querySelector('.tabulator-tableholder').setAttribute('role', 'rowgroup');
            grid.querySelector('.tabulator-table').setAttribute('role', 'presentation');
        });

        table.on('dataLoaded', (data) => {
            const info = document.getElementById('member-count-info');
            if (info) info.textContent = `Total ${data.length} member`;
        });

        table.on('dataFiltered', (filters, rows) => {
            const info = document.getElementById('member-count-info');
            if (info) info.textContent = `Menampilkan ${rows.length} member`;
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
                        data.id,
                        data.name,
                        data.phone,
                        data.email,
                        data.address,
                        data.points,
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

        document.getElementById('export-csv').addEventListener('click', () => table.download('csv', 'members.csv'));
        document.getElementById('export-json').addEventListener('click', () => table.download('json', 'members.json'));
        document.getElementById('print-table').addEventListener('click', () => table.print(false, true));
    });
</script>
@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('createMemberModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
</script>
@endif
@endpush
