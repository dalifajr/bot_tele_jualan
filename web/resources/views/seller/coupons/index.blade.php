@extends('layouts.app')

@section('title', __('Kupon & Promosi Toko'))
@section('page_subtitle', __('Promosi Seller'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ __('Kupon & Promosi Toko') }}</h4>
        <p class="text-muted mb-0">{{ __('Kelola kupon diskon eksklusif untuk produk-produk toko Anda.') }}</p>
    </div>
    <button type="button" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createSellerCouponModal">
        <i class="fas fa-plus-circle me-1"></i> {{ __('Buat Kupon Toko') }}
    </button>
</div>

{{-- Flash Messages --}}
@if($errors->any())
<div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="d-flex align-items-center gap-2 mb-2">
        <i class="fas fa-exclamation-circle fs-5"></i>
        <strong class="small">{{ __('Periksa input Anda kembali:') }}</strong>
    </div>
    <ul class="mb-0 small ps-4">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- Coupon Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
            <div class="card-body p-3.5 d-flex align-items-center gap-3">
                <div class="p-2.5 bg-warning-subtle text-warning rounded-3">
                    <i class="fas fa-ticket-alt fs-4"></i>
                </div>
                <div>
                    <h6 class="text-muted small mb-1">{{ __('TOTAL KUPON SAYA') }}</h6>
                    <h4 class="fw-bold mb-0 m3-tabular-nums">{{ $totalCoupons }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
            <div class="card-body p-3.5 d-flex align-items-center gap-3">
                <div class="p-2.5 bg-success-subtle text-success rounded-3">
                    <i class="fas fa-check-circle fs-4"></i>
                </div>
                <div>
                    <h6 class="text-muted small mb-1">{{ __('KUPON AKTIF') }}</h6>
                    <h4 class="fw-bold mb-0 m3-tabular-nums">{{ $activeCoupons }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
            <div class="card-body p-3.5 d-flex align-items-center gap-3">
                <div class="p-2.5 bg-primary-subtle text-primary rounded-3">
                    <i class="fas fa-chart-line fs-4"></i>
                </div>
                <div>
                    <h6 class="text-muted small mb-1">{{ __('PENGGUNAAN OLEH PEMBELI') }}</h6>
                    <h4 class="fw-bold mb-0 m3-tabular-nums">{{ $usedQty }} {{ __('kali') }}</h4>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Coupons Table --}}
<div data-m3-island="seller-coupons-list">
<div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
    <div class="card-body p-0">
        {{-- Desktop Table View --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                <thead class="table-light">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode Kupon') }}</th>
                        <th class="py-3">{{ __('Tipe & Nilai') }}</th>
                        <th class="py-3">{{ __('Berlaku Untuk') }}</th>
                        <th class="py-3">{{ __('Min Belanja') }}</th>
                        <th class="py-3">{{ __('Limit Penggunaan') }}</th>
                        <th class="py-3">{{ __('Tgl Kadaluarsa') }}</th>
                        <th class="py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                    <tr>
                        <td class="px-4">
                            <span class="badge bg-warning-subtle text-warning-emphasis font-monospace fs-6 px-3 py-2 rounded-pill">
                                {{ $coupon->code }}
                            </span>
                        </td>
                        <td>
                            <div>
                                @if($coupon->type === 'percent')
                                    <span class="fw-bold text-success">{{ $coupon->value }}%</span> 
                                    @if($coupon->max_discount)
                                    <span class="text-muted small">({{ __('Maks') }} Rp{{ number_format($coupon->max_discount, 0, ',', '.') }})</span>
                                    @endif
                                @else
                                    <span class="fw-bold text-success">Rp{{ number_format($coupon->value, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <div class="mt-1">
                                @if($coupon->isPerItemMode())
                                    <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.68rem;">
                                        <i class="fas fa-cubes me-1"></i>{{ __('Per Produk') }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.68rem;">
                                        <i class="fas fa-shopping-cart me-1"></i>{{ __('Total Belanja') }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($coupon->products->count() > 0)
                                <span class="badge bg-info-subtle text-info rounded-pill px-2 py-1" data-bs-toggle="tooltip" data-bs-html="true" title="{{ $coupon->products->pluck('name')->implode('<br>') }}">
                                    <i class="fas fa-boxes me-1"></i>{{ $coupon->products->count() }} {{ __('Produk Pilihan') }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">
                                    <i class="fas fa-store me-1"></i>{{ __('Semua Produk Saya') }}
                                </span>
                            @endif
                        </td>
                        <td>
                            Rp{{ number_format($coupon->min_spend, 0, ',', '.') }}
                        </td>
                        <td>
                            <div class="progress" style="height: 6px; width: 100px; margin-bottom: 2px;">
                                @php
                                    $percent = $coupon->qty > 0 ? min(100, ($coupon->used_qty / $coupon->qty) * 100) : 0;
                                @endphp
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percent }}%"></div>
                            </div>
                            <span class="small text-muted d-block">{{ $coupon->used_qty }} / {{ $coupon->qty > 0 ? $coupon->qty : '∞' }}</span>
                            @if($coupon->allow_multiple_uses)
                                <span class="badge bg-info-subtle text-info rounded-pill mt-1" style="font-size: 0.66rem;">
                                    <i class="fas fa-redo me-1"></i>{{ $coupon->max_uses_per_user > 0 ? __('Maks :n× / akun', ['n' => $coupon->max_uses_per_user]) : __('Berulang (∞ / akun)') }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill mt-1" style="font-size: 0.66rem;">
                                    <i class="fas fa-user me-1"></i>{{ __('1× / akun') }}
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($coupon->expires_at)
                                <span class="{{ $coupon->expires_at->isPast() ? 'text-danger fw-bold' : '' }}">
                                    {{ $coupon->expires_at->format('d M Y, H:i') }}
                                </span>
                            @else
                                <span class="text-muted">{{ __('Tidak kadaluarsa') }}</span>
                            @endif
                        </td>
                        <td>
                            @if($coupon->is_active && (!$coupon->expires_at || !$coupon->expires_at->isPast()) && ($coupon->qty == 0 || $coupon->used_qty < $coupon->qty))
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">{{ __('Aktif') }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">{{ __('Tidak Aktif') }}</span>
                            @endif
                        </td>
                        <td class="px-4 text-end">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill me-1" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editSellerCouponModal-{{ $coupon->id }}">
                                <i class="fas fa-edit"></i> {{ __('Edit') }}
                            </button>
                            <form action="{{ route('seller.coupons.destroy', $coupon->id) }}" method="POST" class="d-inline no-loader" data-m3-soft-form="true" data-m3-soft-title="{{ __('Hapus Kupon') }}" onsubmit="confirmAction(event, '{{ __('Hapus kupon ini?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">
                                    <i class="fas fa-trash-alt"></i> {{ __('Hapus') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="mb-3">
                                <i class="fas fa-ticket-alt fs-1 text-secondary opacity-50"></i>
                            </div>
                            <h6 class="fw-bold">{{ __('Belum Ada Kupon Toko') }}</h6>
                            <p class="small text-muted mb-3">{{ __('Tingkatkan penjualan produk Anda dengan memberikan kode kupon promosi kepada pembeli.') }}</p>
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createSellerCouponModal">
                                <i class="fas fa-plus me-1"></i> {{ __('Buat Kupon Pertama') }}
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Collapsible Compact List (< 768px) --}}
        <div class="d-md-none p-2.5 m3-collapsible-list" id="sellerCouponsAccordion">
            @forelse($coupons as $coupon)
                @php
                    $isCouponActive = $coupon->is_active && (!$coupon->expires_at || !$coupon->expires_at->isPast()) && ($coupon->qty == 0 || $coupon->used_qty < $coupon->qty);
                    $percent = $coupon->qty > 0 ? min(100, ($coupon->used_qty / $coupon->qty) * 100) : 0;
                    $discountDisplay = $coupon->type === 'percent' ? ($coupon->value . '%') : ('Rp' . number_format($coupon->value, 0, ',', '.'));
                @endphp
                <div class="m3-mobile-item-card m3-collapsible-card">
                    <div class="m3-compact-row">
                        <button type="button"
                                class="m3-compact-trigger"
                                data-bs-toggle="collapse"
                                data-bs-target="#sellerCouponCollapse-{{ $coupon->id }}"
                                aria-expanded="false"
                                aria-controls="sellerCouponCollapse-{{ $coupon->id }}">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-center gap-1.5 min-w-0">
                                    <span class="badge bg-warning-subtle text-warning-emphasis font-monospace px-2 py-0.5 rounded-pill flex-shrink-0" style="font-size: 0.76rem;">{{ $coupon->code }}</span>
                                    <span class="fw-bold text-success m3-tabular-nums text-truncate" style="font-size: 0.84rem;">{{ $discountDisplay }}</span>
                                </div>
                                <div class="text-secondary text-truncate mt-0.5" style="font-size: 0.73rem;">
                                    {{ $coupon->isPerItemMode() ? __('Per Produk') : __('Total Belanja') }}
                                    · <span class="m3-tabular-nums">{{ $coupon->used_qty }}/{{ $coupon->qty > 0 ? $coupon->qty : '∞' }}</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="badge {{ $isCouponActive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                    {{ $isCouponActive ? __('Aktif') : __('Nonaktif') }}
                                </span>
                                <i class="fas fa-chevron-down m3-compact-chevron"></i>
                            </div>
                        </button>
                    </div>

                    <div class="collapse" id="sellerCouponCollapse-{{ $coupon->id }}" data-bs-parent="#sellerCouponsAccordion">
                        <div class="m3-collapsible-body">
                            <div class="d-flex flex-wrap gap-1.5 mb-2">
                                @if($coupon->allow_multiple_uses)
                                    <span class="badge bg-info-subtle text-info rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-redo me-1"></i>{{ $coupon->max_uses_per_user > 0 ? __('Maks :n× / akun', ['n' => $coupon->max_uses_per_user]) : __('Berulang (∞ / akun)') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-user me-1"></i>{{ __('1× / akun') }}</span>
                                @endif
                                @if($coupon->type === 'percent' && $coupon->max_discount)
                                    <span class="badge bg-secondary-subtle text-body rounded-pill m3-tabular-nums" style="font-size: 0.68rem;">{{ __('Maks') }} Rp{{ number_format($coupon->max_discount, 0, ',', '.') }}</span>
                                @endif
                            </div>

                            <div class="small text-secondary mb-2">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <span><i class="fas fa-bag-shopping me-1"></i>{{ __('Min:') }} <strong class="text-body">Rp{{ number_format($coupon->min_spend, 0, ',', '.') }}</strong></span>
                                    <span><i class="fas fa-boxes me-1"></i>{{ $coupon->products->count() > 0 ? ($coupon->products->count() . ' ' . __('Produk Pilihan')) : __('Semua Produk Saya') }}</span>
                                </div>
                                <div class="mt-1">
                                    <i class="far fa-clock me-1"></i>
                                    @if($coupon->expires_at)
                                        <span class="{{ $coupon->expires_at->isPast() ? 'text-danger fw-bold' : '' }}">{{ $coupon->expires_at->format('d M Y, H:i') }}</span>
                                    @else
                                        <span>{{ __('Tidak kadaluarsa') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="p-2 rounded-3 mb-2.5" style="background: var(--surface-container-high);">
                                <div class="d-flex justify-content-between small text-secondary mb-1">
                                    <span>{{ __('Kuota Terpakai') }}</span>
                                    <span class="fw-semibold text-body m3-tabular-nums">{{ $coupon->used_qty }} / {{ $coupon->qty > 0 ? $coupon->qty : '∞' }}</span>
                                </div>
                                <div class="progress" style="height: 5px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>

                            <div class="d-flex gap-1.5">
                                <button type="button" class="btn btn-sm btn-tonal m3-compact-action-btn flex-grow-1 px-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editSellerCouponModal-{{ $coupon->id }}">
                                    <i class="fas fa-edit"></i><span>{{ __('Edit Kupon') }}</span>
                                </button>
                                <form action="{{ route('seller.coupons.destroy', $coupon->id) }}" method="POST" class="m-0 no-loader" data-m3-soft-form="true" data-m3-soft-title="{{ __('Hapus Kupon') }}" onsubmit="confirmAction(event, '{{ __('Hapus kupon ini?') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger m3-compact-action-btn px-3" title="{{ __('Hapus') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <div class="mb-3">
                        <i class="fas fa-ticket-alt fs-1 text-secondary opacity-50"></i>
                    </div>
                    <h6 class="fw-bold">{{ __('Belum Ada Kupon Toko') }}</h6>
                    <p class="small text-muted mb-3">{{ __('Tingkatkan penjualan produk Anda dengan memberikan kode kupon promosi kepada pembeli.') }}</p>
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createSellerCouponModal">
                        <i class="fas fa-plus me-1"></i> {{ __('Buat Kupon Pertama') }}
                    </button>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Pagination --}}
<div class="d-flex justify-content-center">
    {{ $coupons->links() }}
</div>
</div>
@endsection

@push('modals')
{{-- Create Seller Coupon Modal --}}
<div class="modal fade" id="createSellerCouponModal" tabindex="-1" aria-labelledby="createSellerCouponModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                        <i class="fas fa-tags fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-body" id="createSellerCouponModalLabel">{{ __('Buat Kupon Toko Baru') }}</h5>
                        <p class="small text-secondary mb-0">{{ __('Tentukan diskon khusus untuk produk-produk toko Anda.') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <form action="{{ route('seller.coupons.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('KODE KUPON (UPPERCASE)') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" placeholder="{{ __('MISAL: DISKONTOKO') }}" required style="border-radius: 10px; text-transform: uppercase;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('TIPE DISKON') }} <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required style="border-radius: 10px;">
                                <option value="fixed" selected>{{ __('Nominal Tetap (Rp)') }}</option>
                                <option value="percent">{{ __('Persentase (%)') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('NILAI DISKON') }} <span class="text-danger">*</span></label>
                            <input type="number" name="value" class="form-control" placeholder="{{ __('5000 atau 10') }}" required min="1" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('MIN. BELANJA (Rp)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="min_spend" class="form-control" value="0" required min="0" style="border-radius: 10px;">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('MAKS. DISKON (Rp, Opsional)') }}</label>
                            <input type="number" name="max_discount" class="form-control" placeholder="{{ __('Hanya untuk tipe Persentase') }}" min="1" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('KUOTA PENGGUNAAN') }} <span class="text-danger">*</span></label>
                            <input type="number" name="qty" class="form-control" value="50" required min="0" style="border-radius: 10px;">
                            <span class="small text-muted">{{ __('Isi 0 untuk tanpa batas kuota') }}</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('TGL KADALUARSA') }}</label>
                            <input type="datetime-local" name="expires_at" class="form-control" style="border-radius: 10px;">
                            <span class="small text-muted">{{ __('Kosongkan jika tidak ada batas waktu') }}</span>
                        </div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" name="is_active" id="sellerCreateIsActive" value="1" checked>
                                <label class="form-check-label small fw-bold" for="sellerCreateIsActive">{{ __('Aktifkan Kupon Ini') }}</label>
                            </div>
                        </div>
                    </div>

                    {{-- Repeat Usage & Apply Mode Rules --}}
                    <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container, var(--bs-tertiary-bg)); border-color: var(--outline-variant, var(--bs-border-color)) !important;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" name="allow_multiple_uses" id="sellerCreateAllowMultiple" value="1" onchange="togglePerUserLimit('sellerCreate', this.checked)">
                                    <label class="form-check-label small fw-bold" for="sellerCreateAllowMultiple">{{ __('Izinkan Pemakaian Berulang') }}</label>
                                </div>
                                <div id="sellerCreatePerUserLimitBox" class="d-none">
                                    <label class="form-label small text-muted mb-1">{{ __('Limit Pemakaian per Akun') }}</label>
                                    <input type="number" name="max_uses_per_user" class="form-control form-control-sm" min="0" max="10000" placeholder="{{ __('0 / kosong = Tanpa batas per akun') }}">
                                    <span class="text-muted" style="font-size: 0.72rem;">{{ __('Kosongkan atau isi 0 untuk tanpa batas per akun (tetap mengikuti kuota total).') }}</span>
                                </div>
                                <div id="sellerCreateSingleUseHint" class="text-muted" style="font-size: 0.72rem;">
                                    {{ __('Nonaktif: setiap akun hanya dapat menggunakan kupon ini 1 kali.') }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" role="switch" name="apply_per_item" id="sellerCreateApplyPerItem" value="1" onchange="updateApplyModeHint('sellerCreate', this.checked)">
                                    <label class="form-check-label small fw-bold" for="sellerCreateApplyPerItem">{{ __('Terapkan Potongan Per Produk (Unit)') }}</label>
                                </div>
                                <div id="sellerCreateApplyModeHint" class="text-muted" style="font-size: 0.72rem;">
                                    {{ __('Mode Total Belanja: diskon dihitung 1× dari total akumulasi belanja.') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    {{-- Product Scope Selection for Seller --}}
                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block">{{ __('CAKUPAN PRODUK TOKO') }} <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="sellerCreateScopeAll" value="all" checked onchange="toggleScopeProducts('sellerCreate', false)">
                                <label class="form-check-label small fw-semibold" for="sellerCreateScopeAll">
                                    <i class="fas fa-store text-muted me-1"></i> {{ __('Semua Produk Milik Toko Saya') }}
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="sellerCreateScopeSpecific" value="specific" onchange="toggleScopeProducts('sellerCreate', true)">
                                <label class="form-check-label small fw-semibold" for="sellerCreateScopeSpecific">
                                    <i class="fas fa-boxes text-info me-1"></i> {{ __('Hanya Produk Tertentu') }}
                                </label>
                            </div>
                        </div>

                        {{-- Specific Products Box --}}
                        <div id="sellerCreateSpecificProductsBox" class="border rounded-3 p-3 d-none" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                            @if($products->isEmpty())
                                <p class="text-muted small mb-0">{{ __('Toko Anda belum memiliki produk aktif.') }}</p>
                            @else
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-secondary">{{ __('Pilih Produk Toko Anda:') }}</span>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleAllCheckboxes('sellerCreateProductCheck', true)">{{ __('Pilih Semua') }}</button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllCheckboxes('sellerCreateProductCheck', false)">{{ __('Hapus Semua') }}</button>
                                    </div>
                                </div>
                                <input type="text" class="form-control form-control-sm mb-2" placeholder="{{ __('Cari nama produk...') }}" oninput="filterProductList(this, 'sellerCreateProductList')">
                                <div id="sellerCreateProductList" class="overflow-auto border rounded p-2" style="max-height: 200px; background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                                    @foreach($products as $prod)
                                    <div class="form-check py-1 product-item-row" data-name="{{ strtolower($prod->name) }}">
                                        <input class="form-check-input sellerCreateProductCheck" type="checkbox" name="product_ids[]" value="{{ $prod->id }}" id="sellerCreateProd-{{ $prod->id }}">
                                        <label class="form-check-label small d-flex justify-content-between align-items-center w-100 cursor-pointer" for="sellerCreateProd-{{ $prod->id }}">
                                            <span>{{ $prod->name }}</span>
                                            <span class="text-muted">Rp{{ number_format($prod->price, 0, ',', '.') }}</span>
                                        </label>
                                    </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
                <div class="modal-footer border-0 px-4 py-3" style="background: var(--surface-container-low);">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold rounded-pill px-4">{{ __('Buat Kupon Toko') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Seller Coupon Modals --}}
<div data-m3-island="seller-coupons-modals">
@foreach($coupons as $coupon)
<div class="modal fade" id="editSellerCouponModal-{{ $coupon->id }}" tabindex="-1" aria-labelledby="editSellerCouponModalLabel-{{ $coupon->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 bg-secondary-subtle p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-white p-2 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                        <i class="fas fa-edit text-warning fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-body" id="editSellerCouponModalLabel-{{ $coupon->id }}">{{ __('Edit Kupon:') }} {{ $coupon->code }}</h5>
                        <p class="small text-muted mb-0">{{ __('Perbarui rincian potongan harga atau produk yang berlaku.') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('seller.coupons.update', $coupon->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('KODE KUPON (UPPERCASE)') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" value="{{ $coupon->code }}" required style="border-radius: 10px; text-transform: uppercase;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('TIPE DISKON') }} <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required style="border-radius: 10px;">
                                <option value="fixed" {{ $coupon->type === 'fixed' ? 'selected' : '' }}>{{ __('Nominal Tetap (Rp)') }}</option>
                                <option value="percent" {{ $coupon->type === 'percent' ? 'selected' : '' }}>{{ __('Persentase (%)') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('NILAI DISKON') }} <span class="text-danger">*</span></label>
                            <input type="number" name="value" class="form-control" value="{{ $coupon->value }}" required min="1" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('MIN. BELANJA (Rp)') }} <span class="text-danger">*</span></label>
                            <input type="number" name="min_spend" class="form-control" value="{{ $coupon->min_spend }}" required min="0" style="border-radius: 10px;">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('MAKS. DISKON (Rp, Opsional)') }}</label>
                            <input type="number" name="max_discount" class="form-control" value="{{ $coupon->max_discount }}" min="1" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('KUOTA PENGGUNAAN') }} <span class="text-danger">*</span></label>
                            <input type="number" name="qty" class="form-control" value="{{ $coupon->qty }}" required min="0" style="border-radius: 10px;">
                            <span class="small text-muted">{{ __('Isi 0 untuk tanpa batas') }}</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">{{ __('TGL KADALUARSA') }}</label>
                            <input type="datetime-local" name="expires_at" class="form-control" value="{{ $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '' }}" style="border-radius: 10px;">
                        </div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" name="is_active" id="editSellerIsActive-{{ $coupon->id }}" value="1" {{ $coupon->is_active ? 'checked' : '' }}>
                                <label class="form-check-label small fw-bold" for="editSellerIsActive-{{ $coupon->id }}">{{ __('Aktifkan Kupon') }}</label>
                            </div>
                        </div>
                    </div>

                    {{-- Repeat Usage & Apply Mode Rules (Edit) --}}
                    <div class="p-3 rounded-4 border mb-3" style="background: var(--surface-container, var(--bs-tertiary-bg)); border-color: var(--outline-variant, var(--bs-border-color)) !important;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" name="allow_multiple_uses" id="sellerEditAllowMultiple-{{ $coupon->id }}" value="1" {{ $coupon->allow_multiple_uses ? 'checked' : '' }} onchange="togglePerUserLimit('sellerEdit-{{ $coupon->id }}', this.checked)">
                                    <label class="form-check-label small fw-bold" for="sellerEditAllowMultiple-{{ $coupon->id }}">{{ __('Izinkan Pemakaian Berulang') }}</label>
                                </div>
                                <div id="sellerEdit-{{ $coupon->id }}PerUserLimitBox" class="{{ $coupon->allow_multiple_uses ? '' : 'd-none' }}">
                                    <label class="form-label small text-muted mb-1">{{ __('Limit Pemakaian per Akun') }}</label>
                                    <input type="number" name="max_uses_per_user" class="form-control form-control-sm" min="0" max="10000" value="{{ $coupon->max_uses_per_user ?? '' }}" placeholder="{{ __('0 / kosong = Tanpa batas per akun') }}">
                                    <span class="text-muted" style="font-size: 0.72rem;">{{ __('Kosongkan atau isi 0 untuk tanpa batas per akun (tetap mengikuti kuota total).') }}</span>
                                </div>
                                <div id="sellerEdit-{{ $coupon->id }}SingleUseHint" class="text-muted {{ $coupon->allow_multiple_uses ? 'd-none' : '' }}" style="font-size: 0.72rem;">
                                    {{ __('Nonaktif: setiap akun hanya dapat menggunakan kupon ini 1 kali.') }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" role="switch" name="apply_per_item" id="sellerEditApplyPerItem-{{ $coupon->id }}" value="1" {{ $coupon->isPerItemMode() ? 'checked' : '' }} onchange="updateApplyModeHint('sellerEdit-{{ $coupon->id }}', this.checked)">
                                    <label class="form-check-label small fw-bold" for="sellerEditApplyPerItem-{{ $coupon->id }}">{{ __('Terapkan Potongan Per Produk (Unit)') }}</label>
                                </div>
                                <div id="sellerEdit-{{ $coupon->id }}ApplyModeHint" class="text-muted" style="font-size: 0.72rem;">
                                    {{ $coupon->isPerItemMode() ? __('Mode Per Produk (Unit): diskon mengurangi harga setiap unit produk (misal beli 3 unit = 3× potongan).') : __('Mode Total Belanja: diskon dihitung 1× dari total akumulasi belanja.') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    {{-- Product Scope Selection for Edit --}}
                    @php
                        $hasSpecific = $coupon->products->count() > 0;
                        $assignedIds = $coupon->products->pluck('id')->toArray();
                    @endphp
                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block">{{ __('CAKUPAN PRODUK TOKO') }} <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="sellerEditScopeAll-{{ $coupon->id }}" value="all" {{ !$hasSpecific ? 'checked' : '' }} onchange="toggleScopeProducts('sellerEdit-{{ $coupon->id }}', false)">
                                <label class="form-check-label small fw-semibold" for="sellerEditScopeAll-{{ $coupon->id }}">
                                    <i class="fas fa-store text-muted me-1"></i> {{ __('Semua Produk Milik Toko Saya') }}
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="sellerEditScopeSpecific-{{ $coupon->id }}" value="specific" {{ $hasSpecific ? 'checked' : '' }} onchange="toggleScopeProducts('sellerEdit-{{ $coupon->id }}', true)">
                                <label class="form-check-label small fw-semibold" for="sellerEditScopeSpecific-{{ $coupon->id }}">
                                    <i class="fas fa-boxes text-info me-1"></i> {{ __('Hanya Produk Tertentu') }}
                                </label>
                            </div>
                        </div>

                        {{-- Specific Products Box --}}
                        <div id="sellerEdit-{{ $coupon->id }}SpecificProductsBox" class="border rounded-3 p-3 {{ !$hasSpecific ? 'd-none' : '' }}" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-secondary">{{ __('Pilih Produk Toko Anda:') }}</span>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleAllCheckboxes('sellerEditProductCheck-{{ $coupon->id }}', true)">{{ __('Pilih Semua') }}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllCheckboxes('sellerEditProductCheck-{{ $coupon->id }}', false)">{{ __('Hapus Semua') }}</button>
                                </div>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2" placeholder="{{ __('Cari nama produk...') }}" oninput="filterProductList(this, 'sellerEditProductList-{{ $coupon->id }}')">
                            <div id="sellerEditProductList-{{ $coupon->id }}" class="overflow-auto border rounded p-2" style="max-height: 200px; background: var(--surface-container-lowest); border-color: var(--outline-variant) !important;">
                                @foreach($products as $prod)
                                <div class="form-check py-1 product-item-row" data-name="{{ strtolower($prod->name) }}">
                                    <input class="form-check-input sellerEditProductCheck-{{ $coupon->id }}" type="checkbox" name="product_ids[]" value="{{ $prod->id }}" id="sellerEditProd-{{ $coupon->id }}-{{ $prod->id }}" {{ in_array($prod->id, $assignedIds) ? 'checked' : '' }}>
                                    <label class="form-check-label small d-flex justify-content-between align-items-center w-100 cursor-pointer" for="sellerEditProd-{{ $coupon->id }}-{{ $prod->id }}">
                                        <span>{{ $prod->name }}</span>
                                        <span class="text-muted">Rp{{ number_format($prod->price, 0, ',', '.') }}</span>
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer border-0 px-4 py-3" style="background: var(--surface-container-low);">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Simpan Perubahan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
</div>
@endpush

@push('scripts')
<script>
    function toggleScopeProducts(prefix, show) {
        const box = document.getElementById(prefix + 'SpecificProductsBox');
        if (box) {
            if (show) {
                box.classList.remove('d-none');
            } else {
                box.classList.add('d-none');
            }
        }
    }

    function togglePerUserLimit(prefix, enabled) {
        const box = document.getElementById(prefix + 'PerUserLimitBox');
        const hint = document.getElementById(prefix + 'SingleUseHint');
        if (box) box.classList.toggle('d-none', !enabled);
        if (hint) hint.classList.toggle('d-none', enabled);
    }

    function updateApplyModeHint(prefix, perItem) {
        const hint = document.getElementById(prefix + 'ApplyModeHint');
        if (!hint) return;
        hint.textContent = perItem
            ? @json(__('Mode Per Produk (Unit): diskon mengurangi harga setiap unit produk (misal beli 3 unit = 3× potongan).'))
            : @json(__('Mode Total Belanja: diskon dihitung 1× dari total akumulasi belanja.'));
    }

    function toggleAllCheckboxes(className, check) {
        document.querySelectorAll('.' + className).forEach(cb => {
            cb.checked = check;
        });
    }

    function filterProductList(input, containerId) {
        const query = input.value.toLowerCase().trim();
        const container = document.getElementById(containerId);
        if (!container) return;
        const rows = container.querySelectorAll('.product-item-row');
        rows.forEach(row => {
            const name = row.getAttribute('data-name') || '';
            if (name.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>
@endpush
