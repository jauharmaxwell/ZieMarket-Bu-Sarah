<!-- Modal Tambah Product -->
<div class="modal fade" id="createProductModal" tabindex="-1" aria-labelledby="createProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="createProductModalLabel">Tambah Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="product-name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control @error('name') is-invalid @enderror"
                            id="product-name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Masukkan nama produk"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="product-price" class="form-label">Price <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control @error('price') is-invalid @enderror"
                                id="product-price"
                                name="price"
                                value="{{ old('price') }}"
                                min="0"
                                placeholder="0"
                                required
                            >
                            @error('price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="product-stock" class="form-label">Stock <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control @error('stock') is-invalid @enderror"
                                id="product-stock"
                                name="stock"
                                value="{{ old('stock', 0) }}"
                                min="0"
                                placeholder="0"
                                required
                            >
                            @error('stock')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="product-description" class="form-label">Description</label>
                        <textarea
                            class="form-control @error('description') is-invalid @enderror"
                            id="product-description"
                            name="description"
                            rows="3"
                            placeholder="Deskripsi singkat produk (opsional)"
                        >{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-0">
                        <label for="product-image" class="form-label">Product Image</label>
                        <input
                            type="file"
                            class="form-control @error('image') is-invalid @enderror"
                            id="product-image"
                            name="image"
                            accept="image/*"
                        >
                        <div class="form-text">Opsional. Format: JPG, JPEG, PNG, WEBP (maks. 2MB).</div>
                        @error('image')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
