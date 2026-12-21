@extends('layouts.app')

@section('title', __('Kelola Layanan Rekber'))
@section('page_subtitle', __('Admin / Rekber'))

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12 col-md-5">
        <h4 class="fw-bold mb-1 text-body">{{ __('Kelola Layanan Rekber (Escrow)') }}</h4>
        <p class="text-muted small mb-0">{{ __('Kelola transaksi rekening bersama, verifikasi deposit masuk, pelepasan payout, dan penyelesaian sengketa.') }}</p>
    </div>
    <div class="col-12 col-md-7 text-md-end d-flex align-items-center justify-content-md-end gap-2 flex-wrap">
        <a href="{{ route('admin.escrow.create') }}" class="btn btn-primary rounded-pill px-3 fw-semibold">
            <i class="fas fa-plus me-1"></i> {{ __('Inisiasi Rekber Baru') }}
        </a>
        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#escrowSettingsModal">
            <i class="fas fa-cog me-1"></i> {{ __('Tarif & Rekening') }}
        </button>
    </div>
</div>

{{-- Metric Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border p-3 h-100" style="border-radius: 14px;">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-shield-halved fs-5"></i>
                </div>
                <div>
                    <small class="text-muted d-block">{{ __('Dana Diamankan') }}</small>
                    <span class="fs-5 fw-bold text-body m3-tabular-nums">Rp {{ number_format($holdingFunds, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border p-3 h-100" style="border-radius: 14px;">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-receipt fs-5"></i>
                </div>
                <div>
                    <small class="text-muted d-block">{{ __('Verifikasi Deposit') }}</small>
                    <span class="fs-5 fw-bold text-body m3-tabular-nums">{{ $pendingDepositCount }} {{ __('Tiket') }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border p-3 h-100" style="border-radius: 14px;">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-money-bill-transfer fs-5"></i>
                </div>
                <div>
                    <small class="text-muted d-block">{{ __('Menunggu Payout') }}</small>
                    <span class="fs-5 fw-bold text-body m3-tabular-nums">{{ $pendingPayoutCount }} {{ __('Tiket') }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border p-3 h-100" style="border-radius: 14px;">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="fas fa-gavel fs-5"></i>
                </div>
                <div>
                    <small class="text-muted d-block">{{ __('Sengketa Terbuka') }}</small>
                    <span class="fs-5 fw-bold {{ $disputedCount > 0 ? 'text-danger' : 'text-body' }} m3-tabular-nums">{{ $disputedCount }} {{ __('Kasus') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filters & Search --}}
<div class="card border mb-4" style="border-radius: 14px;">
    <div class="card-body p-3">
        <form action="{{ route('admin.escrow.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control bg-body-tertiary border-start-0" placeholder="{{ __('Cari kode, judul, pembeli, penjual...') }}" value="{{ $search }}">
                </div>
            </div>
            <div class="col-8 col-md-6">
                <div class="d-flex gap-1 flex-nowrap overflow-x-auto" style="scrollbar-width: thin;">
                    <a href="{{ route('admin.escrow.index', ['status' => 'all']) }}" class="btn btn-xs rounded-pill px-2.5 py-1 {{ empty($status) || $status === 'all' ? 'btn-primary' : 'btn-light' }}">{{ __('Semua') }}</a>
                    <a href="{{ route('admin.escrow.index', ['status' => \App\Models\EscrowTransaction::STATUS_DEPOSIT_SUBMITTED]) }}" class="btn btn-xs rounded-pill px-2.5 py-1 {{ $status === \App\Models\EscrowTransaction::STATUS_DEPOSIT_SUBMITTED ? 'btn-info text-white' : 'btn-light' }}">{{ __('Deposit') }} ({{ $pendingDepositCount }})</a>
                    <a href="{{ route('admin.escrow.index', ['status' => \App\Models\EscrowTransaction::STATUS_WAITING_PAYOUT]) }}" class="btn btn-xs rounded-pill px-2.5 py-1 {{ $status === \App\Models\EscrowTransaction::STATUS_WAITING_PAYOUT ? 'btn-warning text-dark' : 'btn-light' }}">{{ __('Payout') }} ({{ $pendingPayoutCount }})</a>
                    <a href="{{ route('admin.escrow.index', ['status' => \App\Models\EscrowTransaction::STATUS_DISPUTED]) }}" class="btn btn-xs rounded-pill px-2.5 py-1 {{ $status === \App\Models\EscrowTransaction::STATUS_DISPUTED ? 'btn-danger text-white' : 'btn-light text-danger' }}">{{ __('Sengketa') }} ({{ $disputedCount }})</a>
                    <a href="{{ route('admin.escrow.index', ['status' => \App\Models\EscrowTransaction::STATUS_COMPLETED]) }}" class="btn btn-xs rounded-pill px-2.5 py-1 {{ $status === \App\Models\EscrowTransaction::STATUS_COMPLETED ? 'btn-success text-white' : 'btn-light' }}">{{ __('Selesai') }}</a>
                </div>
            </div>
            <div class="col-4 col-md-2 text-end">
                <button type="submit" class="btn btn-sm btn-light rounded-pill px-3">{{ __('Filter') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Transactions Table --}}
<div class="card border" style="border-radius: 16px;" data-m3-island="admin-escrow-table">
    <div class="card-body p-0">
        @if($transactions->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="fas fa-handshake-slash fs-2 mb-2 opacity-50"></i>
                <p class="small mb-0">{{ __('Tidak ada transaksi rekber ditemukan.') }}</p>
            </div>
        @else
            {{-- Desktop Table View --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-body-tertiary">
                        <tr>
                            <th class="ps-4 py-3 small text-muted text-uppercase">{{ __('Kode & Produk') }}</th>
                            <th class="py-3 small text-muted text-uppercase">{{ __('Pembeli') }}</th>
                            <th class="py-3 small text-muted text-uppercase">{{ __('Penjual') }}</th>
                            <th class="py-3 small text-muted text-uppercase">{{ __('Nominal & Fee') }}</th>
                            <th class="py-3 small text-muted text-uppercase">{{ __('Status') }}</th>
                            <th class="pe-4 py-3 text-end small text-muted text-uppercase">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $trx)
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-body">{{ $trx->title }}</div>
                                    <code class="small text-primary">{{ $trx->transaction_code }}</code>
                                </td>
                                <td class="py-3 small">
                                    <strong class="text-body">{{ $trx->buyer_name }}</strong>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $trx->buyer_contact }}</div>
                                </td>
                                <td class="py-3 small">
                                    <strong class="text-body">{{ $trx->seller_name }}</strong>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $trx->seller_contact }}</div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-bold text-body m3-tabular-nums">Rp {{ number_format($trx->amount, 0, ',', '.') }}</div>
                                    <small class="text-muted m3-tabular-nums" style="font-size: 0.72rem;">
                                        Fee: Rp {{ number_format($trx->fee_amount, 0, ',', '.') }}
                                    </small>
                                </td>
                                <td class="py-3">
                                    <span class="badge bg-{{ $trx->status_badge }} rounded-pill px-2.5 py-1">
                                        {{ $trx->status_label }}
                                    </span>
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-sm btn-light rounded-pill px-2.5 border" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Pilihan Aksi') }}">
                                            <i class="fas fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border rounded-3">
                                            <li>
                                                <a class="dropdown-item small py-2" href="{{ route('admin.escrow.show', $trx->transaction_code) }}">
                                                    <i class="fas fa-eye text-primary me-2"></i> {{ __('Detail & Kelola') }}
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item small py-2" href="{{ route('admin.escrow.edit', $trx->transaction_code) }}">
                                                    <i class="fas fa-edit text-warning me-2"></i> {{ __('Edit Transaksi') }}
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item small py-2" href="{{ route('escrow.public.show', $trx->public_token) }}" target="_blank">
                                                    <i class="fas fa-external-link-alt text-info me-2"></i> {{ __('Buka Ruang Publik') }}
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('admin.escrow.destroy', $trx->transaction_code) }}" method="POST" onsubmit="confirmAction(event, '{{ __('Apakah Anda yakin ingin menghapus transaksi rekber :code beserta seluruh obrolan dan bukti lampiran?', ['code' => $trx->transaction_code]) }}', '{{ __('Hapus Transaksi Rekber') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small py-2 text-danger">
                                                        <i class="fas fa-trash-alt me-2"></i> {{ __('Hapus Permanen') }}
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                    <a href="{{ route('admin.escrow.show', $trx->transaction_code) }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold ms-1">
                                        {{ __('Kelola') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Collapsible Compact List (< 768px) --}}
            <div class="d-md-none p-2.5 m3-collapsible-list" id="adminEscrowAccordion">
                @foreach($transactions as $trx)
                    <div class="m3-mobile-item-card m3-collapsible-card">
                        <div class="m3-compact-row">
                            <button type="button"
                                    class="m3-compact-trigger"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#adminEscrowCollapse-{{ $trx->id }}"
                                    aria-expanded="false"
                                    aria-controls="adminEscrowCollapse-{{ $trx->id }}">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-bold text-body text-truncate" style="font-size: 0.85rem;">{{ $trx->title }}</div>
                                    <div class="text-secondary text-truncate" style="font-size: 0.73rem;">
                                        <span class="font-monospace text-primary">{{ $trx->transaction_code }}</span> · {{ $trx->buyer_name }} ↔ {{ $trx->seller_name }}
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <div class="text-end">
                                        <div class="fw-bold text-body m3-tabular-nums" style="font-size: 0.8rem;">Rp {{ number_format($trx->amount, 0, ',', '.') }}</div>
                                        <span class="badge bg-{{ $trx->status_badge }} rounded-pill px-2 py-0" style="font-size: 0.64rem;">{{ $trx->status_label }}</span>
                                    </div>
                                    <i class="fas fa-chevron-down m3-compact-chevron"></i>
                                </div>
                            </button>
                        </div>

                        <div class="collapse" id="adminEscrowCollapse-{{ $trx->id }}" data-bs-parent="#adminEscrowAccordion">
                            <div class="m3-collapsible-body">
                                <div class="row g-2 small text-secondary mb-2.5">
                                    <div class="col-6">
                                        <div><i class="fas fa-user-tag me-1"></i>{{ __('Pembeli:') }}</div>
                                        <strong class="text-body text-truncate d-block">{{ $trx->buyer_name }}</strong>
                                        <span class="text-muted" style="font-size: 0.72rem;">{{ $trx->buyer_contact }}</span>
                                    </div>
                                    <div class="col-6">
                                        <div><i class="fas fa-store me-1"></i>{{ __('Penjual:') }}</div>
                                        <strong class="text-body text-truncate d-block">{{ $trx->seller_name }}</strong>
                                        <span class="text-muted" style="font-size: 0.72rem;">{{ $trx->seller_contact }}</span>
                                    </div>
                                    <div class="col-12 pt-1 border-top d-flex justify-content-between" style="border-color: var(--outline-variant) !important;">
                                        <span>{{ __('Biaya Rekber') }}</span>
                                        <strong class="text-body m3-tabular-nums">Rp {{ number_format($trx->fee_amount, 0, ',', '.') }}</strong>
                                    </div>
                                </div>

                                <div class="m3-mobile-action-row">
                                    <a href="{{ route('admin.escrow.show', $trx->transaction_code) }}" class="btn btn-sm btn-primary m3-compact-action-btn flex-grow-1 px-2.5">
                                        <i class="fas fa-eye"></i><span>{{ __('Kelola') }}</span>
                                    </a>
                                    <a href="{{ route('admin.escrow.edit', $trx->transaction_code) }}" class="btn btn-sm btn-outline-warning m3-compact-action-btn px-2.5 flex-shrink-0">
                                        <i class="fas fa-edit"></i><span>{{ __('Edit') }}</span>
                                    </a>
                                    <a href="{{ route('escrow.public.show', $trx->public_token) }}" target="_blank" class="btn btn-sm btn-outline-info m3-compact-action-btn m3-action-icon-btn" title="{{ __('Buka Ruang Publik') }}" aria-label="{{ __('Buka Ruang Publik') }}">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                    <form action="{{ route('admin.escrow.destroy', $trx->transaction_code) }}" method="POST" class="m-0 flex-shrink-0" onsubmit="confirmAction(event, '{{ __('Apakah Anda yakin ingin menghapus transaksi rekber :code beserta seluruh obrolan dan bukti lampiran?', ['code' => $trx->transaction_code]) }}', '{{ __('Hapus Transaksi Rekber') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger m3-compact-action-btn m3-action-icon-btn" title="{{ __('Hapus Permanen') }}" aria-label="{{ __('Hapus Permanen') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($transactions->hasPages())
                <div class="p-3 border-top d-flex justify-content-center">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

{{-- Escrow Settings Modal --}}
<div class="modal fade" id="escrowSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered m3-sheet-modal">
        <div class="modal-content border-0" style="border-radius: 20px; overflow: hidden;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-0 pb-0 p-4">
                <h6 class="modal-title fw-bold text-body">
                    <i class="fas fa-sliders text-primary me-1.5"></i> {{ __('Pengaturan Tarif & Rekening Rekber') }}
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.escrow.settings') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">{{ __('Persentase Biaya Rekber (%)') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.1" name="fee_percent" class="form-control rounded-start-3" value="{{ $feePercent }}" min="0" max="50" required>
                            <span class="input-group-text bg-body-tertiary text-muted">%</span>
                        </div>
                        <div class="form-text small text-muted">{{ __('Biaya dihitung murni berdasarkan persentase nominal transaksi rekber.') }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">{{ __('Informasi Rekening Bank Escrow Toko') }} <span class="text-danger">*</span></label>
                        <textarea name="bank_info" class="form-control rounded-3 font-monospace small" rows="4" placeholder="{{ __('Tuliskan nomor rekening bank resmi toko untuk menerima transfer deposit pembeli...') }}" required>{{ $bankInfo }}</textarea>
                        <div class="form-text small text-muted">{{ __('Informasi ini akan ditampilkan kepada pembeli saat instruksi pembayaran rekber.') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-tonal rounded-pill px-4" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">{{ __('Simpan Pengaturan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
