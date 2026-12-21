@extends('layouts.app')

@section('title', __('Keranjang Belanja'))
@section('page_subtitle', __('Kelola dan periksa produk pilihan Anda'))

@section('content')
@php
    $totalUnitCount = (int) $cartItems->sum('quantity');
@endphp

<div class="row g-3 g-lg-4 has-mobile-action-bar" data-m3-island="cart-content">
    <div class="col-lg-8">
        {{-- Unified M3 Cart Hub Card (Aligned 100% with Notification Hub Aesthetic) --}}
        <div class="card border overflow-hidden mb-3" style="border-radius: 22px; background: var(--surface-container-low);">
            <div class="m3-notif-hub-header px-3 px-md-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="m3-notif-icon is-primary" style="width: 34px; height: 34px; min-width: 34px;">
                        <i class="fas fa-shopping-cart"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0 text-body" style="font-size: 0.98rem;">{{ __('Keranjang Belanja') }}</h5>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ __('Periksa item, atur jumlah, atau lanjutkan ke checkout') }}</div>
                    </div>
                </div>
                @if(!$cartItems->isEmpty())
                <span class="badge rounded-pill fw-semibold cart-summary-total-qty" style="background: var(--primary); color: var(--on-primary); font-size: 0.72rem; padding: 5px 11px;">
                    {{ __(':qty unit', ['qty' => $totalUnitCount]) }}
                </span>
                @endif
            </div>

            <div class="p-3 p-md-4">
                @if($cartItems->isEmpty())
                <div class="m3-notif-empty py-5">
                    <div class="m3-notif-icon is-primary mb-2" style="width: 48px; height: 48px; min-width: 48px; font-size: 1.15rem;">
                        <i class="fas fa-shopping-basket"></i>
                    </div>
                    <h6 class="fw-bold text-body mb-1">{{ __('Keranjang Anda Masih Kosong') }}</h6>
                    <p class="small text-muted mb-3">{{ __('Temukan produk digital berkualitas di katalog kami.') }}</p>
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary rounded-pill px-4 fw-semibold btn-sm">
                        <i class="fas fa-store me-1"></i> {{ __('Telusuri Produk') }}
                    </a>
                </div>
                @else
                <div class="m3-notif-group-header mb-2.5">
                    <div class="m3-notif-group-title">
                        <i class="fas fa-box-open text-primary"></i>
                        <span>{{ __('Daftar Produk (:count)', ['count' => $cartItems->count()]) }}</span>
                    </div>
                    <a href="{{ route('catalog.index') }}" class="small fw-semibold text-primary text-decoration-none">
                        <i class="fas fa-plus me-1"></i>{{ __('Tambah Lainnya') }}
                    </a>
                </div>

                <div class="m3-notif-list-stack">
                    @foreach($cartItems as $item)
                    @if($item->product)
                    @php
                        $stockCount = $item->product->stockUnits()
                            ->where('is_sold', false)
                            ->whereNull('sold_order_id')
                            ->where(function ($q) {
                                $q->where('stock_status', 'ready')->orWhereNull('stock_status');
                            })
                            ->count();
                        $effectiveMaxStock = $item->product->is_vcc ? $item->quantity : max($item->quantity, $stockCount);
                    @endphp
                    <div class="m3-cart-card p-3" data-cart-item-id="{{ $item->id }}" data-price="{{ $item->product->price }}" data-qty="{{ $item->quantity }}" data-max-stock="{{ $effectiveMaxStock }}">
                        <div class="m3-notif-icon is-primary" style="width: 42px; height: 42px; min-width: 42px; border-radius: 13px;">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="m3-cart-card-body">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('catalog.show', $item->product->id) }}" class="m3-cart-card-title text-truncate" style="font-size: 0.92rem;">
                                        {{ $item->product->name }}
                                    </a>
                                    <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1">
                                        <span class="text-primary fw-bold small m3-tabular-nums">{{ $item->product->formatted_price }}</span>
                                        @if($item->product->creator)
                                        <span class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.68rem;">
                                            <i class="fas fa-store text-primary me-1"></i>{{ $item->product->creator->display_name }}
                                        </span>
                                        @endif
                                    </div>
                                    @if($item->vcc_services && count($item->vcc_services) > 0)
                                        @php $groupedServices = array_count_values($item->vcc_services); @endphp
                                        <div class="mt-1.5 d-flex flex-wrap gap-1 align-items-center">
                                            <span class="badge bg-primary-subtle text-primary rounded-pill fw-bold" style="font-size: 0.68rem;">
                                                <i class="fas fa-credit-card me-1"></i>VCC
                                            </span>
                                            @foreach($groupedServices as $srvName => $srvQty)
                                                <span class="badge bg-secondary-subtle text-body rounded-pill" style="font-size: 0.66rem;">
                                                    {{ $srvName }}@if($srvQty > 1) ({{ $srvQty }})@endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <form action="{{ route('cart.remove', $item->id) }}" method="POST" class="d-inline m-0 no-loader flex-shrink-0" data-m3-soft-form="true" data-m3-soft-title="{{ __('Keranjang Belanja') }}" onsubmit="confirmAction(event, '{{ __('Hapus produk ini dari keranjang?') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="m3-cart-remove-btn" title="{{ __('Hapus') }}" aria-label="{{ __('Hapus') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>

                            <div class="m3-cart-card-controls mt-2.5 pt-2">
                                @if($item->product->is_vcc)
                                    <span class="badge bg-secondary-subtle text-body rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.76rem;">
                                        {{ $item->quantity }} {{ __('Layanan') }}
                                    </span>
                                @else
                                    <div class="m3-cart-stepper">
                                        <button type="button" class="m3-cart-stepper-btn btn-stepper-touch" data-action="decrement" data-id="{{ $item->id }}" {{ $item->quantity <= 1 ? 'disabled' : '' }} aria-label="{{ __('Kurangi jumlah') }}">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <span class="m3-cart-stepper-qty m3-tabular-nums cart-qty-val-{{ $item->id }}">{{ $item->quantity }}</span>
                                        <button type="button" class="m3-cart-stepper-btn btn-stepper-touch" data-action="increment" data-id="{{ $item->id }}" aria-label="{{ __('Tambah jumlah') }}">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                @endif

                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1;">{{ __('Subtotal') }}</span>
                                    <span class="fw-bold text-body m3-tabular-nums cart-subtotal-val-{{ $item->id }}" style="font-size: 0.94rem;">
                                        Rp {{ number_format($item->product->price * $item->quantity, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    @if(!$cartItems->isEmpty())
    <div class="col-lg-4">
        <div class="card border overflow-hidden" style="border-radius: 22px; background: var(--surface-container-low);">
            <div class="m3-notif-hub-header px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-receipt text-primary"></i>
                    <span class="fw-bold text-body" style="font-size: 0.94rem;">{{ __('Ringkasan Belanja') }}</span>
                </div>
            </div>
            <div class="p-4">
                <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container-lowest);">
                    <div class="d-flex justify-content-between mb-2 text-muted small">
                        <span>{{ __('Total Barang') }} (<span class="cart-summary-total-qty">{{ __(':qty unit', ['qty' => $totalUnitCount]) }}</span>)</span>
                        <span class="cart-summary-total-price text-body fw-semibold m3-tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <hr class="my-2.5">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-body">{{ __('Estimasi Total') }}</span>
                        <span class="fs-5 fw-bold text-primary m3-tabular-nums cart-summary-total-price">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    {{-- Desktop Only Checkout Button (Hidden on Mobile/Tablet < 992px to match Sticky Bar) --}}
                    <a href="{{ route('cart.checkout') }}" class="btn btn-primary rounded-pill py-2.5 fw-bold d-none d-lg-inline-flex align-items-center justify-content-center gap-2">
                        <i class="fas fa-shopping-bag"></i>
                        <span>{{ __('Lanjut ke Checkout') }}</span>
                    </a>
                    <a href="{{ route('catalog.index') }}" class="btn btn-outline-secondary rounded-pill py-2 fw-semibold">
                        <i class="fas fa-arrow-left me-1.5"></i>{{ __('Lanjut Belanja') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('mobile_bottom_action_bar')
@if(!$cartItems->isEmpty())
{{-- Mobile Sticky Checkout Bar (Seamlessly stacked directly above Bottom Nav) --}}
<div class="mobile-sticky-action-bar d-lg-none">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <span class="text-muted d-block" style="font-size: 0.68rem; line-height: 1;">{{ __('Total') }} (<span class="cart-summary-total-qty">{{ __(':qty unit', ['qty' => $totalUnitCount]) }}</span>)</span>
            <span class="fw-bold text-primary m3-tabular-nums cart-summary-total-price" style="font-size: 1.1rem;">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
        </div>
        <a href="{{ route('cart.checkout') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold d-flex align-items-center gap-2" style="font-size: 0.85rem;">
            <i class="fas fa-shopping-bag"></i> {{ __('Checkout') }}
        </a>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const updateDebounceTimers = {};

        function formatRupiah(num) {
            return 'Rp ' + Number(num).toLocaleString('id-ID');
        }

        function updateCartItemQty(itemId, newQty) {
            const elements = document.querySelectorAll(`[data-cart-item-id="${itemId}"]`);
            if (!elements.length) return;

            const price = parseInt(elements[0].getAttribute('data-price')) || 0;
            const maxStock = parseInt(elements[0].getAttribute('data-max-stock')) || 999999;

            if (newQty < 1) newQty = 1;
            if (newQty > maxStock) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'warning',
                        title: "{{ __('Stok hanya tersedia :count unit.') }}".replace(':count', maxStock),
                        showConfirmButton: false,
                        timer: 2500
                    });
                }
                newQty = maxStock;
            }

            document.querySelectorAll(`.cart-qty-val-${itemId}`).forEach(el => el.textContent = newQty);
            document.querySelectorAll(`.btn-stepper-touch[data-id="${itemId}"][data-action="decrement"]`).forEach(btn => {
                btn.disabled = (newQty <= 1);
            });

            const itemSubtotal = price * newQty;
            document.querySelectorAll(`.cart-subtotal-val-${itemId}`).forEach(el => {
                el.textContent = formatRupiah(itemSubtotal);
            });

            elements.forEach(el => el.setAttribute('data-qty', newQty));
            recalculateCartSummary();

            clearTimeout(updateDebounceTimers[itemId]);
            updateDebounceTimers[itemId] = setTimeout(() => {
                syncCartItemWithServer(itemId, newQty);
            }, 350);
        }

        function recalculateCartSummary() {
            let grandTotal = 0;
            let totalItems = 0;
            const countedIds = new Set();

            document.querySelectorAll('[data-cart-item-id]').forEach(el => {
                const id = el.getAttribute('data-cart-item-id');
                if (!countedIds.has(id)) {
                    countedIds.add(id);
                    const price = parseInt(el.getAttribute('data-price')) || 0;
                    const qty = parseInt(el.getAttribute('data-qty')) || 0;
                    grandTotal += (price * qty);
                    totalItems += qty;
                }
            });

            document.querySelectorAll('.cart-summary-total-price').forEach(el => el.textContent = formatRupiah(grandTotal));
            document.querySelectorAll('.cart-summary-total-qty').forEach(el => el.textContent = "{{ __(':qty unit', ['qty' => 'PLACEHOLDER']) }}".replace('PLACEHOLDER', totalItems));

            if (typeof window.updateCartBadgeCount === 'function') {
                window.updateCartBadgeCount(totalItems);
            }
        }

        async function syncCartItemWithServer(itemId, quantity) {
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

                const response = await fetch(`/cart/update/${itemId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ quantity: quantity })
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: data.message || '{{ __('Gagal menyinkronkan keranjang.') }}',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                    if (data.available_stock !== undefined) {
                        updateCartItemQty(itemId, data.available_stock);
                    }
                } else if (window.M3CartHub && typeof window.M3CartHub.markDirty === 'function') {
                    window.M3CartHub.markDirty();
                }
            } catch (err) {
                console.error('Cart sync error:', err);
            }
        }

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-stepper-touch');
            if (!btn) return;
            e.preventDefault();

            const itemId = btn.getAttribute('data-id');
            const action = btn.getAttribute('data-action');
            const currentQtyEl = document.querySelector(`.cart-qty-val-${itemId}`);
            let currentQty = parseInt(currentQtyEl ? currentQtyEl.textContent : 1) || 1;

            if (action === 'increment') {
                updateCartItemQty(itemId, currentQty + 1);
            } else if (action === 'decrement') {
                updateCartItemQty(itemId, Math.max(1, currentQty - 1));
            }
        });
    });
</script>
@endpush
