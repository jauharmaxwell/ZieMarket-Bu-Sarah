<!-- Modal Tambah User -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="createUserModalLabel">Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="user-name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control @error('name') is-invalid @enderror"
                            id="user-name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Masukkan nama user"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="user-email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            id="user-email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="user@ziemarket.test"
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="user-role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="user-role" name="role" required>
                            <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                            <option value="cashier" @selected(old('role') === 'cashier')>Cashier</option>
                            <option value="staff" @selected(old('role', 'staff') === 'staff')>Staff</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="user-password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                id="user-password"
                                name="password"
                                minlength="8"
                                placeholder="Min. 8 karakter"
                                required
                            >
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-0">
                            <label for="user-password-confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input
                                type="password"
                                class="form-control"
                                id="user-password-confirmation"
                                name="password_confirmation"
                                minlength="8"
                                placeholder="Ulangi password"
                                required
                            >
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
