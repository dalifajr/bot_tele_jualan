@extends('layouts.app')

@section('title', __('Manajemen Seller & Pendapatan'))
@section('page_subtitle', __('Sellers'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1">{{ __('Manajemen Seller & Kemitraan') }}</h4>
        <p class="text-muted mb-0">{{ __('Daftar mitra seller, status penangguhan, dan detail saldo pendapatan') }}</p>
    </div>
    <div>
        <a href="{{ route('sellers.show', Auth::id()) }}" target="_blank" class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold">
            <i class="fas fa-store me-1.5"></i> {{ __('Kunjungi Profil Toko Saya') }}
        </a>
    </div>
</div>

{{-- Metrics Row --}}
<div class="row g-3 mb-4">
    <div class="col-xl col-md-4 col-6">
        <div class="card border h-100" style="border-radius: 16px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Total Seller Mitra') }}</div>
                <h3 class="fw-bold mb-0 text-primary">{{ $totalSellers }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-6">
        <div class="card border h-100" style="border-radius: 16px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Seller Aktif') }}</div>
                <h3 class="fw-bold mb-0 text-success">{{ $activeSellers }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-12">
        <div class="card border h-100" style="border-radius: 16px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Seller Ditangguhkan') }}</div>
                <h3 class="fw-bold mb-0 text-danger">{{ $suspendedSellers }}</h3>
            </div>
        </div>
    </div>
</div>

<div class="card border mb-4" style="border-radius: 16px;">
    <div class="card-body p-3">
        <form action="{{ route('admin.sellers.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-0 bg-body-tertiary" placeholder="{{ __('Cari username, nama, email, atau ID Telegram...') }}" value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2 col-6">
                <select name="status" class="form-select border-0 bg-body-tertiary">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Aktif') }}</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Ditangguhkan') }}</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <select name="period" class="form-select border-0 bg-body-tertiary">
                    <option value="7_days" {{ request('period') === '7_days' || !request('period') ? 'selected' : '' }}>{{ __('7 Hari Terakhir') }}</option>
                    <option value="30_days" {{ request('period') === '30_days' ? 'selected' : '' }}>{{ __('30 Hari Terakhir') }}</option>
                    <option value="6_months" {{ request('period') === '6_months' ? 'selected' : '' }}>{{ __('6 Bulan Terakhir') }}</option>
                    <option value="1_year" {{ request('period') === '1_year' ? 'selected' : '' }}>{{ __('1 Tahun Terakhir') }}</option>
                </select>
            </div>
            <div class="col-md-3 col-12 d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-primary px-3 rounded-pill flex-fill">{{ __('Cari & Filter') }}</button>
                @if(request('search') || request('status') || request('period'))
                    <a href="{{ route('admin.sellers.index') }}" class="btn btn-light px-3 rounded-pill">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card border overflow-hidden" style="border-radius: 16px;">
    <div class="card-body p-0" data-m3-island="admin-sellers-table">
        @if($sellers->count() > 0)
        {{-- Desktop Table View --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small border-bottom">
                        <th class="px-4 py-3 border-0">{{ __('No') }}</th>
                        <th class="py-3 border-0">{{ __('Nama Seller & Telegram') }}</th>
                        <th class="py-3 border-0">{{ __('Status') }}</th>
                        <th class="py-3 border-0 text-center">{{ __('Jumlah Produk') }}</th>
                        <th class="py-3 border-0">{{ __('Saldo Seller') }}</th>
                        <th class="py-3 border-0">{{ __('Pendapatan Bersih') }}</th>
                        <th class="py-3 border-0">{{ __('Kontribusi') }}</th>
                        <th class="py-3 border-0">{{ __('Tren Penjualan') }}</th>
                        <th class="py-3 border-0 text-end px-4">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sellers as $seller)
                    <tr>
                        <td class="px-4 text-muted small fw-bold">{{ $loop->iteration + ($sellers->firstItem() - 1) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold flex-shrink-0 overflow-hidden" style="width: 36px; height: 36px;">
                                    @if($seller->avatar)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($seller->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        {{ strtoupper(substr($seller->full_name ?? $seller->username ?? 'U', 0, 1)) }}
                                    @endif
                                </div>
                                <div>
                                    <div class="fw-bold text-primary">{{ $seller->full_name ?? 'Unknown' }}</div>
                                    <div class="small text-muted d-flex align-items-center gap-1">
                                        <span>{{ $seller->username ? '@'.$seller->username : '-' }}</span>
                                        @if($seller->telegram_id)
                                            <span class="badge bg-body-tertiary text-secondary small py-0 px-1 border" style="font-size: 0.7rem;">
                                                <i class="fab fa-telegram-plane text-info me-1"></i>{{ $seller->telegram_id }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-1">
                                        @if(!empty($seller->commission_per_product))
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="fas fa-boxes me-1"></i>{{ __('Komisi Per-Produk') }}
                                            </span>
                                        @else
                                            <span class="badge bg-body-tertiary text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="fas fa-user-tag me-1"></i>{{ __('Komisi Per-Seller (:fee%)', ['fee' => $seller->platform_fee_percent ?? 10]) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($seller->is_suspended)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2"><i class="fas fa-ban me-1"></i>{{ __('Ditangguhkan') }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success rounded-pill px-2"><i class="fas fa-check me-1"></i>{{ __('Aktif') }}</span>
                            @endif
                        </td>
                        <td class="text-center fw-bold">{{ $seller->products_count }}</td>
                        <td>
                            <div class="d-flex flex-column gap-1" style="line-height: 1.2;">
                                <div>
                                    <span class="fw-bold text-success" style="font-size: 0.85rem;">Rp {{ number_format($seller->wallet_balance ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div>
                                    <span class="fw-bold text-warning" style="font-size: 0.85rem;">Rp {{ number_format($seller->held_balance ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold text-primary" style="font-size: 0.88rem;">Rp {{ number_format($seller->net_earnings ?? 0, 0, ',', '.') }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-body m3-tabular-nums">{{ $seller->contribution_percentage }}%</div>
                            <small class="text-muted m3-tabular-nums" style="font-size: 0.72rem; display: block; white-space: nowrap;">{{ __('Komisi') }}: Rp {{ number_format($seller->commission_amount, 0, ',', '.') }}</small>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <svg viewBox="0 0 100 30" width="70" height="22" style="overflow: visible; flex-shrink: 0;">
                                    <path d="{{ $seller->sparkline_path }}" fill="none" 
                                          stroke="{{ $seller->trend_direction === 'up' ? '#20c997' : ($seller->trend_direction === 'down' ? '#dc3545' : '#6c757d') }}" 
                                          stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <div style="flex-shrink: 0;">
                                    @if($seller->trend_direction === 'up')
                                        <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.7rem; white-space: nowrap;">
                                            <i class="fas fa-arrow-up me-1"></i>+{{ $seller->percentage_change }}%
                                        </span>
                                    @elseif($seller->trend_direction === 'down')
                                        <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 0.7rem; white-space: nowrap;">
                                            <i class="fas fa-arrow-down me-1"></i>{{ $seller->percentage_change }}%
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.7rem; white-space: nowrap;">
                                            <i class="fas fa-minus me-1"></i>0.0%
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="text-end px-4">
                            @if($seller->id !== Auth::id())
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy": "fixed"}' aria-expanded="false">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" style="border-radius: 12px; min-width: 200px;">
                                    <li>
                                        <a class="dropdown-item py-2 text-primary fw-semibold" href="{{ route('sellers.show', $seller->id) }}" target="_blank">
                                            <i class="fas fa-external-link-alt me-2 text-primary"></i> {{ __('Kunjungi Profil Toko') }}
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <button class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $seller->id }}">
                                            <i class="fas fa-user-shield me-2 text-primary"></i> {{ __('Ubah Detail Akses') }}
                                        </button>
                                    </li>
                                     <li>
                                         <button class="dropdown-item py-2 text-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#exportSellerPdfModal{{ $seller->id }}">
                                             <i class="fas fa-file-pdf me-2 text-danger"></i> {{ __('Laporan Performa (PDF)') }}
                                         </button>
                                     </li>
                                    <li>
                                        <form action="{{ route('admin.users.impersonate', $seller->id) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="dropdown-item py-2 text-info">
                                                <i class="fas fa-user-secret me-2"></i> {{ __('Masuk sebagai') }}
                                            </button>
                                        </form>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    
                                    @if($seller->is_suspended)
                                        <li>
                                            <form action="{{ route('admin.users.unsuspend', $seller->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-success">
                                                    <i class="fas fa-unlock me-2"></i> {{ __('Cabut Penangguhan') }}
                                                </button>
                                            </form>
                                        </li>
                                    @else
                                        <li>
                                            <form action="{{ route('admin.users.suspend', $seller->id) }}" method="POST">
                                                @csrf
                                                <button type="button" class="dropdown-item py-2 text-warning" onclick="confirmSuspend(event)">
                                                    <i class="fas fa-ban me-2"></i> {{ __('Suspend Pengguna') }}
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                    
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('admin.users.destroy', $seller->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="dropdown-item py-2 text-danger" onclick="confirmAction(event, '{{ __('Yakin ingin menghapus permanen seller ini? Data login & akses bot akan terhapus.') }}')">
                                                <i class="fas fa-trash me-2"></i> {{ __('Hapus Pengguna') }}
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                            @else
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <a href="{{ route('sellers.show', $seller->id) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="{{ __('Kunjungi Profil Toko Anda') }}">
                                    <i class="fas fa-external-link-alt me-1"></i> {{ __('Profil Toko') }}
                                </a>
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1.5">{{ __('Ini Anda') }}</span>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Collapsible Compact List (< 768px) --}}
        <div class="d-md-none p-2.5 m3-collapsible-list" id="adminSellersAccordion">
            @foreach($sellers as $seller)
            <div class="m3-mobile-item-card m3-collapsible-card">
                <div class="m3-compact-row">
                    <button type="button"
                            class="m3-compact-trigger"
                            data-bs-toggle="collapse"
                            data-bs-target="#adminSellerCollapse-{{ $seller->id }}"
                            aria-expanded="false"
                            aria-controls="adminSellerCollapse-{{ $seller->id }}">
                        <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1">
                            <div class="position-relative flex-shrink-0">
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold overflow-hidden" style="width: 34px; height: 34px; font-size: 0.82rem;">
                                    @if($seller->avatar)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($seller->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        {{ strtoupper(substr($seller->full_name ?? $seller->username ?? 'U', 0, 1)) }}
                                    @endif
                                </div>
                                <span class="m3-status-dot {{ $seller->is_suspended ? 'bg-danger' : 'bg-success' }}"></span>
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-body text-truncate" style="font-size: 0.86rem;">{{ $seller->full_name ?? 'Unknown' }}</div>
                                <div class="text-secondary text-truncate" style="font-size: 0.74rem;">
                                    {{ $seller->username ? '@'.$seller->username : '-' }} · {{ $seller->products_count }} {{ __('Produk') }}
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <div class="text-end">
                                <div class="fw-bold text-success m3-tabular-nums" style="font-size: 0.8rem;">Rp {{ number_format($seller->wallet_balance ?? 0, 0, ',', '.') }}</div>
                                <div class="text-secondary m3-tabular-nums" style="font-size: 0.66rem;">{{ $seller->contribution_percentage }}%</div>
                            </div>
                            <i class="fas fa-chevron-down m3-compact-chevron"></i>
                        </div>
                    </button>
                </div>

                <div class="collapse" id="adminSellerCollapse-{{ $seller->id }}" data-bs-parent="#adminSellersAccordion">
                    <div class="m3-collapsible-body">
                        <div class="d-flex flex-wrap gap-1.5 mb-2">
                            @if($seller->is_suspended)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2">{{ __('Ditangguhkan') }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success rounded-pill px-2">{{ __('Aktif') }}</span>
                            @endif
                            @if(!empty($seller->commission_per_product))
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2">{{ __('Komisi Per-Produk') }}</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">{{ __('Fee :fee%', ['fee' => $seller->platform_fee_percent ?? 10]) }}</span>
                            @endif
                            @if($seller->trend_direction === 'up')
                                <span class="badge bg-success-subtle text-success rounded-pill px-2 m3-tabular-nums"><i class="fas fa-arrow-up me-1"></i>+{{ $seller->percentage_change }}%</span>
                            @elseif($seller->trend_direction === 'down')
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2 m3-tabular-nums"><i class="fas fa-arrow-down me-1"></i>{{ $seller->percentage_change }}%</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 m3-tabular-nums">0.0%</span>
                            @endif
                            @if($seller->telegram_id)
                                <span class="badge bg-secondary-subtle text-body rounded-pill px-2 font-monospace">TG {{ $seller->telegram_id }}</span>
                            @endif
                        </div>

                        <div class="row g-2 py-2 px-2.5 rounded-3 mb-2.5 m3-tabular-nums" style="background: var(--surface-container-high);">
                            <div class="col-6">
                                <div class="text-secondary" style="font-size: 0.68rem;">{{ __('Saldo Tertahan') }}</div>
                                <div class="fw-semibold text-warning small">Rp {{ number_format($seller->held_balance ?? 0, 0, ',', '.') }}</div>
                            </div>
                            <div class="col-6 text-end">
                                <div class="text-secondary" style="font-size: 0.68rem;">{{ __('Pendapatan Bersih') }}</div>
                                <div class="fw-bold text-primary small">Rp {{ number_format($seller->net_earnings ?? 0, 0, ',', '.') }}</div>
                            </div>
                        </div>

                        <div class="m3-mobile-action-grid">
                            <div class="m3-mobile-action-row is-split">
                                <a href="{{ route('sellers.show', $seller->id) }}" target="_blank" class="btn btn-sm btn-tonal m3-compact-action-btn px-2.5">
                                    <i class="fas fa-store"></i><span>{{ __('Profil Toko') }}</span>
                                </a>
                                @if($seller->id !== Auth::id())
                                <button type="button" class="btn btn-sm btn-outline-primary m3-compact-action-btn px-2.5" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $seller->id }}">
                                    <i class="fas fa-user-shield"></i><span>{{ __('Akses') }}</span>
                                </button>
                                @endif
                            </div>
                            @if($seller->id !== Auth::id())
                            <div class="m3-mobile-action-row">
                                <form action="{{ route('admin.users.impersonate', $seller->id) }}" method="POST" class="m-0 flex-grow-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-info m3-compact-action-btn w-100 px-2">
                                        <i class="fas fa-user-secret"></i><span class="text-truncate">{{ __('Masuk') }}</span>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-outline-danger m3-compact-action-btn px-2.5 flex-shrink-0" data-bs-toggle="modal" data-bs-target="#exportSellerPdfModal{{ $seller->id }}">
                                    <i class="fas fa-file-pdf"></i><span>PDF</span>
                                </button>
                                @if($seller->is_suspended)
                                    <form action="{{ route('admin.users.unsuspend', $seller->id) }}" method="POST" class="m-0 flex-shrink-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success m3-compact-action-btn px-2.5">
                                            <i class="fas fa-unlock"></i><span>{{ __('Aktifkan') }}</span>
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.users.suspend', $seller->id) }}" method="POST" class="m-0 flex-shrink-0">
                                        @csrf
                                        <button type="button" class="btn btn-sm btn-outline-warning m3-compact-action-btn px-2.5" onclick="confirmSuspend(event)">
                                            <i class="fas fa-ban"></i><span>{{ __('Suspend') }}</span>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.users.destroy', $seller->id) }}" method="POST" class="m-0 flex-shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-sm btn-outline-danger m3-compact-action-btn m3-action-icon-btn" title="{{ __('Hapus Pengguna') }}" aria-label="{{ __('Hapus Pengguna') }}" onclick="confirmAction(event, '{{ __('Yakin ingin menghapus permanen seller ini? Data login & akses bot akan terhapus.') }}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="px-4 py-3 border-top">
            {{ $sellers->links() }}
        </div>
        @else
        <div class="text-center py-5">
            <i class="fas fa-store text-muted mb-3" style="font-size: 3rem;"></i>
            <p class="text-muted mb-0">{{ __('Tidak ada seller yang ditemukan.') }}</p>
        </div>
        @endif
    </div>
</div>
@endsection

@push('modals')
<div data-m3-island="admin-sellers-modals">
@foreach($sellers as $user)
@if($user->id !== Auth::id())
{{-- Edit Role Modal --}}
<div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 20px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold text-body">{{ __('Ubah Hak Akses & Detail Seller') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">{{ __('Nama Pengguna') }}</p>
                        <h6 class="fw-bold text-primary">{{ $user->full_name ?? $user->username ?? 'Unknown' }}</h6>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Role Akses') }}</label>
                        <select name="role" id="role_select_{{ $user->id }}" class="form-select" onchange="toggleSellerFields({{ $user->id }})" required>
                            <option value="customer" {{ $user->role === 'customer' ? 'selected' : '' }}>{{ __('Customer (Biasa)') }}</option>
                            <option value="seller" {{ $user->role === 'seller' ? 'selected' : '' }}>{{ __('Seller (Penjual Mitra)') }}</option>
                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>{{ __('Admin (Penuh)') }}</option>
                        </select>
                    </div>

                    <div id="seller_fields_{{ $user->id }}" class="{{ $user->role === 'seller' ? '' : 'd-none' }}">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">{{ __('Saldo Dompet (Wallet Balance)') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-body-tertiary text-muted">Rp</span>
                                <input type="number" name="wallet_balance" class="form-control" value="{{ $user->wallet_balance ?? 0 }}" min="0">
                            </div>
                        </div>
                        <div class="mb-3 p-3 bg-body-tertiary rounded-3 border">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <label class="form-check-label fw-bold text-body mb-0" for="comm_per_prod_{{ $user->id }}">
                                        {{ __('Skema Komisi Khusus Per-Produk') }}
                                    </label>
                                    <div class="text-muted small" style="font-size: 0.75rem;">
                                        {{ __('Aktifkan jika potongan komisi diatur per-produk di Katalog Admin.') }}
                                    </div>
                                </div>
                                <div class="form-check form-switch ms-3">
                                    <input class="form-check-input" type="checkbox" role="switch" name="commission_per_product" id="comm_per_prod_{{ $user->id }}" value="1" {{ !empty($user->commission_per_product) ? 'checked' : '' }} onchange="toggleCommissionScheme({{ $user->id }})">
                                </div>
                            </div>
                            <div id="per_prod_alert_{{ $user->id }}" class="{{ !empty($user->commission_per_product) ? '' : 'd-none' }} mt-2">
                                <div class="badge bg-primary-subtle text-primary border border-primary-subtle small fw-normal d-block text-start p-2" style="white-space: normal; line-height: 1.4;">
                                    <i class="fas fa-info-circle me-1"></i> {{ __('Mode Per-Produk Aktif: Potongan komisi dihitung sesuai setelan masing-masing produk di Katalog Admin (input Fee % di bawah menjadi nilai cadangan jika produk belum disetel).') }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold" id="seller_fee_label_{{ $user->id }}">
                                {{ !empty($user->commission_per_product) ? __('Fee Default Platform (Cadangan %)') : __('Persentase Potongan Platform (Fee %)') }}
                            </label>
                            <div class="input-group">
                                <input type="number" name="platform_fee_percent" class="form-control" value="{{ $user->platform_fee_percent ?? 10 }}" min="0" max="100">
                                <span class="input-group-text bg-body-tertiary text-muted">%</span>
                            </div>
                            <div class="form-text small text-muted">{{ __('Komisi bagi hasil yang dipotong oleh platform saat transaksi lunas.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">{{ __('Jam Karantina Default (Save Hours)') }}</label>
                            <div class="input-group">
                                <input type="number" name="seller_save_hours" class="form-control" value="{{ $user->seller_save_hours ?? 80 }}" min="0">
                                <span class="input-group-text bg-body-tertiary text-muted">{{ __('jam') }}</span>
                            </div>
                            <div class="form-text small text-muted">{{ __('Durasi karantina stok sebelum pindah otomatis dari *Simpan Akun* ke *Ready*.') }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold d-block">{{ __('Akses Fitur Tool') }}</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="allowed_tools[]" value="github_checker" id="tool_github_{{ $user->id }}" {{ is_array($user->allowed_tools) && in_array('github_checker', $user->allowed_tools) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="tool_github_{{ $user->id }}">{{ __('GitHub Live Checker') }}</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="allowed_tools[]" value="gmail_checker" id="tool_gmail_{{ $user->id }}" {{ is_array($user->allowed_tools) && in_array('gmail_checker', $user->allowed_tools) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="tool_gmail_{{ $user->id }}">{{ __('Gmail Live Checker') }}</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="allowed_tools[]" value="2fa_generator" id="tool_2fa_{{ $user->id }}" {{ is_array($user->allowed_tools) && in_array('2fa_generator', $user->allowed_tools) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="tool_2fa_{{ $user->id }}">{{ __('2FA Code Generator') }}</label>
                            </div>
                        </div>
                    </div>

                    {{-- Hidden fallbacks if not seller to prevent validation failure --}}
                    <div id="seller_hidden_{{ $user->id }}" class="{{ $user->role === 'seller' ? 'd-none' : '' }}">
                        <input type="hidden" name="wallet_balance" id="hidden_balance_{{ $user->id }}" value="{{ $user->wallet_balance ?? 0 }}">
                        <input type="hidden" name="platform_fee_percent" id="hidden_fee_{{ $user->id }}" value="{{ $user->platform_fee_percent ?? 10 }}">
                        <input type="hidden" name="seller_save_hours" id="hidden_hours_{{ $user->id }}" value="{{ $user->seller_save_hours ?? 80 }}">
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

{{-- Export Seller Performance PDF Modal --}}
<div class="modal fade" id="exportSellerPdfModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 20px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold text-body"><i class="fas fa-file-pdf text-danger me-2"></i>{{ __('Laporan Performa Seller (PDF)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.sellers.report-pdf', $user->id) }}" method="GET" target="_blank">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <p class="mb-1 text-muted small">{{ __('Seller Target') }}</p>
                        <h6 class="fw-bold text-primary">{{ $user->full_name ?? $user->username ?? 'Unknown' }}</h6>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label text-muted small fw-bold">{{ __('Tanggal Mulai') }}</label>
                            <input type="date" name="start_date" class="form-control rounded-3" value="{{ now()->subDays(30)->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small fw-bold">{{ __('Tanggal Selesai') }}</label>
                            <input type="date" name="end_date" class="form-control rounded-3" value="{{ now()->format('Y-m-d') }}" required>
                        </div>
                    </div>
                    
                    <div class="alert alert-info py-2 small border-0 bg-info bg-opacity-10 text-info rounded-3 mb-0">
                        <i class="fas fa-info-circle me-1"></i> {{ __('Laporan akan dibuka secara live di tab baru dalam format PDF.') }}
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> {{ __('Buka PDF Live') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach
</div>
@endpush

@push('scripts')
<script>
function toggleSellerFields(userId) {
    var roleSelect = document.getElementById('role_select_' + userId);
    var sellerFields = document.getElementById('seller_fields_' + userId);
    var sellerHidden = document.getElementById('seller_hidden_' + userId);
    
    var inputs = sellerFields.getElementsByTagName('input');
    
    if (roleSelect.value === 'seller') {
        sellerFields.classList.remove('d-none');
        sellerHidden.classList.add('d-none');
        document.getElementById('hidden_balance_' + userId).disabled = true;
        document.getElementById('hidden_fee_' + userId).disabled = true;
        document.getElementById('hidden_hours_' + userId).disabled = true;
        for (var i = 0; i < inputs.length; i++) {
            inputs[i].disabled = false;
        }
    } else {
        sellerFields.classList.add('d-none');
        sellerHidden.classList.remove('d-none');
        document.getElementById('hidden_balance_' + userId).disabled = false;
        document.getElementById('hidden_fee_' + userId).disabled = false;
        document.getElementById('hidden_hours_' + userId).disabled = false;
        for (var i = 0; i < inputs.length; i++) {
            inputs[i].disabled = true;
        }
    }
}

function toggleCommissionScheme(userId) {
    var switchInput = document.getElementById('comm_per_prod_' + userId);
    var alertBox = document.getElementById('per_prod_alert_' + userId);
    var label = document.getElementById('seller_fee_label_' + userId);
    if (!switchInput) return;

    if (switchInput.checked) {
        if (alertBox) alertBox.classList.remove('d-none');
        if (label) label.innerText = "{{ __('Fee Default Platform (Cadangan %)') }}";
    } else {
        if (alertBox) alertBox.classList.add('d-none');
        if (label) label.innerText = "{{ __('Persentase Potongan Platform (Fee %)') }}";
    }
}

document.addEventListener("DOMContentLoaded", function() {
    @foreach($sellers as $user)
    @if($user->id !== Auth::id())
    toggleSellerFields({{ $user->id }});
    @endif
    @endforeach
});

function confirmSuspend(event) {
    event.preventDefault();
    let element = event.currentTarget;
    let form = element.closest('form');
    
    Swal.fire({
        title: '{{ __('Alasan Penangguhan') }}',
        input: 'text',
        inputLabel: '{{ __('Masukkan alasan penangguhan (opsional):') }}',
        inputPlaceholder: '{{ __('Tulis alasan di sini...') }}',
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonText: '{{ __('Lanjut') }}',
        denyButtonText: '{{ __('Lewati') }}',
        cancelButtonText: '{{ __('Batal') }}',
        confirmButtonColor: '#3085d6',
        denyButtonColor: '#6c757d',
        cancelButtonColor: '#d33',
        customClass: {
            input: 'form-control rounded-pill px-3',
            popup: 'rounded-4'
        }
    }).then((result) => {
        if (result.isDismissed && result.dismiss === Swal.DismissReason.cancel) {
            return;
        }
        
        let reason = '';
        if (result.isConfirmed) {
            reason = result.value || '';
        } else if (result.isDenied) {
            reason = '';
        } else {
            return;
        }
        
        Swal.fire({
            title: '{{ __('Konfirmasi Penangguhan') }}',
            text: '{{ __('Apakah Anda yakin ingin menangguhkan pengguna ini? Akses bot mereka akan diblokir.') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '{{ __('Ya, Tangguhkan!') }}',
            cancelButtonText: '{{ __('Batal') }}',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            customClass: {
                popup: 'rounded-4'
            }
        }).then((confirmResult) => {
            if (confirmResult.isConfirmed) {
                let loader = document.getElementById('pageLoader');
                if (loader) {
                    loader.classList.remove('fade-out');
                }
                if (typeof startTopLoadingBar === 'function') {
                    startTopLoadingBar();
                }
                
                let inputReason = document.createElement('input');
                inputReason.type = 'hidden';
                inputReason.name = 'reason';
                inputReason.value = reason;
                form.appendChild(inputReason);
                
                form.submit();
            }
        });
    });
}
</script>
@endpush

@push('styles')
<style>
.table-responsive {
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
}
.dropdown-menu {
    z-index: 1060 !important;
}
</style>
@endpush
