@extends('layouts.app')

@section('title', __('Manajemen Stok'))
@section('page_subtitle', __('Stok'))

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-body">{{ __('Manajemen Stok') }}</h4>
        <p class="text-muted small mb-0">{{ __('Kelola stok unit produk digital') }}</p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <button type="button" class="btn btn-sm btn-md-normal btn-success rounded-pill px-3" onclick="confirmExportStock()">
            <i class="fas fa-file-excel me-1.5"></i>{{ __('Ekspor Excel') }}
        </button>
        <button class="btn btn-sm btn-md-normal btn-primary rounded-pill px-3 px-md-4" data-bs-toggle="modal" data-bs-target="#addStockModal">
            <i class="fas fa-plus me-1.5"></i>{{ __('Tambah Stok') }}
        </button>
    </div>
</div>

{{-- Stock Metrics Row --}}
<div class="row g-3 mb-4">
    <div class="col-xl col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Total Stok') }}</div>
                <h3 class="fw-bold mb-0 text-primary">{{ $totalStock }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Ready') }}</div>
                <h3 class="fw-bold mb-0 text-success">{{ $readyStock }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Awaiting') }}</div>
                <h3 class="fw-bold mb-0 text-warning">{{ $awaitingStock }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Simpan Akun') }}</div>
                <h3 class="fw-bold mb-0 text-info">{{ $savedStock }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl col-md-4 col-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3 text-center">
                <div class="text-secondary small fw-bold mb-1">{{ __('Terjual') }}</div>
                <h3 class="fw-bold mb-0 text-secondary">{{ $soldStock }}</h3>
            </div>
        </div>
    </div>
</div>

{{-- Filters Row --}}
<div class="card border-0 shadow-sm mb-3" style="border-radius: 16px;">
    <div class="card-body p-3">
        <form action="{{ route('admin.stock.index') }}" method="GET" class="row g-2 align-items-end">
            {{-- Status Filter --}}
            <div class="col-md-3 col-6">
                <label class="form-label text-muted small fw-bold mb-1">{{ __('Status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>{{ __('Ready') }}</option>
                    <option value="awaiting_benefits" {{ request('status') === 'awaiting_benefits' ? 'selected' : '' }}>{{ __('Awaiting Benefits') }}</option>
                    <option value="saved_for_verification" {{ request('status') === 'saved_for_verification' ? 'selected' : '' }}>{{ __('Simpan Akun') }}</option>
                    <option value="terjual" {{ request('status') === 'terjual' ? 'selected' : '' }}>{{ __('Terjual') }}</option>
                </select>
            </div>
            {{-- Product Filter --}}
            <div class="col-md-3 col-6">
                <label class="form-label text-muted small fw-bold mb-1">{{ __('Produk') }}</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">{{ __('Semua Produk') }}</option>
                    @php
                        $filterProducts = \App\Models\Product::where('is_vpn', false)->orderBy('name')->get();
                    @endphp
                    @foreach($filterProducts as $fp)
                    <option value="{{ $fp->id }}" {{ request('product_id') == $fp->id ? 'selected' : '' }}>
                        {{ $fp->is_suspended ? '🔴' : '✅' }} {{ $fp->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            {{-- Search --}}
            <div class="col-md-4 col-8">
                <label class="form-label text-muted small fw-bold mb-1">{{ __('Pencarian') }}</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Username, konten, kata kunci...') }}" value="{{ request('search') }}">
            </div>
            {{-- Submit --}}
            <div class="col-md-2 col-4">
                <div class="d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill flex-fill"><i class="fas fa-search me-1"></i>{{ __('Filter') }}</button>
                    <a href="{{ route('admin.stock.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill" title="{{ __('Reset') }}"><i class="fas fa-times"></i></a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm overflow-hidden mb-4" style="border-radius: var(--radius-md); background: var(--surface-container-low); border: 1px solid var(--outline-variant) !important;">
    <div class="card-header bg-transparent border-bottom-0 pt-2.5 pb-0 px-3 px-md-4">
        <ul class="nav nav-tabs m3-subnav-tabs border-bottom-0" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ request('status') === null && !request('product_id') && !request('search') ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => null]) }}">{{ __('Semua') }}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') === 'ready' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => 'ready']) }}">{{ __('Ready') }}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') === 'awaiting_benefits' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => 'awaiting_benefits']) }}">{{ __('Awaiting Benefits') }}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') === 'saved_for_verification' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => 'saved_for_verification']) }}">{{ __('Simpan Akun') }}</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') === 'terjual' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => 'terjual']) }}">{{ __('Terjual') }}</a>
            </li>
        </ul>
    </div>
    <div class="card-body p-0 border-top" data-m3-island="admin-stock-table">
        @if($stockUnits->count() > 0)
        @if(request('status') !== 'terjual')
        {{-- Bulk Action Bar --}}
        <div id="bulk-actions-bar" class="border-bottom p-3 d-none flex-wrap gap-2 align-items-center justify-content-between" style="background: var(--surface-container-high);">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-body m3-tabular-nums"><span id="selected-count">0</span> {{ __('akun terpilih') }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#bulkMoveModal">
                    <i class="fas fa-exchange-alt me-1"></i>{{ __('Ubah Status Masal') }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#bulkDeleteModal">
                    <i class="fas fa-trash-alt me-1"></i>{{ __('Hapus Masal') }}
                </button>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3" id="btn-bulk-checkout" data-bs-toggle="modal" data-bs-target="#bulkCheckoutModal" style="display: none;">
                    <i class="fas fa-shopping-cart me-1"></i>{{ __('Checkout') }}
                </button>
            </div>
        </div>
        @endif
        {{-- Desktop Table View --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small border-bottom">
                        @if(request('status') !== 'terjual')
                        <th class="px-4 py-3 border-0" style="width: 40px;">
                            <input type="checkbox" id="select-all-stocks" class="form-check-input select-all-stocks-toggle">
                        </th>
                        <th class="py-3 border-0">ID</th>
                        @else
                        <th class="px-4 py-3 border-0">ID</th>
                        @endif
                        <th class="py-3 border-0">{{ __('Produk') }}</th>
                        <th class="py-3 border-0">{{ __('Uploader') }}</th>
                        <th class="py-3 border-0">{{ __('Username') }}</th>
                        <th class="py-3 border-0">{{ __('Umur Akun') }}</th>
                        @if(request('status') === 'terjual')
                        <th class="py-3 border-0">{{ __('Pembeli') }}</th>
                        <th class="py-3 border-0">{{ __('ID Telegram') }}</th>
                        <th class="py-3 border-0">{{ __('Waktu Transaksi') }}</th>
                        @else
                        <th class="py-3 border-0">{{ __('Konten (Sebagian)') }}</th>
                        <th class="py-3 border-0">{{ __('Status') }}</th>
                        @if(request('status') === 'awaiting_benefits')
                        <th class="py-3 border-0">{{ __('Tersedia Pada') }}</th>
                        @elseif(request('status') === 'saved_for_verification')
                        <th class="py-3 border-0">{{ __('Dapat Diverifikasi Pada') }}</th>
                        @else
                        <th class="py-3 border-0">{{ __('Ditambahkan') }}</th>
                        @endif
                        @endif
                        <th class="py-3 border-0 text-end px-4">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stockUnits as $unit)
                    @php
                        $extractedUsername = '-';
                        if (preg_match('/Username:\s*([^\n]+)/i', $unit->raw_text, $matches)) {
                            $extractedUsername = trim($matches[1]);
                        }
                    @endphp
                    <tr>
                        @if(request('status') !== 'terjual')
                        <td class="px-4">
                            <input type="checkbox" value="{{ $unit->id }}" class="form-check-input stock-checkbox" data-status="{{ $unit->stock_status }}" {{ $unit->is_sold ? 'disabled' : '' }}>
                        </td>
                        <td class="fw-bold text-muted">#{{ $unit->id }}</td>
                        @else
                        <td class="px-4 fw-bold text-muted">#{{ $unit->id }}</td>
                        @endif
                        <td>
                            <span class="fw-semibold text-body">{{ Str::limit($unit->product->name ?? 'Unknown', 25) }}</span>
                            @if($unit->vcc_service)
                                <br><span class="badge bg-primary-subtle text-primary border rounded-pill px-2 py-0.5" style="font-size: 0.7rem;"><i class="fas fa-credit-card me-1"></i>{{ $unit->vcc_service }}</span>
                            @endif
                        </td>
                        <td>
                            @if($unit->uploader)
                                <span class="fw-bold text-body">{{ $unit->uploader->full_name ?? $unit->uploader->username }}</span>
                                @if($unit->uploader->role)
                                    <br><span class="badge bg-secondary-subtle text-secondary px-2 py-0.5 rounded-pill" style="font-size: 0.7rem; font-weight: normal;">{{ ucfirst($unit->uploader->role) }}</span>
                                @endif
                            @else
                                <span class="text-muted small">{{ __('Admin Utama') }}</span>
                            @endif
                        </td>
                        <td class="fw-medium text-body">{{ Str::limit($extractedUsername, 20) }}</td>
                        <td>
                            @if($unit->github_joined_at)
                                <span class="text-body fw-semibold" title="{{ __('Berdasarkan check GitHub') }}">{{ $unit->localized_umur_akun }}</span>
                            @else
                                <span class="text-muted small" title="{{ __('Tanggal input stok') }}">{{ $unit->localized_umur_akun }}</span>
                            @endif
                        </td>
                        
                        @if(request('status') === 'terjual')
                        <td>
                            @if($unit->order && $unit->order->customer)
                                {{ $unit->order->customer->full_name ?? $unit->order->customer->username ?? 'Unknown User' }}
                                @if($unit->order->customer->username)
                                    <br><small class="text-muted">{{ '@'.$unit->order->customer->username }}</small>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($unit->order && $unit->order->customer)
                                <code>{{ $unit->order->customer->telegram_id }}</code>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-secondary small">
                            {{ $unit->order ? $unit->order->created_at->format('d M Y H:i') : '-' }}
                        </td>
                        @else
                        <td><code class="text-body bg-light px-2 py-1 rounded">{{ Str::limit($unit->content ?? $unit->raw_text, 20) }}</code></td>
                        <td>
                            @if($unit->is_sold)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3">{{ __('Terjual') }}</span>
                            @else
                                @php
                                    $statusBadge = match($unit->stock_status) {
                                        'ready' => ['bg' => 'success-subtle', 'text' => 'success', 'label' => 'Ready'],
                                        'awaiting_benefits' => ['bg' => 'warning-subtle', 'text' => 'warning', 'label' => 'Awaiting Benefits'],
                                        'saved_for_verification' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Simpan Akun')],
                                        'saved_ready_notified' => ['bg' => 'primary-subtle', 'text' => 'primary', 'label' => __('Siap Diajukan')],
                                        default => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => $unit->stock_status]
                                    };
                                @endphp
                                <span class="badge bg-{{ $statusBadge['bg'] }} text-{{ $statusBadge['text'] }} rounded-pill px-3">{{ $statusBadge['label'] }}</span>
                            @endif
                        </td>
                        @if(request('status') === 'awaiting_benefits')
                        <td class="text-secondary small fw-bold">
                            @if($unit->available_at)
                                {{ \Carbon\Carbon::parse($unit->available_at)->format('d M Y H:i') }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        @elseif(request('status') === 'saved_for_verification')
                        <td class="text-secondary small fw-bold">
                            @php
                                if ($unit->available_at) {
                                    $verifyAt = \Carbon\Carbon::parse($unit->available_at);
                                } else {
                                    $saveHours = \App\Models\BotSetting::where('key', 'github_pack.save_hours')->value('value') ?? 80;
                                    $verifyAt = $unit->created_at->addHours((int)$saveHours);
                                }
                            @endphp
                            @if($unit->stock_status === 'saved_ready_notified' || $verifyAt->isPast())
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i>{{ __('Siap Diajukan') }}</span>
                            @else
                                <span class="verification-countdown" data-timestamp="{{ $verifyAt->timestamp }}" data-id="{{ $unit->id }}">
                                    {{ $verifyAt->format('d M Y H:i') }}
                                </span>
                            @endif
                        </td>
                        @else
                        <td class="text-secondary small">{{ $unit->created_at->format('d M Y') }}</td>
                        @endif
                        @endif
                        <td class="text-end px-4">
                            <div class="d-flex gap-2 justify-content-end">
                                <button class="btn btn-sm btn-light text-info rounded-circle btn-view-stock-detail" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#detailStockModal" 
                                        data-stock-detail-index="{{ $loop->index }}" 
                                        onclick="openStockDetailModal({{ $loop->index }})" 
                                        title="{{ __('Lihat Detail') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-light text-primary rounded-circle" data-bs-toggle="modal" data-bs-target="#moveStockModal{{ $unit->id }}" title="{{ __('Pindahkan / Ubah Status') }}">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                                                                @if(!$unit->is_sold)
                                <button class="btn btn-sm btn-light text-warning rounded-circle" data-bs-toggle="modal" data-bs-target="#editStockModal{{ $unit->id }}" title="{{ __('Edit') }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.stock.destroy', $unit->id) }}" method="POST" class="d-inline m-0" onsubmit="confirmAction(event, '{{ __('Stok ini belum terjual. Yakin ingin menghapusnya?') }}', '{{ __('Hapus Stok?') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;" title="{{ __('Hapus') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @else
                                <button class="btn btn-sm btn-light text-secondary rounded-circle" disabled title="{{ __('Tidak bisa diedit') }}"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-sm btn-light text-secondary rounded-circle" disabled title="{{ __('Tidak bisa dihapus') }}"><i class="fas fa-trash-alt"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>


                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Collapsible Compact List (< 768px) --}}
        <div class="d-md-none p-2.5 d-flex flex-column gap-2">
            @if(request('status') !== 'terjual')
            <div class="d-flex align-items-center justify-content-between px-2.5 py-1.5 rounded-3" style="background: var(--surface-container-high);">
                <label class="form-check d-flex align-items-center gap-2 mb-0 small fw-semibold text-body" style="cursor: pointer;">
                    <input type="checkbox" class="form-check-input mt-0 select-all-stocks-toggle">
                    <span>{{ __('Pilih Semua di Halaman Ini') }}</span>
                </label>
                <span class="small text-secondary m3-tabular-nums">{{ $stockUnits->count() }} {{ __('item') }}</span>
            </div>
            @endif

            <div class="m3-collapsible-list" id="adminStockAccordion">
            @foreach($stockUnits as $unit)
            @php
                $extractedUsername = '-';
                if (preg_match('/Username:\s*([^\n]+)/i', $unit->raw_text, $matches)) {
                    $extractedUsername = trim($matches[1]);
                }
                $statusBadge = match($unit->stock_status) {
                    'ready' => ['bg' => 'success-subtle', 'text' => 'success', 'label' => 'Ready'],
                    'awaiting_benefits' => ['bg' => 'warning-subtle', 'text' => 'warning', 'label' => 'Awaiting'],
                    'saved_for_verification' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Simpan')],
                    'saved_ready_notified' => ['bg' => 'primary-subtle', 'text' => 'primary', 'label' => __('Siap Ajukan')],
                    default => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => $unit->stock_status]
                };
                $compactTitle = $extractedUsername !== '-' ? $extractedUsername : Str::limit($unit->content ?? $unit->raw_text, 24);
            @endphp
            <div class="m3-mobile-item-card m3-collapsible-card">
                <div class="m3-compact-row">
                    @if(request('status') !== 'terjual')
                        <input type="checkbox" value="{{ $unit->id }}" class="form-check-input mt-0 stock-checkbox flex-shrink-0" data-status="{{ $unit->stock_status }}" {{ $unit->is_sold ? 'disabled' : '' }}>
                    @endif
                    <button type="button"
                            class="m3-compact-trigger"
                            data-bs-toggle="collapse"
                            data-bs-target="#adminStockCollapse-{{ $unit->id }}"
                            aria-expanded="false"
                            aria-controls="adminStockCollapse-{{ $unit->id }}">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-body text-truncate" style="font-size: 0.84rem;">
                                <span class="font-monospace text-primary">#{{ $unit->id }}</span> · {{ Str::limit($compactTitle, 26) }}
                            </div>
                            <div class="text-secondary text-truncate" style="font-size: 0.73rem;">
                                {{ $unit->product->name ?? 'Unknown' }} · {{ $unit->localized_umur_akun }}
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            @if($unit->is_sold)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">{{ __('Terjual') }}</span>
                            @else
                                <span class="badge bg-{{ $statusBadge['bg'] }} text-{{ $statusBadge['text'] }} rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">{{ $statusBadge['label'] }}</span>
                            @endif
                            <i class="fas fa-chevron-down m3-compact-chevron"></i>
                        </div>
                    </button>
                </div>

                <div class="collapse" id="adminStockCollapse-{{ $unit->id }}" data-bs-parent="#adminStockAccordion">
                    <div class="m3-collapsible-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1.5 small text-secondary mb-2">
                            <span><i class="fas fa-upload me-1"></i>{{ $unit->uploader ? ($unit->uploader->full_name ?? $unit->uploader->username) : __('Admin Utama') }}</span>
                            @if($unit->vcc_service)
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5" style="font-size: 0.66rem;"><i class="fas fa-credit-card me-1"></i>{{ $unit->vcc_service }}</span>
                            @endif
                            @if(request('status') === 'terjual' && $unit->order && $unit->order->customer)
                                <span>{{ __('Pembeli:') }} <strong class="text-body">{{ $unit->order->customer->full_name ?? $unit->order->customer->username }}</strong></span>
                            @endif
                        </div>

                        @if(request('status') !== 'terjual')
                            <div class="p-2 rounded-3 mb-2.5 font-monospace small text-body text-truncate" style="background: var(--surface-container-high); font-size: 0.76rem;">
                                {{ Str::limit($unit->content ?? $unit->raw_text, 56) }}
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-1.5">
                            <button type="button" class="btn btn-sm btn-tonal m3-compact-action-btn flex-grow-1 px-2.5"
                                    data-bs-toggle="modal" data-bs-target="#detailStockModal"
                                    data-stock-detail-index="{{ $loop->index }}" onclick="openStockDetailModal({{ $loop->index }})">
                                <i class="fas fa-eye"></i><span>{{ __('Detail') }}</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary m3-compact-action-btn px-2.5" data-bs-toggle="modal" data-bs-target="#moveStockModal{{ $unit->id }}" title="{{ __('Ubah Status') }}">
                                <i class="fas fa-exchange-alt"></i><span>{{ __('Status') }}</span>
                            </button>
                            @if(!$unit->is_sold)
                            <button type="button" class="btn btn-sm btn-outline-warning m3-compact-action-btn px-2.5" data-bs-toggle="modal" data-bs-target="#editStockModal{{ $unit->id }}" title="{{ __('Edit') }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('admin.stock.destroy', $unit->id) }}" method="POST" class="m-0" onsubmit="confirmAction(event, '{{ __('Stok ini belum terjual. Yakin ingin menghapusnya?') }}', '{{ __('Hapus Stok?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger m3-compact-action-btn px-2.5" title="{{ __('Hapus') }}">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
            </div>
        </div>

        <div class="px-4 py-3 border-top">
            {{ $stockUnits->withQueryString()->links() }}
        </div>
        @else
        <div class="text-center py-5">
            <i class="fas fa-cubes text-muted mb-3" style="font-size: 3rem;"></i>
            <p class="text-muted mb-0">{{ __('Belum ada stok unit.') }}</p>
        </div>
        @endif
    </div>
</div>

@push('modals')
{{-- Add Stock Modal --}}
<div class="modal fade" id="addStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg m3-sheet-modal" style="max-width: 860px;">
        <div class="modal-content shadow-lg" style="border-radius: 18px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0 d-flex justify-content-between align-items-center px-4 pt-4">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center shadow-xs" style="width: 40px; height: 40px; font-size: 1.15rem;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">{{ __('Tambah Stok Produk') }}</h5>
                        <p class="text-muted small mb-0" style="font-size: 0.78rem;">{{ __('Input kredensial akun satuan maupun banyak sekaligus dengan auto-deteksi 2FA') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock.store') }}" method="POST" id="addStockForm">
                @csrf
                <div class="modal-body px-4 py-3">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label text-muted small fw-bold mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="fas fa-box text-primary"></i>
                                <span>{{ __('Pilih Produk') }}</span>
                                <span class="text-danger">*</span>
                            </label>
                            <select name="product_id" id="addStockProductId" class="form-select rounded-3 py-2 border-secondary-subtle" required>
                                <option value="">{{ __('-- Pilih Produk Digital --') }}</option>
                                @php
                                    $allProducts = \App\Models\Product::where('is_suspended', false)->where('is_vpn', false)->orderBy('name')->get();
                                @endphp
                                @foreach($allProducts as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (Rp {{ number_format($p->price, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted mt-1" style="font-size: 0.74rem;">
                                <i class="fas fa-info-circle text-primary me-1"></i>{{ __('Produk VPN tidak menggunakan stok manual dan dikelola melalui menu') }} <a href="{{ route('admin.vpn-accounts.index') }}" class="text-decoration-none fw-semibold">{{ __('Kelola VPN') }}</a>.
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label text-muted small fw-bold mb-1.5 d-flex align-items-center gap-1.5">
                                <i class="fas fa-toggle-on text-success"></i>
                                <span>{{ __('Status Awal Stok') }}</span>
                                <span class="text-danger">*</span>
                            </label>
                            <select name="stock_status" id="addStockStatus" class="form-select rounded-3 py-2 border-secondary-subtle" required>
                                <option value="ready">{{ __('Ready') }}</option>
                                <option value="awaiting_benefits">{{ __('Awaiting Benefits') }}</option>
                                <option value="saved_for_verification">{{ __('Simpan Akun (Karantina)') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                            <label class="form-label text-muted small fw-bold mb-0 d-flex align-items-center gap-1.5">
                                <i class="fas fa-key text-warning"></i>
                                <span>{{ __('Data Kredensial Akun') }}</span>
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill fw-normal px-2" style="font-size: 0.7rem;">{{ __('Multi-Baris') }}</span>
                            </label>
                            <span id="stock-draft-status" class="small text-muted d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                <i class="fas fa-cloud text-secondary"></i>
                                <span>{{ __('Auto-save aktif') }}</span>
                            </span>
                        </div>
                        <textarea name="raw_text" id="addStockRawText" class="form-control rounded-3 p-3 border-secondary-subtle" rows="6" required
                                  style="font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.88rem; line-height: 1.55; resize: vertical;"
                                  placeholder="{{ __('Contoh format:&#10;email: user@domain.com&#10;pass: password123&#10;F2A: JBSWY3DPEHPK3PXP&#10;&#10;-- Pisahkan antar akun dengan Enter 2x untuk input banyak sekaligus --') }}"></textarea>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 px-1 text-muted" style="font-size: 0.78rem;">
                            <div class="d-flex align-items-center gap-1 text-secondary">
                                <i class="fas fa-info-circle text-primary"></i>
                                <span>{{ __('Pisahkan antar akun dengan') }} <kbd class="bg-light text-body border px-1 py-0.5 rounded shadow-xs" style="font-size: 0.72rem;">Enter 2x</kbd> {{ __('jika ingin menginput banyak akun sekaligus.') }}</span>
                            </div>
                            <div id="stock-line-counter" class="text-muted fw-medium" style="font-size: 0.75rem;">0 {{ __('baris') }} / 0 {{ __('karakter') }}</div>
                        </div>

                        {{-- Live Preview Parser --}}
                        <div id="stock-preview-container" class="mt-3.5 d-none">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                        <i class="fas fa-eye"></i>
                                        <span>{{ __('Pratinjau') }}</span>
                                    </span>
                                    <span class="fw-bold text-body small">{{ __('Hasil Pemecahan Akun') }} (<span id="preview-count" class="text-primary">0</span>)</span>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                                    <i class="fas fa-shield-alt me-1"></i>{{ __('Auto-Deteksi F2A Aktif') }}
                                </span>
                            </div>
                            <div class="table-responsive border rounded-3 bg-body-tertiary shadow-xs" style="max-height: 220px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                                    <thead class="table-light sticky-top" style="z-index: 1;">
                                        <tr>
                                            <th class="px-3 py-2 text-center text-muted" style="width: 45px;">#</th>
                                            <th class="py-2 text-muted fw-bold" style="width: 220px;">{{ __('USERNAME') }}</th>
                                            <th class="py-2 text-muted fw-bold">{{ __('DETAIL KREDENSIAL') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stock-preview-body" class="bg-white"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-1 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 d-none shadow-xs" id="btn-discard-draft" onclick="discardStockDraft()" title="{{ __('Hapus Draft Tersimpan') }}">
                            <i class="fas fa-trash-alt" style="font-size: 0.75rem;"></i>
                            <span>{{ __('Hapus Draft') }}</span>
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3.5 py-1.5 fw-semibold text-secondary" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-xs" id="btn-save-draft" onclick="saveStockDraft(true)" title="{{ __('Simpan draf saat ini secara manual') }}">
                            <i class="fas fa-bookmark" style="font-size: 0.8rem;"></i>
                            <span>{{ __('Simpan Draft') }}</span>
                        </button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-sm">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('Simpan Stok') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Master Detail Stock Modal with Prev/Next Navigation --}}
<div class="modal fade" id="detailStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content shadow-lg" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0 text-body">{{ __('Detail Data Akun') }}</h5>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fw-semibold px-2.5 py-1" id="stockDetailCounterBadge" style="font-size: 0.72rem;">1 / 1</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold text-muted small mb-1">{{ __('Produk') }}</label>
                    <p class="mb-0 fw-semibold text-body fs-6" id="stockDetailProductName">-</p>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold text-muted small mb-1">{{ __('Isi Data') }}</label>
                    <div id="stockDetailViewerContainer" style="transition: opacity 0.08s ease-in-out;"></div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4 d-flex justify-content-between align-items-center">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" id="stockDetailPrevBtn" onclick="navigateStockDetail(-1)" title="{{ __('Akun Sebelumnya (Panah Kiri)') }}">
                        <i class="fas fa-chevron-left" style="font-size: 0.75rem;"></i>
                        <span>{{ __('Sebelumnya') }}</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" id="stockDetailNextBtn" onclick="navigateStockDetail(1)" title="{{ __('Akun Selanjutnya (Panah Kanan)') }}">
                        <span>{{ __('Selanjutnya') }}</span>
                        <i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i>
                    </button>
                </div>
                <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
            </div>
        </div>
    </div>
</div>

<div data-m3-island="admin-stock-modals">
@foreach($stockUnits as $unit)
{{-- Hidden Source Data for Detail Stock Modal --}}
<div id="stockDetailSource{{ $unit->id }}" class="d-none stock-detail-source-item"
     data-id="{{ $unit->id }}"
     data-index="{{ $loop->index }}"
     data-product="{{ $unit->product->name ?? '-' }}">
    <x-account-credential-viewer :rawText="$unit->raw_text" />
</div>

{{-- Move Stock Modal --}}
<div class="modal fade" id="moveStockModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Ubah Status / Pindah Produk') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock.move', $unit->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Pindah ke Produk') }}</label>
                        <select name="product_id" class="form-select">
                            @php
                                $allMoveProducts = \App\Models\Product::where('is_vpn', false)->orderBy('name')->get();
                            @endphp
                            @foreach($allMoveProducts as $p)
                                <option value="{{ $p->id }}" {{ $unit->product_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Ubah Status') }}</label>
                        <select name="stock_status" class="form-select">
                            <option value="ready" {{ $unit->stock_status === 'ready' && !$unit->is_sold ? 'selected' : '' }}>{{ __('Ready') }}</option>
                            <option value="awaiting_benefits" {{ $unit->stock_status === 'awaiting_benefits' && !$unit->is_sold ? 'selected' : '' }}>{{ __('Awaiting Benefits') }}</option>
                            <option value="saved_for_verification" {{ $unit->stock_status === 'saved_for_verification' && !$unit->is_sold ? 'selected' : '' }}>{{ __('Simpan Akun') }}</option>
                            <option value="terjual" {{ $unit->is_sold ? 'selected' : '' }}>{{ __('Terjual') }}</option>
                        </select>
                        <div class="form-text">{{ __('Mengubah ke status \"Awaiting Benefits\" atau \"Simpan Akun\" akan menjadwal ulang akun ini sesuai dengan konfigurasi jam bot.') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Simpan Perubahan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(!$unit->is_sold)
{{-- Edit Modal --}}
<div class="modal fade" id="editStockModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Edit Detail Stok') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock.update', $unit->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Pilih Produk') }}</label>
                        <select name="product_id" class="form-select">
                            @foreach($allMoveProducts as $p)
                                <option value="{{ $p->id }}" {{ $unit->product_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Status Stok') }}</label>
                        <select name="stock_status" class="form-select">
                            <option value="ready" {{ $unit->stock_status === 'ready' ? 'selected' : '' }}>{{ __('Ready') }}</option>
                            <option value="awaiting_benefits" {{ $unit->stock_status === 'awaiting_benefits' ? 'selected' : '' }}>{{ __('Awaiting Benefits') }}</option>
                            <option value="saved_for_verification" {{ $unit->stock_status === 'saved_for_verification' ? 'selected' : '' }}>{{ __('Simpan Akun') }}</option>
                        </select>
                        <div class="form-text">{{ __('Mengubah ke status "Awaiting Benefits" atau "Simpan Akun" akan menjadwal ulang ketersediaan akun ini.') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Detail Akun / Raw Text') }}</label>
                        <textarea name="raw_text" class="form-control edit-stock-textarea" rows="5" required>{{ $unit->raw_text }}</textarea>
                        <div class="edit-stock-2fa-alert mt-2 d-none"></div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold">{{ __('Simpan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Delete Modal (M3 Alert Dialog Style) --}}
<div class="modal fade" id="deleteStockModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 440px;">
        <div class="modal-content text-center" style="border-radius: 28px; border: none; padding: 24px; background-color: var(--surface-container-high, #ece6f0);">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-body p-0">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 38px; height: 38px; background: var(--surface-container-highest, #dce4eb); color: var(--on-surface-variant, #44474f); font-weight: 600; font-size: 1.1rem;">i</div>
                <h5 class="fw-bold mb-2" style="font-family: var(--font-poppins); font-size: 1.4rem;">{{ __('Hapus Stok?') }}</h5>
                <p class="text-muted small mb-4" style="font-family: var(--font-poppins); font-size: 0.95rem; line-height: 1.5;">{{ __('Stok ini belum terjual. Yakin ingin menghapusnya?') }}</p>
                <div class="d-flex gap-2 justify-content-end align-items-center">
                    <form action="{{ route('admin.stock.destroy', $unit->id) }}" method="POST" class="m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link text-primary text-decoration-none fw-semibold px-3 py-2" style="border-radius: 20px;">{{ __('Konfirmasi') }}</button>
                    </form>
                    <button type="button" class="btn btn-link text-primary text-decoration-none fw-semibold px-3 py-2" data-bs-dismiss="modal" style="border-radius: 20px;">{{ __('Batal') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endforeach
</div>

@if(request('status') !== 'terjual')
{{-- Bulk Move Modal --}}
<div class="modal fade" id="bulkMoveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content" style="border-radius: 16px; border: none;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">{{ __('Ubah Status Masal (') }}<span class="bulk-selected-count">0</span> {{ __('Akun)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.stock.bulkMove') }}" method="POST" id="bulk-move-form">
                @csrf
                <input type="hidden" name="ids" id="bulk-move-ids">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Pindahkan ke Produk (Opsional)') }}</label>
                        <select name="product_id" class="form-select">
                            <option value="">{{ __('-- Pertahankan Produk Asli --') }}</option>
                            @php
                                $allProducts = \App\Models\Product::where('is_suspended', false)->where('is_vpn', false)->orderBy('name')->get();
                            @endphp
                            @foreach($allProducts as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Ubah Status Ke') }}</label>
                        <select name="stock_status" class="form-select" required>
                            <option value="ready">{{ __('Ready') }}</option>
                            <option value="awaiting_benefits">{{ __('Awaiting Benefits') }}</option>
                            <option value="saved_for_verification">{{ __('Simpan Akun') }}</option>
                        </select>
                        <div class="form-text">{{ __('Mengubah status massal akan menjadwal ulang masa karantina akun-akun tersebut sesuai pengaturan jam masing-masing status.') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">{{ __('Terapkan Masal') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Bulk Delete Modal (M3 Alert Dialog Style) --}}
<div class="modal fade" id="bulkDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal" style="max-width: 440px;">
        <div class="modal-content text-center" style="border-radius: 28px; border: none; padding: 24px; background-color: var(--surface-container-high, #ece6f0);">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-body p-0">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 38px; height: 38px; background: var(--surface-container-highest, #dce4eb); color: var(--on-surface-variant, #44474f); font-weight: 600; font-size: 1.1rem;">i</div>
                <h5 class="fw-bold mb-2" style="font-family: var(--font-poppins); font-size: 1.4rem;">{{ __('Hapus Masal?') }}</h5>
                <p class="text-muted small mb-4" style="font-family: var(--font-poppins); font-size: 0.95rem; line-height: 1.5;">{{ __('Anda akan menghapus') }} <span class="bulk-selected-count">0</span> {{ __('akun yang dipilih secara permanen.') }}</p>
                <div class="d-flex gap-2 justify-content-end align-items-center">
                    <form action="{{ route('admin.stock.bulkDestroy') }}" method="POST" id="bulk-delete-form" class="m-0">
                        @csrf
                        <input type="hidden" name="ids" id="bulk-delete-ids">
                        <button type="submit" class="btn btn-link text-primary text-decoration-none fw-semibold px-3 py-2" style="border-radius: 20px;">{{ __('Konfirmasi') }}</button>
                    </form>
                    <button type="button" class="btn btn-link text-primary text-decoration-none fw-semibold px-3 py-2" data-bs-dismiss="modal" style="border-radius: 20px;">{{ __('Batal') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if(request('status') !== 'terjual')
{{-- Bulk Checkout Modal with Optional Customer Assignment --}}
<div class="modal fade" id="bulkCheckoutModal" tabindex="-1" aria-labelledby="bulkCheckoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                        <i class="fas fa-shopping-cart fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-body" id="bulkCheckoutModalLabel">{{ __('Checkout Stok Akun') }}</h5>
                        <p class="small text-secondary mb-0">{{ __('Buat pesanan langsung dari stok akun yang dipilih.') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <form action="{{ route('admin.stock.checkout') }}" method="POST" id="bulk-checkout-form">
                @csrf
                <input type="hidden" name="ids" id="bulk-checkout-ids">
                <input type="hidden" name="customer_id" id="bulk-checkout-customer-id" value="">

                <div class="modal-body p-4 text-start">
                    {{-- Summary info --}}
                    <div class="alert alert-success-subtle border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-3">
                        <i class="fas fa-boxes-stacked text-success fs-4"></i>
                        <div>
                            <div class="fw-bold text-body"><span class="bulk-selected-count">0</span> {{ __('akun terpilih') }}</div>
                            <div class="small text-muted">{{ __('Stok yang dipesan akan otomatis di-reserve dan diteruskan ke pesanan.') }}</div>
                        </div>
                    </div>

                    {{-- Customer Assignment Section --}}
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-body d-block mb-2">
                            <i class="fas fa-user-tag text-primary me-1"></i> {{ __('Tugaskan Pesanan ke Pelanggan (Opsional)') }}
                        </label>
                        
                        <div class="d-flex gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="assign_target" id="assignTargetSelf" value="self" checked onchange="toggleCustomerAssign(false)">
                                <label class="form-check-label small fw-semibold cursor-pointer" for="assignTargetSelf">
                                    <i class="fas fa-user-shield text-muted me-1"></i> {{ __('Saya Sendiri (Admin)') }}
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="assign_target" id="assignTargetCustomer" value="customer" onchange="toggleCustomerAssign(true)">
                                <label class="form-check-label small fw-semibold cursor-pointer" for="assignTargetCustomer">
                                    <i class="fas fa-user-check text-success me-1"></i> {{ __('Tugaskan ke Customer Tertentu') }}
                                </label>
                            </div>
                        </div>

                        {{-- Search & Select Customer Container --}}
                        <div id="customerAssignBox" class="border rounded-3 p-3 bg-light d-none">
                            {{-- Selected Customer Chip --}}
                            <div id="selectedCustomerDisplay" class="alert alert-success border-0 shadow-sm d-none align-items-center justify-content-between p-2 mb-2" style="border-radius: 12px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-size: 0.85rem;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block text-body small" id="selectedCustomerNameText">-</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;" id="selectedCustomerDetailText">-</span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill" onclick="clearSelectedCustomer()" style="font-size: 0.75rem;">
                                    <i class="fas fa-times me-1"></i>{{ __('Ganti') }}
                                </button>
                            </div>

                            <div id="customerSearchWrapper">
                                <label class="form-label small fw-bold text-secondary mb-1">{{ __('Cari Customer:') }}</label>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" id="checkoutCustomerSearch" class="form-control border-start-0" placeholder="{{ __('Ketik nama, @username, email, atau ID Telegram...') }}" autocomplete="off" oninput="debounceCustomerSearch(this.value)">
                                </div>

                                <div id="checkoutCustomerList" class="bg-white border rounded p-1 overflow-auto" style="max-height: 180px;">
                                    @if(isset($customers) && $customers->count() > 0)
                                        @foreach($customers as $c)
                                        <div class="customer-picker-item d-flex align-items-center justify-content-between p-2 rounded cursor-pointer" 
                                             style="cursor: pointer; transition: background-color 0.15s ease;"
                                             onmouseover="this.style.backgroundColor='#f1f5f9'"
                                             onmouseout="this.style.backgroundColor='transparent'"
                                             data-id="{{ $c->id }}" 
                                             data-name="{{ $c->full_name ?? $c->username }}" 
                                             data-username="{{ $c->username }}" 
                                             data-telegram="{{ $c->telegram_id }}" 
                                             data-role="{{ $c->role }}"
                                             onclick="selectCustomerFromPicker({{ $c->id }}, '{{ addslashes($c->full_name ?? $c->username) }}', '{{ addslashes($c->username) }}', '{{ addslashes($c->telegram_id ?? '-') }}')">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div>
                                                    <div class="small fw-semibold text-body">{{ $c->full_name ?? $c->username }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">
                                                        @if($c->username) @<span>{{ $c->username }}</span> @endif
                                                        @if($c->telegram_id) • TG: <code>{{ $c->telegram_id }}</code> @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="badge {{ $c->role === 'seller' ? 'bg-info' : 'bg-secondary' }}-subtle text-body rounded-pill" style="font-size: 0.65rem;">{{ ucfirst($c->role) }}</span>
                                        </div>
                                        @endforeach
                                    @else
                                        <div class="p-3 text-center text-muted small">{{ __('Ketik untuk mencari customer...') }}</div>
                                    @endif
                                </div>
                            </div>

                            <div class="form-text small text-muted mt-2" style="font-size: 0.75rem;">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                {{ __('Setelah diproses, invoice tagihan, rincian pesanan, dan serial key akan otomatis muncul pada menu Pesanan akun customer yang dipilih.') }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold" id="btn-submit-bulk-checkout">
                        <i class="fas fa-shopping-cart me-1"></i> {{ __('Checkout Sekarang') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>"']/g, function(m) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[m];
            });
        }

        // ==========================================
        // DRAFT MANAGEMENT & LIVE PARSER FOR ADD STOCK
        // ==========================================
        const DRAFT_KEY = 'bot_stock_draft_admin';
        const addStockForm = document.getElementById('addStockForm') || document.querySelector('#addStockModal form');
        const rawTextArea = document.querySelector('#addStockModal textarea[name="raw_text"]');
        const selectProduct = document.querySelector('#addStockModal select[name="product_id"]');
        const selectStatus = document.querySelector('#addStockModal select[name="stock_status"]');
        const previewContainer = document.getElementById('stock-preview-container');
        const previewCount = document.getElementById('preview-count');
        const previewBody = document.getElementById('stock-preview-body');
        const draftStatus = document.getElementById('stock-draft-status');
        const btnDiscardDraft = document.getElementById('btn-discard-draft');
        const btnSaveDraft = document.getElementById('btn-save-draft');
        const lineCounter = document.getElementById('stock-line-counter');

        let autoSaveTimer = null;

        function updateDraftStatus(text, iconClass = 'fa-check-circle text-success') {
            if (draftStatus) {
                draftStatus.innerHTML = `<i class="fas ${iconClass}"></i><span>${text}</span>`;
            }
        }

        function saveStockDraft(isManual = false) {
            if (!rawTextArea) return;
            const text = rawTextArea.value;
            const prod = selectProduct ? selectProduct.value : '';
            const status = selectStatus ? selectStatus.value : 'ready';

            if (!text.trim() && !isManual) {
                return;
            }

            const now = new Date();
            const timeString = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const draftData = {
                product_id: prod,
                stock_status: status,
                raw_text: text,
                timeString: timeString,
                timestamp: now.getTime()
            };

            try {
                localStorage.setItem(DRAFT_KEY, JSON.stringify(draftData));
                updateDraftStatus(`Draft tersimpan (${timeString})`, 'fa-check-circle text-success');
                if (btnDiscardDraft && text.trim().length > 0) {
                    btnDiscardDraft.classList.remove('d-none');
                }

                if (isManual) {
                    if (btnSaveDraft) {
                        const origHtml = btnSaveDraft.innerHTML;
                        btnSaveDraft.innerHTML = '<i class="fas fa-check text-success"></i><span>{{ __("Tersimpan!") }}</span>';
                        btnSaveDraft.disabled = true;
                        setTimeout(() => {
                            btnSaveDraft.innerHTML = origHtml;
                            btnSaveDraft.disabled = false;
                        }, 1200);
                    }
                    if (typeof Swal !== 'undefined') {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: '{{ __("Draft berhasil disimpan") }}'
                        });
                    }
                }
            } catch (e) {
                console.warn('Gagal menyimpan draft:', e);
            }
        }

        window.saveStockDraft = saveStockDraft;

        window.discardStockDraft = function() {
            try {
                localStorage.removeItem(DRAFT_KEY);
            } catch (e) {}

            if (rawTextArea) {
                rawTextArea.value = '';
                rawTextArea.dispatchEvent(new Event('input'));
            }
            if (btnDiscardDraft) {
                btnDiscardDraft.classList.add('d-none');
            }
            updateDraftStatus('{{ __("Draft dibersihkan") }}', 'fa-info-circle text-muted');
            if (typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1200
                });
                Toast.fire({
                    icon: 'info',
                    title: '{{ __("Draft telah dibersihkan") }}'
                });
            }
        };

        function restoreStockDraft() {
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || !draft.raw_text) return;

                if (rawTextArea && !rawTextArea.value.trim()) {
                    rawTextArea.value = draft.raw_text;
                    if (selectProduct && draft.product_id) {
                        selectProduct.value = draft.product_id;
                    }
                    if (selectStatus && draft.stock_status) {
                        selectStatus.value = draft.stock_status;
                    }
                    rawTextArea.dispatchEvent(new Event('input'));
                    updateDraftStatus(`{{ __('Draft dipulihkan') }} (${draft.timeString || '{{ __('sebelumnya') }}'})`, 'fa-history text-primary');
                    if (btnDiscardDraft) {
                        btnDiscardDraft.classList.remove('d-none');
                    }
                }
            } catch (e) {
                console.warn('Gagal memulihkan draft:', e);
            }
        }

        // Clear draft when form is successfully submitted
        if (addStockForm) {
            addStockForm.addEventListener('submit', function() {
                try {
                    localStorage.removeItem(DRAFT_KEY);
                } catch (e) {}
            });
        }

        if (rawTextArea && previewContainer && previewCount && previewBody) {
            rawTextArea.addEventListener('input', function() {
                const text = this.value;
                const trimmed = text.trim();

                // Update line & character counter
                if (lineCounter) {
                    const linesCount = trimmed ? trimmed.split('\n').length : 0;
                    lineCounter.textContent = `${linesCount} {{ __('baris') }} / ${text.length} {{ __('karakter') }}`;
                }

                // Debounced auto-save
                updateDraftStatus('{{ __("Menyimpan draft...") }}', 'fa-spinner fa-spin text-secondary');
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    saveStockDraft(false);
                }, 300);

                if (!trimmed) {
                    previewContainer.classList.add('d-none');
                    previewBody.innerHTML = '';
                    if (btnDiscardDraft) btnDiscardDraft.classList.add('d-none');
                    return;
                }

                if (btnDiscardDraft) {
                    btnDiscardDraft.classList.remove('d-none');
                }

                // Split by line dividers (===..., ___...) or double-newlines
                let blocks = [];
                if (/^\s*[=_#-]{3,}\s*$/m.test(trimmed)) {
                    blocks = trimmed.split(/^\s*[=_#-]{3,}\s*$/m);
                } else {
                    blocks = trimmed.split(/\n\s*\n+/);
                }
                let html = '';
                let validCount = 0;

                blocks.forEach((block) => {
                    let cleanBlock = block.replace(/^\s*[=_#-]{3,}\s*\n?|\n?\s*[=_#-]{3,}\s*$/gm, '').trim();
                    if (!cleanBlock) return;

                    validCount++;
                    const notDetectedLabel = '{{ __('Tidak Terdeteksi') }}';
                    let username = notDetectedLabel;
                    let lines = cleanBlock.split('\n');
                    let details = [];

                    lines.forEach(line => {
                        line = line.trim();
                        if (!line || /^\s*[=_#-]{3,}\s*$/.test(line)) return;

                        // Check common username formats
                        let userMatch = line.match(/^(username|user|email|login)\s*:\s*(.+)$/i);
                        if (userMatch) {
                            username = userMatch[2].trim();
                        } else {
                            let parts = line.split(':');
                            let keyLower = parts[0].trim().toLowerCase();
                            if (parts.length === 2 && username === notDetectedLabel && (['username', 'user', 'email', 'login', 'akun'].includes(keyLower) || parts[1].includes('@'))) {
                                username = parts[1].trim();
                            } else {
                                // Check if this detail line contains a 2FA secret
                                let secret = window.TotpEngine ? window.TotpEngine.extractSecret(line) : null;
                                if (secret) {
                                    let badgeHtml = window.TotpEngine.renderBadgeHtml(secret);
                                    details.push(`<span class="text-body fw-medium">${escapeHtml(line)}</span> ${badgeHtml}`);
                                } else {
                                    details.push(escapeHtml(line));
                                }
                            }
                        }
                    });

                    // Fallback to colon or pipe split if no username was explicitly matched
                    if (username === notDetectedLabel && lines.length > 0) {
                        let firstLine = lines[0].trim();
                        let parts = firstLine.split(/[|:]/);
                        if (parts.length >= 2) {
                            username = parts[0].trim();
                            details.push(`Password: ${escapeHtml(parts[1].trim())}`);
                            for (let i = 2; i < parts.length; i++) {
                                let partCandidate = parts[i].trim();
                                let secret = window.TotpEngine ? window.TotpEngine.extractSecret(partCandidate) : null;
                                if (secret) {
                                    let badgeHtml = window.TotpEngine.renderBadgeHtml(secret);
                                    details.push(`<span class="text-body fw-medium">${escapeHtml(partCandidate)}</span> ${badgeHtml}`);
                                } else {
                                    details.push(escapeHtml(partCandidate));
                                }
                            }
                        } else {
                            username = firstLine.substring(0, 30);
                            if (firstLine.length > 30) username += '...';
                        }
                    }

                    // Remove username duplicate and divider lines from details array
                    details = details.filter(d => !d.toLowerCase().includes('username:') && !d.toLowerCase().includes('user:') && !/^\s*[=_#-]{3,}\s*$/.test(d));

                    // Detect 2FA in full block if not already caught per-line
                    let blockSecret = window.TotpEngine ? window.TotpEngine.extractSecret(cleanBlock) : null;
                    let has2fa = blockSecret || /(?:f2a|2fa|totp|authenticator|two[\s_-]*factor|secret)\s*[:=]\s*([A-Za-z2-7\s=-]{8,64})/i.test(cleanBlock)
                        || cleanBlock.includes('otpauth://');
                    let badge2fa = has2fa ? '<span class="badge bg-success-subtle text-success border border-success-subtle ms-1 py-0 px-1.5 rounded-pill" style="font-size: 0.68rem;"><i class="fas fa-shield-alt me-1"></i>2FA Live</span>' : '';

                    html += `
                        <tr>
                            <td class="text-muted text-center px-3 py-2 fw-medium">${validCount}</td>
                            <td class="fw-bold text-primary py-2 text-break" style="max-width: 220px;">${escapeHtml(username)} ${badge2fa}</td>
                            <td class="text-secondary py-2 text-break">${details.join(' <span class="text-muted opacity-50">|</span> ') || escapeHtml(cleanBlock.replace(/\n/g, ', '))}</td>
                        </tr>
                    `;
                });

                if (validCount > 0) {
                    previewCount.textContent = validCount;
                    previewBody.innerHTML = html;
                    previewContainer.classList.remove('d-none');
                } else {
                    previewContainer.classList.add('d-none');
                    previewBody.innerHTML = '';
                }
            });

            // Also auto-save when product or status changes
            if (selectProduct) selectProduct.addEventListener('change', () => saveStockDraft(false));
            if (selectStatus) selectStatus.addEventListener('change', () => saveStockDraft(false));

            // Restore draft on load & when modal opens
            restoreStockDraft();
            const addModalEl = document.getElementById('addStockModal');
            if (addModalEl) {
                addModalEl.addEventListener('shown.bs.modal', function() {
                    restoreStockDraft();
                    if (rawTextArea) rawTextArea.focus();
                });
            }
        }

        // Real-time 2FA Detection for Edit Stock Modals
        function handleEditStock2fa(textarea) {
            const container = textarea.closest('.modal-body') || textarea.parentElement;
            const alertBox = container.querySelector('.edit-stock-2fa-alert');
            if (!alertBox) return;

            const text = textarea.value.trim();
            const secret = window.TotpEngine ? window.TotpEngine.extractSecret(text) : null;
            if (secret && window.TotpEngine) {
                const badge = window.TotpEngine.renderBadgeHtml(secret);
                alertBox.innerHTML = `
                    <div class="alert alert-success border-success-subtle bg-success-subtle text-success-emphasis p-2 rounded-3 d-flex align-items-center justify-content-between shadow-sm">
                        <div class="d-flex align-items-center gap-2 small">
                            <i class="fas fa-shield-alt text-success"></i>
                            <span class="fw-bold">{{ __('2FA Terdeteksi Realtime:') }}</span>
                        </div>
                        <div>${badge}</div>
                    </div>
                `;
                alertBox.classList.remove('d-none');
            } else {
                alertBox.innerHTML = '';
                alertBox.classList.add('d-none');
            }
        }

        document.querySelectorAll('.edit-stock-textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                handleEditStock2fa(this);
            });
            const modal = textarea.closest('.modal');
            if (modal) {
                modal.addEventListener('shown.bs.modal', function() {
                    handleEditStock2fa(textarea);
                });
            }
        });

        // Bulk Action Logic (Delegated & viewport-aware so zero-reload pagination works seamlessly)
        const bulkMoveIdsInput = document.getElementById('bulk-move-ids');
        const bulkDeleteIdsInput = document.getElementById('bulk-delete-ids');

        function updateBulkActions() {
            const bulkActionBar = document.getElementById('bulk-actions-bar');
            const selectedCountSpan = document.getElementById('selected-count');
            const bulkSelectedCountSpans = document.querySelectorAll('.bulk-selected-count');
            const uniqueSelected = new Map();
            document.querySelectorAll('.stock-checkbox:checked:not(:disabled)').forEach(cb => {
                uniqueSelected.set(cb.value, cb.getAttribute('data-status'));
            });
            const count = uniqueSelected.size;

            if (count > 0) {
                if (bulkActionBar) {
                    bulkActionBar.classList.remove('d-none');
                    bulkActionBar.classList.add('d-flex');
                }
                if (selectedCountSpan) selectedCountSpan.textContent = count;
                bulkSelectedCountSpans.forEach(span => span.textContent = count);

                const ids = Array.from(uniqueSelected.keys());
                const idsString = JSON.stringify(ids);
                if (bulkMoveIdsInput) bulkMoveIdsInput.value = idsString;
                if (bulkDeleteIdsInput) bulkDeleteIdsInput.value = idsString;
                
                const checkoutBtn = document.getElementById('btn-bulk-checkout');
                const bulkCheckoutIdsInput = document.getElementById('bulk-checkout-ids');
                if (bulkCheckoutIdsInput) bulkCheckoutIdsInput.value = idsString;
                
                let allValidForCheckout = true;
                uniqueSelected.forEach(status => {
                    if (status !== 'ready' && status !== 'awaiting_benefits' && status !== 'saved_for_verification') {
                        allValidForCheckout = false;
                    }
                });
                if (checkoutBtn) {
                    checkoutBtn.style.display = allValidForCheckout ? 'inline-block' : 'none';
                }
            } else {
                if (bulkActionBar) {
                    bulkActionBar.classList.add('d-none');
                    bulkActionBar.classList.remove('d-flex');
                }
                if (bulkMoveIdsInput) bulkMoveIdsInput.value = '';
                if (bulkDeleteIdsInput) bulkDeleteIdsInput.value = '';
                const bulkCheckoutIdsInput = document.getElementById('bulk-checkout-ids');
                if (bulkCheckoutIdsInput) bulkCheckoutIdsInput.value = '';
            }
        }

        function syncSelectAllState() {
            const allIds = new Set();
            const checkedIds = new Set();
            document.querySelectorAll('.stock-checkbox').forEach(cb => {
                if (!cb.disabled) {
                    allIds.add(cb.value);
                    if (cb.checked) checkedIds.add(cb.value);
                }
            });
            const isAll = allIds.size > 0 && allIds.size === checkedIds.size;
            document.querySelectorAll('.select-all-stocks-toggle').forEach(sa => { sa.checked = isAll; });
        }

        document.addEventListener('change', function(ev) {
            const target = ev.target;
            if (!target || !target.classList) return;

            if (target.classList.contains('select-all-stocks-toggle')) {
                const isChecked = target.checked;
                document.querySelectorAll('.select-all-stocks-toggle').forEach(other => { other.checked = isChecked; });
                document.querySelectorAll('.stock-checkbox').forEach(cb => {
                    if (!cb.disabled) cb.checked = isChecked;
                });
                updateBulkActions();
                return;
            }

            if (target.classList.contains('stock-checkbox')) {
                const val = target.value;
                const isChecked = target.checked;
                document.querySelectorAll('.stock-checkbox').forEach(peer => {
                    if (peer.value === val && !peer.disabled) peer.checked = isChecked;
                });
                syncSelectAllState();
                updateBulkActions();
            }
        });

        document.addEventListener('m3:island-updated', function(ev) {
            if (ev.detail && ev.detail.name === 'admin-stock-table') {
                updateBulkActions();
            }
        });

        // Countdown Logic
        const countdownElements = document.querySelectorAll('.verification-countdown');
        let notificationShown = false; // Prevents spamming toasts if multiple accounts are ready
        
        if (countdownElements.length > 0) {
            function updateCountdowns() {
                const now = Math.floor(Date.now() / 1000);
                let newReadyCount = 0;
                
                countdownElements.forEach(el => {
                    if (el.dataset.ready === 'true') return;
                    
                    const targetTimestamp = parseInt(el.dataset.timestamp);
                    const diff = targetTimestamp - now;
                    
                    if (diff <= 0) {
                        el.dataset.ready = 'true';
                        el.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>{{ __('Siap Diverifikasi') }}</span>';
                        newReadyCount++;
                    } else {
                        const hours = Math.floor(diff / 3600);
                        const minutes = Math.floor((diff % 3600) / 60);
                        const seconds = diff % 60;
                        
                        let timeString = '';
                        if (hours > 0) timeString += hours + 'j ';
                        if (minutes > 0 || hours > 0) timeString += minutes + 'm ';
                        timeString += seconds + 'd';
                        
                        el.innerHTML = '<span class="text-info"><i class="fas fa-clock me-1"></i>' + timeString + '</span>';
                    }
                });
                
                if (newReadyCount > 0 && !notificationShown && typeof Swal !== 'undefined') {
                    notificationShown = true;
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 5000,
                        timerProgressBar: true,
                    });
                    Toast.fire({
                        icon: 'info',
                        title: '{{ __('Ada stok akun yang sudah siap diverifikasi!') }}'
                    });
                }
            }
            
            updateCountdowns();
            setInterval(updateCountdowns, 1000);
        }
    });

function confirmExportStock() {
    Swal.fire({
        title: '{{ __('Konfirmasi Ekspor Data') }}',
        html: '<p class="text-muted small mb-3">{{ __('Untuk keamanan, masukkan password admin Anda sebelum mengekspor data stok.') }}</p>',
        input: 'password',
        inputPlaceholder: '{{ __('Masukkan password Anda...') }}',
        inputAttributes: { autocomplete: 'current-password' },
        showCancelButton: true,
        showDenyButton: false,
        confirmButtonText: '<i class="fas fa-file-excel me-1"></i> {{ __('Ekspor') }}',
        cancelButtonText: '{{ __('Batal') }}',
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        allowOutsideClick: true,
        allowEscapeKey: true,
        customClass: { input: 'form-control', popup: 'rounded-4' },
        didOpen: () => {
            const cancelBtn = Swal.getCancelButton();
            if (cancelBtn) {
                cancelBtn.onclick = (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    Swal.close();
                };
            }
        },
        inputValidator: (value) => {
            if (!value) return '{{ __('Password wajib diisi!') }}';
        }
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }
        let form = document.createElement('form');
        form.method = 'POST';
        form.action = "{{ route('admin.stock.export', request()->all()) }}";
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = "{{ csrf_token() }}";
        const pwdInput = document.createElement('input');
        pwdInput.type = 'hidden';
        pwdInput.name = 'password';
        pwdInput.value = result.value;
        form.appendChild(csrfInput);
        form.appendChild(pwdInput);
        document.body.appendChild(form);
        form.submit();
    });
}

function toggleCustomerAssign(show) {
    const box = document.getElementById('customerAssignBox');
    if (box) {
        if (show) {
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
            clearSelectedCustomer();
        }
    }
}

function selectCustomerFromPicker(id, name, username, telegram) {
    const idInput = document.getElementById('bulk-checkout-customer-id');
    if (idInput) idInput.value = id;

    const nameText = document.getElementById('selectedCustomerNameText');
    if (nameText) nameText.textContent = name;

    const detailText = document.getElementById('selectedCustomerDetailText');
    if (detailText) {
        let det = (username ? '@' + username : '');
        if (telegram && telegram !== '-') {
            det += (det ? ' | ' : '') + 'TG: ' + telegram;
        }
        detailText.textContent = det || 'ID #' + id;
    }

    const display = document.getElementById('selectedCustomerDisplay');
    if (display) {
        display.classList.remove('d-none');
        display.classList.add('d-flex');
    }

    const searchWrapper = document.getElementById('customerSearchWrapper');
    if (searchWrapper) searchWrapper.classList.add('d-none');
}

function clearSelectedCustomer() {
    const idInput = document.getElementById('bulk-checkout-customer-id');
    if (idInput) idInput.value = '';

    const display = document.getElementById('selectedCustomerDisplay');
    if (display) {
        display.classList.add('d-none');
        display.classList.remove('d-flex');
    }

    const searchWrapper = document.getElementById('customerSearchWrapper');
    if (searchWrapper) searchWrapper.classList.remove('d-none');

    const searchInput = document.getElementById('checkoutCustomerSearch');
    if (searchInput) {
        searchInput.value = '';
        filterLocalCustomerList('');
    }
}

let customerSearchTimeout = null;
function debounceCustomerSearch(query) {
    clearTimeout(customerSearchTimeout);
    customerSearchTimeout = setTimeout(() => {
        performCustomerSearch(query);
    }, 250);
}

function performCustomerSearch(query) {
    const trimmed = query.trim().toLowerCase();
    const container = document.getElementById('checkoutCustomerList');
    if (!container) return;

    if (trimmed.length === 0) {
        filterLocalCustomerList('');
        return;
    }

    // First filter locally
    filterLocalCustomerList(trimmed);

    // Also fetch from API to ensure complete matches
    fetch(`{{ route('admin.stock.search-customers') }}?q=${encodeURIComponent(trimmed)}`)
        .then(res => res.json())
        .then(users => {
            if (users && users.length > 0) {
                let html = '';
                users.forEach(u => {
                    const displayName = u.full_name || u.username || 'User #' + u.id;
                    const uname = u.username ? '@' + u.username : '';
                    const tg = u.telegram_id ? `• TG: <code>${u.telegram_id}</code>` : '';
                    const roleBadge = u.role === 'seller' ? 'bg-info' : 'bg-secondary';
                    const safeName = displayName.replace(/'/g, "\\'");
                    const safeUname = (u.username || '').replace(/'/g, "\\'");
                    const safeTg = (u.telegram_id || '-').toString().replace(/'/g, "\\'");

                    html += `
                        <div class="customer-picker-item d-flex align-items-center justify-content-between p-2 rounded cursor-pointer"
                             style="cursor: pointer; transition: background-color 0.15s ease;"
                             onmouseover="this.style.backgroundColor='#f1f5f9'"
                             onmouseout="this.style.backgroundColor='transparent'"
                             onclick="selectCustomerFromPicker(${u.id}, '${safeName}', '${safeUname}', '${safeTg}')">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.75rem;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <div class="small fw-semibold text-body">${displayName}</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">${uname} ${tg}</div>
                                </div>
                            </div>
                            <span class="badge ${roleBadge}-subtle text-body rounded-pill" style="font-size: 0.65rem;">${u.role}</span>
                        </div>
                    `;
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = '<div class="p-3 text-center text-muted small">{{ __("Tidak ada customer yang cocok.") }}</div>';
            }
        })
        .catch(err => {
            console.error('Customer search error:', err);
        });
}

function filterLocalCustomerList(filter) {
    const container = document.getElementById('checkoutCustomerList');
    if (!container) return;
    const items = container.querySelectorAll('.customer-picker-item');
    items.forEach(el => {
        const text = (el.textContent || '').toLowerCase();
        if (!filter || text.includes(filter)) {
            el.style.display = 'flex';
        } else {
            el.style.display = 'none';
        }
    });
}
</script>
@endpush
@endsection
