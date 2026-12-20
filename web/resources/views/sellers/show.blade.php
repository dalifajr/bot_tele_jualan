@extends('layouts.app')

@section('title', ($seller->full_name ?? $seller->username) . ' - ' . __('Profil Seller'))
@section('page_subtitle', __('Profil Seller'))
@section('meta_description', __('Lihat profil toko dan katalog produk dari :seller', ['seller' => $seller->full_name ?? $seller->username]))

@push('styles')
<style>
    .lift-hover {
        transition: transform 0.25s ease, border-color 0.25s ease;
    }
    .lift-hover:hover {
        transform: translateY(-2px);
        border-color: var(--primary) !important;
    }
    .hero-banner-seller {
        background: var(--primary-container);
        color: var(--on-primary-container);
        border: 1px solid var(--outline-variant);
        border-radius: 24px;
        position: relative;
        overflow: hidden;
    }
    .hero-pattern {
        position: absolute;
        top: 0; right: 0; bottom: 0; left: 0;
        opacity: 0.08;
        background-image: radial-gradient(var(--on-primary-container) 1.5px, transparent 1.5px);
        background-size: 22px 22px;
        pointer-events: none;
    }
    .hero-circle-1 {
        position: absolute;
        top: -60px; right: -60px;
        width: 300px; height: 300px;
        background: color-mix(in srgb, var(--primary) 12%, transparent);
        border-radius: 50%;
        pointer-events: none;
    }
    .hero-circle-2 {
        position: absolute;
        bottom: -80px; right: 100px;
        width: 180px; height: 180px;
        background: color-mix(in srgb, var(--primary) 8%, transparent);
        border-radius: 50%;
        pointer-events: none;
    }
</style>
@endpush

@section('content')
<div class="seller-profile-container pb-5">
    {{-- Top Back Navigation --}}
    <div class="d-flex align-items-center mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('catalog.index') }}" class="btn btn-tonal rounded-circle border d-inline-flex align-items-center justify-content-center p-0" style="width: 38px; height: 38px;" title="{{ __('Kembali ke Katalog') }}">
                <i class="fas fa-arrow-left text-body"></i>
            </a>
            <h5 class="fw-bold m-0 text-body" style="font-size: 1.1rem;">{{ __('Profil Seller') }}</h5>
        </div>
    </div>

    {{-- Seller Hero Banner Card (Flat Material You Tonal Container) --}}
    <div class="hero-banner-seller p-3.5 p-md-5 mb-4 position-relative">
        <div class="hero-pattern"></div>
        <div class="hero-circle-1"></div>
        <div class="hero-circle-2"></div>
        
        <div class="position-relative z-1">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                {{-- Left: Seller Avatar & Identity --}}
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div class="rounded-circle fw-bold d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 68px; height: 68px; font-size: 1.75rem; background: var(--primary); color: var(--on-primary); border: 2px solid color-mix(in srgb, var(--on-primary-container) 20%, transparent);">
                        @if($seller->avatar)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($seller->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr($seller->full_name ?? $seller->username ?? 'S', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h3 class="fw-bold mb-0" style="font-size: 1.35rem; color: var(--on-primary-container);">
                                {{ $seller->full_name ?? $seller->username }}
                            </h3>
                            <i class="fas fa-check-circle text-primary" style="font-size: 1.15rem;" title="{{ __('Penjual Terverifikasi') }}"></i>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge rounded-pill px-3 py-1.5 fw-bold" style="font-size: 0.75rem; letter-spacing: 0.3px; background: var(--surface-container-lowest); color: var(--on-surface); border: 1px solid var(--outline-variant);">
                                <i class="fas fa-store me-1 text-primary"></i>{{ $seller->role === 'admin' ? __('Official Store Admin') : __('Official Seller') }}
                            </span>
                            <span class="badge rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.3px; background: var(--surface-container-low); color: var(--on-surface-variant); border: 1px solid var(--outline-variant);">
                                <i class="far fa-calendar-alt me-1 text-primary"></i>{{ __('Bergabung') }} {{ $sellerJoinDate }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Right: Direct Actions --}}
                <div class="d-flex align-items-center gap-2 w-100 w-md-auto mt-2 mt-md-0">
                    <a href="{{ route('chat.index', ['contact_id' => $seller->id]) }}" class="btn btn-primary rounded-pill px-4 py-2.5 fw-bold d-flex align-items-center justify-content-center gap-2 flex-grow-1 flex-md-grow-0 lift-hover" style="font-size: 0.88rem;">
                        <i class="fas fa-comment-dots"></i>
                        <span>{{ __('Chat Penjual') }}</span>
                    </a>
                    <button type="button" id="btnShareSellerProfile" class="btn btn-outline-secondary rounded-pill px-3 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-1.5" style="font-size: 0.88rem; background: var(--surface-container-lowest);" title="{{ __('Bagikan Profil') }}">
                        <i class="fas fa-share-alt"></i>
                        <span class="d-none d-sm-inline">{{ __('Bagikan') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Store Stats Cards Independen ala Home (Produk Aktif, Unit Terjual, Rating) --}}
    <div class="row g-2 g-md-3 mb-4">
        <!-- Card 1: Produk Aktif -->
        <div class="col-4">
            <div class="card border h-100 rounded-4 lift-hover overflow-hidden" style="background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                <div class="card-body p-2 p-sm-3 text-center">
                    <div class="d-inline-flex bg-primary-subtle text-primary rounded-circle p-2 p-sm-2.5 mb-1.5 mb-sm-2">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 0.62rem; letter-spacing: 0.4px;">{{ __('Produk Aktif') }}</div>
                    <h4 class="fw-bold mb-0 text-body mt-1 m3-tabular-nums" style="font-size: clamp(1rem, 3.8vw, 1.35rem);">{{ $totalProducts }}</h4>
                </div>
            </div>
        </div>

        <!-- Card 2: Unit Terjual -->
        <div class="col-4">
            <div class="card border h-100 rounded-4 lift-hover overflow-hidden" style="background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                <div class="card-body p-2 p-sm-3 text-center">
                    <div class="d-inline-flex bg-success-subtle text-success rounded-circle p-2 p-sm-2.5 mb-1.5 mb-sm-2">
                        <i class="fas fa-bag-shopping"></i>
                    </div>
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 0.62rem; letter-spacing: 0.4px;">{{ __('Unit Terjual') }}</div>
                    <h4 class="fw-bold mb-0 text-body mt-1 m3-tabular-nums" style="font-size: clamp(1rem, 3.8vw, 1.35rem);">{{ $totalSoldUnits }}</h4>
                </div>
            </div>
        </div>

        <!-- Card 3: Rating Toko -->
        <div class="col-4">
            <div class="card border h-100 rounded-4 lift-hover overflow-hidden" style="background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                <div class="card-body p-2 p-sm-3 text-center">
                    <div class="d-inline-flex {{ $totalReviews > 0 ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary' }} rounded-circle p-2 p-sm-2.5 mb-1.5 mb-sm-2">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 0.62rem; letter-spacing: 0.4px;">{{ __('Penilaian') }}</div>
                    @if($totalReviews > 0)
                        <h4 class="fw-bold mb-0 text-body mt-1 m3-tabular-nums" style="font-size: clamp(1rem, 3.8vw, 1.35rem);">
                            {{ number_format($avgRating, 1) }}
                            <small class="text-muted fw-normal" style="font-size: 0.68rem;">({{ $totalReviews }})</small>
                        </h4>
                    @else
                        <h4 class="fw-bold mb-0 text-muted mt-1" style="font-size: clamp(0.95rem, 3.4vw, 1.1rem);">
                            -
                            <small class="text-muted fw-normal d-block" style="font-size: 0.64rem;">{{ __('Belum ada') }}</small>
                        </h4>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Store Catalog Title & Search Bar --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0 text-body"><i class="fas fa-boxes text-primary me-2"></i>{{ __('Katalog Produk Toko') }}</h5>
            <small class="text-muted">{{ __(':count produk siap dipesan', ['count' => $products->count()]) }}</small>
        </div>
        <div style="max-width: 300px; width: 100%;">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-body border-end-0 rounded-start-pill ps-3"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="storeSearchInput" class="form-control border-start-0 rounded-end-pill pe-3" placeholder="{{ __('Cari di toko ini...') }}">
            </div>
        </div>
    </div>

    {{-- Filter Chips --}}
    <div class="category-chips-wrapper mb-3 pb-1 d-flex gap-2 overflow-x-auto text-nowrap" style="-webkit-overflow-scrolling: touch; scrollbar-width: none;">
        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-bold store-filter-chip active" data-filter="all">
            <i class="fas fa-th-large me-1"></i> {{ __('Semua') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold store-filter-chip" data-filter="ready">
            <i class="fas fa-check-circle text-success me-1"></i> {{ __('Ready Stok') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold store-filter-chip" data-filter="account">
            <i class="fas fa-user-shield text-info me-1"></i> {{ __('Akun Digital') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold store-filter-chip" data-filter="vpn">
            <i class="fas fa-network-wired text-warning me-1"></i> {{ __('VPN / SSH') }}
        </button>
    </div>

    {{-- Products Grid --}}
    <div class="row g-2 g-md-4" id="storeProductsRow">
        @forelse($products as $product)
        <div class="col-6 col-lg-4 col-xl-3 store-item-col" 
             data-name="{{ strtolower($product->name) }}" 
             data-is-vpn="{{ $product->is_vpn ? '1' : '0' }}" 
             data-has-stock="{{ $product->stock_count > 0 ? '1' : '0' }}">
            <div class="card product-card h-100 position-relative clickable-product-card" data-href="{{ route('catalog.show', $product->id) }}" style="cursor: pointer;">
                {{-- Stock Badge --}}
                <div class="product-badge">
                    @if($product->stock_count > 0)
                        <span class="badge bg-success-subtle text-success rounded-pill px-2 px-md-3">
                            <i class="fas fa-check-circle me-1"></i>{{ $product->stock_count }} <span class="d-none d-sm-inline">{{ __('stok') }}</span>
                        </span>
                    @else
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2 px-md-3">
                            <i class="fas fa-times-circle me-1"></i>{{ __('Habis') }}
                        </span>
                    @endif
                </div>

                {{-- Product Thumbnail / Icon --}}
                <div class="product-icon-wrapper position-relative overflow-hidden">
                    @if($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100" style="object-fit: cover; transition: transform 0.35s ease;">
                    @else
                        @if($product->is_vpn)
                            <i class="fas fa-network-wired"></i>
                        @else
                            <i class="fas fa-box-open"></i>
                        @endif
                    @endif
                </div>

                <div class="card-body d-flex flex-column p-2 p-md-3">
                    <h6 class="fw-bold mb-1 text-body" style="font-size: 0.9rem; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.4em;" title="{{ $product->name }}">{{ $product->name }}</h6>
                    @if($product->description)
                        <p class="text-muted small mb-2 flex-grow-1 d-none d-sm-block" style="font-size: 0.78rem;">{{ Str::limit($product->description, 50) }}</p>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mb-2 small text-muted" style="font-size: 0.72rem;">
                        <span><i class="fas fa-box me-1 text-primary"></i>SKU #{{ $product->id }}</span>
                        @if(isset($product->sales_count) && $product->sales_count > 0)
                            <span class="fw-bold text-success">{{ $product->sales_count }} <span class="d-none d-sm-inline">{{ __('terjual') }}</span></span>
                        @endif
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 mt-auto pt-2 border-top">
                        <span class="product-price mb-0" style="font-size: 0.95rem;">{{ $product->formatted_price }}</span>
                        <div class="d-flex gap-1 align-items-center">
                            @if($product->stock_count > 0 && !$product->is_vpn)
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 fw-bold btn-quick-cart-add btn-stop-prop d-flex align-items-center gap-1" 
                                    data-product-id="{{ $product->id }}" 
                                    data-is-vcc="{{ $product->is_vcc ? '1' : '0' }}"
                                    data-product-name="{{ $product->name }}"
                                    data-product-price="{{ $product->price }}"
                                    data-formatted-price="{{ $product->formatted_price }}"
                                    title="{{ __('Tambah ke Keranjang') }}" style="font-size: 0.75rem;">
                                <i class="fas fa-cart-plus"></i><span class="d-none d-sm-inline">+ {{ __('Keranjang') }}</span><span class="d-sm-none">+</span>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="text-center py-5 border rounded-4" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                <i class="fas fa-store-slash text-muted mb-3" style="font-size: 3.5rem;"></i>
                <h5 class="fw-bold text-muted">{{ __('Seller ini belum memiliki produk aktif') }}</h5>
                <p class="text-muted small mb-3">{{ __('Produk digital akan segera ditampilkan begitu seller mengunggah stok.') }}</p>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary rounded-pill px-4">{{ __('Lihat Katalog Utama') }}</a>
            </div>
        </div>
        @endforelse
    </div>

    <div id="storeNoMatchFound" class="col-12 d-none text-center py-5">
        <i class="fas fa-search text-muted mb-3" style="font-size: 3rem;"></i>
        <h6 class="fw-bold text-muted">{{ __('Tidak ada produk yang cocok dengan pencarian Anda di toko ini') }}</h6>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 mt-2" onclick="resetStoreFilters()">{{ __('Reset Filter') }}</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('storeSearchInput');
        const filterChips = document.querySelectorAll('.store-filter-chip');
        const productItems = document.querySelectorAll('.store-item-col');
        const noMatch = document.getElementById('storeNoMatchFound');
        let currentFilter = 'all';

        function applyFilter() {
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            let visibleCount = 0;

            productItems.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const isVpn = item.getAttribute('data-is-vpn') === '1';
                const hasStock = item.getAttribute('data-has-stock') === '1';

                const matchesSearch = !query || name.includes(query);
                let matchesCategory = true;

                if (currentFilter === 'ready') {
                    matchesCategory = hasStock;
                } else if (currentFilter === 'account') {
                    matchesCategory = !isVpn;
                } else if (currentFilter === 'vpn') {
                    matchesCategory = isVpn;
                }

                if (matchesSearch && matchesCategory) {
                    item.classList.remove('d-none');
                    visibleCount++;
                } else {
                    item.classList.add('d-none');
                }
            });

            if (noMatch) {
                if (visibleCount === 0 && productItems.length > 0) {
                    noMatch.classList.remove('d-none');
                } else {
                    noMatch.classList.add('d-none');
                }
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }

        filterChips.forEach(chip => {
            chip.addEventListener('click', function() {
                filterChips.forEach(c => {
                    c.classList.remove('btn-primary', 'active');
                    c.classList.add('btn-outline-secondary');
                });
                this.classList.remove('btn-outline-secondary');
                this.classList.add('btn-primary', 'active');

                currentFilter = this.getAttribute('data-filter') || 'all';
                applyFilter();
            });
        });

        window.resetStoreFilters = function() {
            if (searchInput) searchInput.value = '';
            currentFilter = 'all';
            filterChips.forEach(c => {
                c.classList.remove('btn-primary', 'active');
                c.classList.add('btn-outline-secondary');
                if (c.getAttribute('data-filter') === 'all') {
                    c.classList.remove('btn-outline-secondary');
                    c.classList.add('btn-primary', 'active');
                }
            });
            applyFilter();
        };

        // Clickable Product Card Navigation
        document.addEventListener('click', function(e) {
            if (e.target.closest('.btn-stop-prop') || e.target.closest('button') || e.target.closest('a') || e.target.closest('input')) {
                return;
            }
            const card = e.target.closest('.clickable-product-card');
            if (card) {
                const href = card.getAttribute('data-href');
                if (href) {
                    window.location.href = href;
                }
            }
        });

        // Share Profile Handler
        const btnShare = document.getElementById('btnShareSellerProfile');
        if (btnShare) {
            btnShare.addEventListener('click', function() {
                if (navigator.share) {
                    navigator.share({
                        title: "{{ $seller->full_name ?? $seller->username }} - {{ __('Profil Seller') }}",
                        url: window.location.href
                    }).catch(() => {});
                } else if (typeof window.m3CopyText === 'function') {
                    window.m3CopyText(window.location.href, '{{ __('Tautan profil toko berhasil disalin!') }}');
                } else if (navigator.clipboard) {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        if (typeof window.m3Notify === 'function') {
                            window.m3Notify('{{ __('Tautan profil toko berhasil disalin!') }}', 'success');
                        } else if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: '{{ __('Tautan profil toko berhasil disalin!') }}',
                                showConfirmButton: false,
                                timer: 2000
                            });
                        }
                    });
                }
            });
        }

        // Quick Add to Cart Handler
        document.addEventListener('click', async function(e) {
            const btn = e.target.closest('.btn-quick-cart-add');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const isVcc = btn.getAttribute('data-is-vcc') === '1';
            const productId = btn.getAttribute('data-product-id');
            const productName = btn.getAttribute('data-product-name');
            const productPrice = parseFloat(btn.getAttribute('data-product-price')) || 0;
            const formattedPrice = btn.getAttribute('data-formatted-price');

            if (isVcc && typeof window.openVccSelector === 'function') {
                window.openVccSelector({
                    productId: productId,
                    productName: productName,
                    price: productPrice,
                    formattedPrice: formattedPrice,
                    mode: 'cart'
                });
                return;
            }

            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

                const response = await fetch(`/cart/add/${productId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ quantity: 1 })
                });

                const data = await response.json();
                if (response.ok && data.success) {
                    if (typeof window.updateCartBadgeCount === 'function') {
                        window.updateCartBadgeCount(data.cart_total_qty);
                    } else {
                        const badge = document.getElementById('cart-badge-count');
                        if (badge) {
                            badge.textContent = data.cart_total_qty;
                            badge.classList.remove('d-none');
                            badge.style.display = 'inline-block';
                        }
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || '{{ __('Produk ditambahkan ke keranjang!') }}',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'warning',
                            title: data.message || '{{ __('Gagal menambahkan ke keranjang.') }}',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                }
            } catch (err) {
                console.error('Quick add to cart error:', err);
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    });
</script>
@endpush
