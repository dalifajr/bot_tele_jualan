@extends('layouts.app')

@section('title', __('Manajemen Produk Saya'))
@section('page_subtitle', __('Produk'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="m3-page-title mb-1">{{ __('Manajemen Katalog Produk') }}</h1>
        <p class="text-secondary small mb-0" style="font-size: 0.92rem;">{{ __('Kelola produk buatan Anda sendiri dan kelola hak akses para worker Anda.') }}</p>
    </div>
    <div>
        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createProductModal">
            <i class="fas fa-plus me-1"></i> {{ __('Buat Produk Baru') }}
        </button>
    </div>
</div>

{{-- Section 1: My Owned Products --}}
<div class="mb-5">
    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-box-open me-2"></i>{{ __('Produk Buatan Saya (Milik Sendiri)') }}</h5>
    
    @if($myProducts->count() > 0)
    <div class="row g-4">
        @foreach($myProducts as $product)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border overflow-hidden h-100" style="border-radius: 20px;">
                <div class="p-3 d-flex justify-content-between align-items-center gap-2 border-bottom" style="background: var(--primary-container); color: var(--on-primary-container); border-color: var(--outline-variant) !important;">
                    <div class="text-truncate min-w-0 flex-grow-1">
                        <h6 class="fw-bold m-0 text-truncate" style="color: var(--on-primary-container);" title="{{ $product->name }}">{{ $product->name }}</h6>
                    </div>
                    <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                        <span class="badge bg-body text-primary border rounded-pill fw-bold">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                        <button class="btn btn-sm btn-tonal text-primary rounded-circle p-0" data-bs-toggle="modal" data-bs-target="#editProductModal{{ $product->id }}" title="{{ __('Edit Info Produk') }}" style="width: 36px; height: 36px;">
                            <i class="fas fa-edit" style="font-size: 0.8rem;"></i>
                        </button>
                        <button class="btn btn-sm btn-tonal text-danger rounded-circle p-0" data-bs-toggle="modal" data-bs-target="#deleteProductModal{{ $product->id }}" title="{{ __('Hapus Produk') }}" style="width: 36px; height: 36px;">
                            <i class="fas fa-trash-alt" style="font-size: 0.8rem;"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="mb-3">
                        <p class="text-muted small mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.5em;" title="{{ $product->description }}">{{ $product->description ?: __('Tidak ada deskripsi produk.') }}</p>
                        
                        <div class="d-flex gap-3 small text-secondary mt-3">
                            <span><i class="fas fa-cubes text-info me-1"></i> <strong>{{ $product->stockUnits()->where('is_sold', false)->count() }}</strong> {{ __('unit ready') }}</span>
                            <span><i class="fas fa-shopping-bag text-success me-1"></i> <strong>{{ $product->stockUnits()->where('is_sold', true)->count() }}</strong> {{ __('unit terjual') }}</span>
                            @if($product->is_vcc)
                                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5"><i class="fas fa-credit-card me-1"></i>{{ __('VCC (:count Layanan)', ['count' => count((array)($product->vcc_services ?? []))]) }}</span>
                            @endif
                        </div>
                    </div>
                    
                    {{-- Workers section --}}
                    <div class="border-top pt-3 mt-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-muted">{{ __('Daftar Worker (:count)', ['count' => $product->workers->count()]) }}</span>
                            <button class="btn btn-sm btn-link text-decoration-none p-0 fw-bold" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#addWorkerModal{{ $product->id }}">
                                <i class="fas fa-user-plus me-1"></i> {{ __('Tambah Worker') }}
                            </button>
                        </div>
                        
                        @if($product->workers->count() > 0)
                            <div class="d-flex flex-column gap-2 max-height-150 overflow-y-auto pr-1">
                                @foreach($product->workers as $worker)
                                <div class="d-flex justify-content-between align-items-center bg-body-tertiary p-2 rounded-3 small">
                                    <div class="d-flex align-items-center gap-2 text-truncate" style="max-width: 70%;">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.7rem; flex-shrink: 0; background: var(--secondary-container); color: var(--on-secondary-container);">
                                            {{ strtoupper(substr($worker->full_name ?? $worker->username ?? 'W', 0, 1)) }}
                                        </div>
                                        <span class="fw-bold text-truncate">{{ $worker->full_name ?? $worker->username }}</span>
                                    </div>
                                    
                                    {{-- Kick button --}}
                                    <form action="{{ route('seller.products.workers.destroy', [$product->id, $worker->id]) }}" method="POST" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-outline-danger border-0 py-0 px-2" title="{{ __('Kick Worker') }}" onclick="confirmAction(event, '{{ __('Yakin ingin menghapus worker ini dari produk Anda? Seluruh stok milik worker tersebut pada produk ini akan dialihkan kepemilikannya ke dompet Anda, namun data uploader asli tetap dipertahankan.') }}')">
                                            <i class="fas fa-user-slash"></i>
                                        </button>
                                    </form>
                                </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small italic m-0">{{ __('Belum ada worker yang ditugaskan.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="text-center py-4 bg-body-tertiary border rounded-4">
        <i class="fas fa-box text-muted mb-2 fs-3"></i>
        <p class="text-muted small mb-0">{{ __('Anda belum pernah membuat produk mandiri apapun.') }}</p>
    </div>
    @endif
</div>

{{-- Section 2: Products Worked By Me --}}
<div class="mb-4">
    <h5 class="fw-bold mb-3 text-info"><i class="fas fa-briefcase me-2"></i>{{ __('Katalog Kerja Saya (Sebagai Worker)') }}</h5>
    
    @if($workedProducts->count() > 0)
    <div class="row g-4">
        @foreach($workedProducts as $product)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border overflow-hidden h-100" style="border-radius: 20px;">
                <div class="p-3 d-flex justify-content-between align-items-center gap-2 border-bottom" style="background: var(--secondary-container); color: var(--on-secondary-container); border-color: var(--outline-variant) !important;">
                    <h6 class="fw-bold m-0 text-truncate min-w-0 flex-grow-1" style="color: var(--on-secondary-container);">{{ $product->name }}</h6>
                    <span class="badge bg-body text-primary border rounded-pill fw-bold flex-shrink-0">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="mb-3">
                        <p class="text-muted small mb-2">{{ Str::limit($product->description ?: __('Tidak ada deskripsi produk.'), 120) }}</p>
                        <div class="small text-muted mb-2">{{ __('Pemilik Produk:') }} <strong>{{ $product->creator->full_name ?? $product->creator->username ?? 'Admin Utama' }}</strong></div>
                        
                        <div class="d-flex gap-3 small text-secondary mt-3">
                            {{-- Filter stok seller ini saja pada produk global --}}
                            <span><i class="fas fa-boxes text-info me-1"></i> {{ __('Stok Anda:') }} <strong>{{ $product->stockUnits()->where('seller_id', Auth::id())->where('is_sold', false)->count() }}</strong> {{ __('unit ready') }}</span>
                        </div>
                    </div>
                    
                    <div class="border-top pt-3 mt-2 text-center">
                        <a href="{{ route('seller.stock.index') }}" class="btn btn-outline-info btn-sm rounded-pill px-4 w-100">
                            <i class="fas fa-plus me-1"></i> {{ __('Unggah Stok Saya') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="text-center py-4 bg-body-tertiary border rounded-4">
        <i class="fas fa-briefcase text-muted mb-2 fs-3"></i>
        <p class="text-muted small mb-0">{{ __('Anda tidak terdaftar sebagai worker pada produk eksternal manapun saat ini.') }}</p>
    </div>
    @endif
</div>

@push('modals')
{{-- Create Product Modal --}}
<div class="modal fade" id="createProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Buat Produk Mandiri Baru') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('seller.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Nama Produk') }}</label>
                        <input type="text" name="name" class="form-control" placeholder="{{ __('Contoh: GitHub Students Pack Premium') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Harga Produk (Rupiah)') }}</label>
                        <div class="input-group">
                            <span class="input-group-text bg-body-tertiary text-muted">Rp</span>
                            <input type="number" name="price" class="form-control" placeholder="70000" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Deskripsi Produk (Opsional)') }}</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="{{ __('Masukkan deskripsi detail mengenai produk digital ini...') }}"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="fas fa-image me-1 text-primary"></i>{{ __('Gambar Produk (Opsional)') }}</label>
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <div class="form-text small">{{ __('Format: JPG, PNG, WebP (maks. 2MB). Jika belum diisi, detail produk akan menggunakan ilustrasi digital.') }}</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="enableWarrantyAdd" name="enable_warranty" value="1">
                        <label class="form-check-label text-muted small fw-bold" for="enableWarrantyAdd">{{ __('Aktifkan garansi?') }}</label>
                    </div>
                    <div class="mb-3" id="warrantyDaysAddContainer" style="display: none;">
                        <label class="form-label text-muted small fw-bold">{{ __('Masa Garansi (Hari)') }}</label>
                        <div class="input-group">
                            <input type="number" name="warranty_days" id="warrantyDaysAdd" class="form-control" placeholder="{{ __('Contoh: 3') }}" min="1" disabled>
                            <span class="input-group-text bg-body-tertiary text-muted">{{ __('hari') }}</span>
                        </div>
                        <div class="form-text small">{{ __('Menahan saldo komisi Anda hingga masa garansi berakhir.') }}</div>
                    </div>

                    <div class="form-check form-switch mb-3 border-top pt-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="isVccAddSeller" name="is_vcc" value="1">
                        <label class="form-check-label text-success small fw-bold" for="isVccAddSeller">
                            <i class="fas fa-credit-card me-1"></i> {{ __('Jadikan Produk VCC?') }}
                        </label>
                    </div>
                    <div id="vccOptionsAddContainerSeller" style="display: none;" class="bg-body-tertiary p-3 rounded-4 mb-3 border">
                        <label class="form-label text-body small fw-bold d-flex justify-content-between align-items-center mb-1">
                            <span>{{ __('Layanan yang Didukung VCC:') }}</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" onclick="toggleAllVccServices('vcc-check-add-seller', true)">{{ __('Pilih Semua') }}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" onclick="toggleAllVccServices('vcc-check-add-seller', false)">{{ __('Kosongkan') }}</button>
                            </div>
                        </label>
                        <div class="row g-2 mt-1">
                            @foreach(\App\Models\BotSetting::getVccServicesList() as $srv)
                                <div class="col-6">
                                    <div class="form-check p-2 bg-body rounded-3 border d-flex align-items-center">
                                        <input class="form-check-input vcc-check-add-seller ms-1 me-2" type="checkbox" name="vcc_services[]" value="{{ $srv }}" id="vccSrvAddSeller_{{ Str::slug($srv) }}">
                                        <label class="form-check-label small fw-semibold text-truncate d-block mb-0" for="vccSrvAddSeller_{{ Str::slug($srv) }}">
                                            {{ $srv }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-text text-muted small mt-2">
                            <i class="fas fa-info-circle"></i> {{ __('Setiap 1 data kartu VCC yang diinput ke stok nantinya akan otomatis di-generate menjadi slot stok untuk setiap layanan yang dipilih (1 layanan = 1 stok).') }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Buat Produk') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add Worker Modals --}}
@foreach($myProducts as $product)
<div class="modal fade" id="addWorkerModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Tambah Worker ke Produk Anda') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('seller.products.workers.store', $product->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3 bg-body-tertiary p-3 rounded-4 border">
                        <p class="mb-1 text-muted small">{{ __('Produk Saya') }}</p>
                        <h6 class="fw-bold text-primary m-0">{{ $product->name }}</h6>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Pilih Seller Mitra (Worker)') }}</label>
                        <select name="user_id" class="form-select" required>
                            <option value="" disabled selected>{{ __('-- Pilih Seller Mitra --') }}</option>
                            @foreach($allSellers as $seller)
                                @if(!$product->workers->contains($seller->id))
                                    <option value="{{ $seller->id }}">{{ $seller->full_name ?? $seller->username }} (ID: {{ $seller->telegram_id }})</option>
                                @endif
                            @endforeach
                        </select>
                        <div class="form-text mt-2 small text-muted">
                            <i class="fas fa-info-circle text-info me-1"></i>
                            {{ __('Worker yang terpilih akan diberi akses untuk ikut mengunggah stok dagang milik mereka sendiri pada produk Anda ini.') }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Tugaskan Worker') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@foreach($myProducts as $product)
{{-- Edit Product Modal --}}
<div class="modal fade" id="editProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Edit Informasi Produk') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('seller.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Nama Produk') }}</label>
                        <input type="text" name="name" class="form-control" value="{{ $product->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Harga Produk (Rupiah)') }}</label>
                        <div class="input-group">
                            <span class="input-group-text bg-body-tertiary text-muted">Rp</span>
                            <input type="number" name="price" class="form-control" value="{{ $product->price }}" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Deskripsi Produk (Opsional)') }}</label>
                        <textarea name="description" class="form-control" rows="3">{{ $product->description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold"><i class="fas fa-image me-1 text-primary"></i>{{ __('Gambar Produk (Opsional)') }}</label>
                        @if($product->image)
                            <div class="d-flex align-items-center gap-2 mb-2 p-2 bg-body-tertiary rounded-3 border">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded border" style="width: 48px; height: 48px; object-fit: cover;">
                                <div class="small">
                                    <span class="d-block fw-semibold text-body">{{ __('Gambar saat ini') }}</span>
                                    <span class="text-muted" style="font-size: 0.72rem;">{{ __('Pilih file baru di bawah jika ingin mengganti') }}</span>
                                </div>
                            </div>
                        @endif
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <div class="form-text small">{{ __('Format: JPG, PNG, WebP (maks. 2MB). Biarkan kosong jika tidak ingin mengubah.') }}</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input toggle-warranty-edit" type="checkbox" role="switch" name="enable_warranty" value="1" id="enableWarrantyEdit{{ $product->id }}" data-target="warrantyDaysEditContainer{{ $product->id }}" {{ $product->warranty_days > 0 ? 'checked' : '' }}>
                        <label class="form-check-label text-muted small fw-bold" for="enableWarrantyEdit{{ $product->id }}">{{ __('Aktifkan garansi?') }}</label>
                    </div>
                    <div class="mb-3" id="warrantyDaysEditContainer{{ $product->id }}" style="display: {{ $product->warranty_days > 0 ? 'block' : 'none' }};">
                        <label class="form-label text-muted small fw-bold">{{ __('Masa Garansi (Hari)') }}</label>
                        <div class="input-group">
                            <input type="number" name="warranty_days" id="warrantyDaysEditInput{{ $product->id }}" class="form-control" value="{{ $product->warranty_days > 0 ? $product->warranty_days : '' }}" min="1" {{ $product->warranty_days > 0 ? '' : 'disabled' }}>
                            <span class="input-group-text bg-body-tertiary text-muted">{{ __('hari') }}</span>
                        </div>
                        <div class="form-text small">{{ __('Menahan saldo komisi Anda hingga masa garansi berakhir.') }}</div>
                    </div>

                    <div class="form-check form-switch mb-3 border-top pt-3">
                        <input class="form-check-input toggle-vcc-edit" type="checkbox" role="switch" id="isVccEditSeller{{ $product->id }}" name="is_vcc" value="1" data-target="vccOptionsEditContainerSeller{{ $product->id }}" {{ $product->is_vcc ? 'checked' : '' }}>
                        <label class="form-check-label text-success small fw-bold" for="isVccEditSeller{{ $product->id }}">
                            <i class="fas fa-credit-card me-1"></i> {{ __('Jadikan Produk VCC?') }}
                        </label>
                    </div>
                    <div id="vccOptionsEditContainerSeller{{ $product->id }}" style="display: {{ $product->is_vcc ? 'block' : 'none' }};" class="bg-body-tertiary p-3 rounded-4 mb-3 border">
                        <label class="form-label text-body small fw-bold d-flex justify-content-between align-items-center mb-1">
                            <span>{{ __('Layanan yang Didukung VCC:') }}</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" onclick="toggleAllVccServices('vcc-check-edit-seller-{{ $product->id }}', true)">{{ __('Pilih Semua') }}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" onclick="toggleAllVccServices('vcc-check-edit-seller-{{ $product->id }}', false)">{{ __('Kosongkan') }}</button>
                            </div>
                        </label>
                        <div class="row g-2 mt-1">
                            @php
                                $sellerCurrentServices = (array)($product->vcc_services ?? []);
                            @endphp
                            @foreach(\App\Models\BotSetting::getVccServicesList() as $srv)
                                <div class="col-6">
                                    <div class="form-check p-2 bg-body rounded-3 border d-flex align-items-center">
                                        <input class="form-check-input vcc-check-edit-seller-{{ $product->id }} ms-1 me-2" type="checkbox" name="vcc_services[]" value="{{ $srv }}" id="vccSrvEditSeller_{{ $product->id }}_{{ Str::slug($srv) }}" {{ in_array($srv, $sellerCurrentServices) ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold text-truncate d-block mb-0" for="vccSrvEditSeller_{{ $product->id }}_{{ Str::slug($srv) }}">
                                            {{ $srv }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-text text-muted small mt-2">
                            <i class="fas fa-info-circle"></i> {{ __('Setiap 1 data kartu VCC yang diinput ke stok nantinya akan otomatis di-generate menjadi slot stok untuk setiap layanan yang dipilih (1 layanan = 1 stok).') }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Simpan Perubahan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Product Modal --}}
<div class="modal fade" id="deleteProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content text-center" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-body p-4">
                <i class="fas fa-exclamation-triangle text-danger mb-3" style="font-size: 3rem;"></i>
                <h5 class="fw-bold">{{ __('Hapus Produk?') }}</h5>
                <p class="text-muted small mb-3">{{ __('Menghapus produk ini akan menghapus semua stok terkait milik Anda secara permanen. Lanjutkan?') }}</p>

                @php
                    $unsoldStockCount = $product->stockUnits()->where('is_sold', false)->count();
                @endphp
                @if($unsoldStockCount > 0)
                <div class="alert alert-warning border-0 rounded-3 text-start small mb-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="fas fa-exclamation-circle text-warning fs-5"></i>
                        <span class="fw-bold">{{ __('Perhatian: Sisa Stok Aktif') }}</span>
                    </div>
                    {{ __('Terdapat') }} <strong>{{ $unsoldStockCount }}</strong> {{ __('sisa stok aktif yang belum terjual. Anda disarankan untuk mengunduh sisa stok tersebut sebelum menghapus produk:') }}
                    <div class="mt-2 text-center">
                        <a href="{{ route('seller.products.export-unsold', $product->id) }}" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                            <i class="fas fa-file-excel me-1"></i> {{ __('Unduh Sisa Stok (.xlsx)') }}
                        </a>
                    </div>
                </div>
                @endif

                <div class="d-flex gap-2 justify-content-center mt-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <form action="{{ route('seller.products.destroy', $product->id) }}" method="POST" class="m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger rounded-pill px-4">{{ __('Ya, Hapus') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

<script>
    document.getElementById('enableWarrantyAdd').addEventListener('change', function() {
        var container = document.getElementById('warrantyDaysAddContainer');
        container.style.display = this.checked ? 'block' : 'none';
        var input = document.getElementById('warrantyDaysAdd');
        if (this.checked) {
            input.removeAttribute('disabled');
            if (input.value === '') {
                input.value = '3';
            }
        } else {
            input.setAttribute('disabled', 'disabled');
            input.value = '';
        }
    });

    document.querySelectorAll('.toggle-warranty-edit').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            var targetId = this.getAttribute('data-target');
            var container = document.getElementById(targetId);
            container.style.display = this.checked ? 'block' : 'none';
            var input = container.querySelector('input[type="number"]');
            if (this.checked) {
                input.removeAttribute('disabled');
                if (input.value === '0' || input.value === '') {
                    input.value = '3';
                }
            } else {
                input.setAttribute('disabled', 'disabled');
                input.value = '';
            }
        });
    });

    // VCC Togglers
    document.getElementById('isVccAddSeller')?.addEventListener('change', function() {
        var container = document.getElementById('vccOptionsAddContainerSeller');
        if (container) container.style.display = this.checked ? 'block' : 'none';
    });

    document.querySelectorAll('.toggle-vcc-edit').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            var targetId = this.getAttribute('data-target');
            var container = document.getElementById(targetId);
            if (container) container.style.display = this.checked ? 'block' : 'none';
        });
    });

    window.toggleAllVccServices = function(className, state) {
        document.querySelectorAll('.' + className).forEach(function(chk) {
            chk.checked = state;
        });
    };

    // Form submission loading spinner handler
    document.querySelectorAll('.modal form').forEach(function(form) {
        form.addEventListener('submit', function() {
            var btn = this.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                var orig = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> {{ __("Memproses...") }}';
                setTimeout(function() {
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }, 6000);
            }
        });
    });
</script>
@endpush
@endsection

@push('styles')
<style>
.max-height-150 {
    max-height: 150px;
}
.overflow-y-auto {
    overflow-y: auto !important;
}
</style>
@endpush
