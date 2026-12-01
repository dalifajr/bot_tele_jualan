@extends('layouts.app')

@section('title', __('Detail Komplain #') . $complaint->complaint_ref)
@section('page_subtitle', __('Detail Komplain'))

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.complaints.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="fas fa-arrow-left me-1"></i> {{ __('Kembali ke List Komplain') }}
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success small py-2 mb-3"><i class="fas fa-check-circle me-1"></i>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger small py-2 mb-3"><i class="fas fa-exclamation-circle me-1"></i>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    {{-- Left: Details & Stock info --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
            <div class="card-header bg-transparent border-0 pt-4 px-4">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-toolbox text-warning me-2"></i>
                        {{ __('Tiket Komplain #') }}{{ $complaint->complaint_ref }}
                    </h5>
                    @php
                        $statusBadge = match($complaint->status) {
                            'new' => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Baru')],
                            'review' => ['bg' => 'warning-subtle', 'text' => 'warning', 'label' => __('Ditinjau')],
                            'refund_requested' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Proses Refund')],
                            'done' => ['bg' => 'success-subtle', 'text' => 'success', 'label' => __('Selesai')],
                            'rejected' => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => __('Ditolak')],
                            default => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => $complaint->status]
                        };
                    @endphp
                    <span class="badge bg-{{ $statusBadge['bg'] }} text-{{ $statusBadge['text'] }} rounded-pill px-3 py-1.5">
                        {{ $statusBadge['label'] }}
                    </span>
                </div>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <span class="text-muted small">{{ __('Pelanggan') }}</span>
                        <div class="fw-bold text-primary">{{ $complaint->customer->full_name ?? 'Unknown User' }}</div>
                        <small class="text-muted">Username: {{ '@' . ($complaint->customer->username ?? $complaint->customer_username_snapshot) }}</small>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">{{ __('Tanggal Keluhan') }}</span>
                        <div class="fw-bold">{{ $complaint->created_at ? $complaint->created_at->format('d M Y H:i:s') : '-' }}</div>
                    </div>
                </div>

                <hr>

                <div class="mb-4">
                    <span class="text-muted small fw-bold d-block mb-1">{{ __('Rincian Keluhan Pelanggan:') }}</span>
                    <div class="bg-body-secondary rounded-3 p-3 text-body text-wrap small" style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.5;">{{ $complaint->complaint_text }}</div>
                </div>

                @if($complaint->attachment_path)
                <div class="mb-4">
                    <span class="text-muted small fw-bold d-block mb-1">{{ __('Lampiran Foto Bukti:') }}</span>
                    <a href="{{ asset('storage/' . $complaint->attachment_path) }}" target="_blank">
                        <img src="{{ asset('storage/' . $complaint->attachment_path) }}" alt="{{ __('Bukti Komplain') }}" class="img-fluid rounded-3 border" style="max-height: 300px; object-fit: contain;">
                    </a>
                </div>
                @endif

                {{-- Associated Order & Targeted Product/Seller --}}
                @if($complaint->order)
                @php
                    $resolvedProd = $targetProduct ?? $complaint->resolveTargetProduct();
                    $resolvedSeller = $targetSeller ?? $complaint->resolveTargetSeller();
                    $resolvedItem = $complaint->resolveTargetOrderItem();
                    $calcRefund = isset($refundableAmount) ? (int) $refundableAmount : $complaint->calculateRefundableAmount();
                @endphp
                <hr>
                <div class="mb-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-shopping-bag text-primary me-2"></i>{{ __('Pesanan Terkait:') }} {{ $complaint->order->order_ref }}</h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <span class="text-muted small">{{ __('Produk Dikomplain') }}</span>
                            <div class="fw-semibold">{{ $resolvedProd->name ?? '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small">{{ __('Penjual Terkait') }}</span>
                            <div class="fw-semibold">{{ $resolvedSeller?->display_name ?? '-' }}</div>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small">{{ __('Kuantitas Item') }}</span>
                            <div class="fw-semibold">{{ $resolvedItem ? $resolvedItem->quantity : $complaint->order->quantity }} Pcs</div>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small">{{ __('Nilai Refund Item') }}</span>
                            <div class="fw-semibold text-success">Rp {{ number_format($calcRefund, 0, ',', '.') }}</div>
                            @if($complaint->order->items->count() > 1)
                            <small class="text-muted" style="font-size: 0.72rem;">{{ __('Total Order:') }} {{ $complaint->order->formatted_total }}</small>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Digital Stock details --}}
                @php
                    $displayUnits = (isset($orderTargetUnits) && $orderTargetUnits->count() > 0)
                        ? $orderTargetUnits
                        : ($complaint->order->stockUnits ?? collect());
                @endphp
                @if($displayUnits->count() > 0)
                <hr>
                <div class="mb-0">
                    <h6 class="fw-bold mb-3 text-success"><i class="fas fa-key me-2"></i>{{ __('Kredensial Akun Dikirim ke Pelanggan:') }}</h6>
                    <div class="bg-light text-body rounded-3 p-3 text-break" style="max-height: 300px; overflow-y: auto; font-family: monospace; white-space: pre-wrap; font-size: 0.85rem; border: 1px solid rgba(0,0,0,0.05);">
@foreach($displayUnits as $unit)
<b>Unit #{{ $unit->id }} ({{ $unit->product->name ?? '-' }} | Status: {{ $unit->stock_status }}{{ $unit->is_replaced ? ' | Pengganti' : '' }} | Pemilik: {{ $unit->seller->full_name ?? 'Admin' }}):</b>
{{ $unit->raw_text }}
@if(!$loop->last)

----------------------------------------

@endif
@endforeach
                    </div>
                </div>
                @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Right: Update Resolution card --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="fas fa-gavel text-primary me-2"></i>{{ __('Resolusi Tiket') }}</h6>
                
                <form action="{{ route('admin.complaints.updateStatus', $complaint->id) }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">{{ __('Pilih Status Baru') }}</label>
                        <select name="status" id="status-select" class="form-select" required>
                            <option value="">{{ __('-- Pilih Keputusan --') }}</option>
                            <option value="review" {{ old('status', $complaint->status) === 'review' ? 'selected' : '' }}>{{ __('Ditinjau (In Review)') }}</option>
                            <option value="replacement" {{ old('status') === 'replacement' ? 'selected' : '' }}>{{ __('Kirim Akun Pengganti') }}</option>
                            <option value="refund_wallet" {{ $complaint->refunded_to_wallet_at ? 'disabled' : '' }} {{ old('status') === 'refund_wallet' ? 'selected' : '' }}>{{ __('Auto-Refund ke Dompet Saldo Pembeli (Rp:amt)', ['amt' => number_format($calcRefund ?? $complaint->calculateRefundableAmount(), 0, ',', '.')]) }}</option>
                            <option value="refund_external" {{ old('status') === 'refund_external' ? 'selected' : '' }}>{{ __('Refund Manual di Luar Website (Tanpa Tambah Saldo Dompet)') }}</option>
                            <option value="refund" {{ in_array(old('status', $complaint->status), ['refund', 'refund_requested'], true) ? 'selected' : '' }}>{{ __('Proses Refund (Menunggu)') }}</option>
                            <option value="done" {{ old('status', $complaint->status) === 'done' ? 'selected' : '' }}>{{ __('Selesai (Tanpa Ganti Rugi Lain)') }}</option>
                            <option value="rejected" {{ old('status', $complaint->status) === 'rejected' ? 'selected' : '' }}>{{ __('Tolak Klaim (Rejected)') }}</option>
                        </select>
                    </div>

                    {{-- Optional cancel order toggle for single-item orders --}}
                    @if($complaint->order && !$complaint->order->isMultiSeller() && $complaint->order->items->count() <= 1)
                    <div id="cancel-order-option-block" class="mb-3 d-none p-2.5 rounded-3 border" style="background: var(--surface-container, var(--bs-tertiary-bg));">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="cancel_order" name="cancel_order" value="1">
                            <label class="form-check-label small fw-semibold" for="cancel_order">
                                {{ __('Sekaligus tandai pesanan ini sebagai Dibatalkan') }}
                            </label>
                        </div>
                    </div>
                    @endif

                    {{-- Rejected Reason block --}}
                    <div id="rejected-reason-block" class="mb-3 d-none">
                        <label for="rejected_reason" class="form-label text-muted small fw-bold text-danger">{{ __('Alasan Penolakan') }}</label>
                        <textarea class="form-control" name="rejected_reason" id="rejected_reason" rows="4" placeholder="{{ __('Jelaskan alasan penolakan klaim garansi...') }}">{{ old('rejected_reason', $complaint->rejected_reason) }}</textarea>
                        <div class="form-text">{{ __('Alasan ini akan tampil di web panel pelanggan.') }}</div>
                    </div>

                    {{-- Done/Refund block --}}
                    <div id="refund-note-block" class="mb-3 d-none">
                        <label for="refund_note" class="form-label text-muted small fw-bold text-success">{{ __('Catatan Resolusi / Refund') }}</label>
                        <textarea class="form-control" name="refund_note" id="refund_note" rows="4" placeholder="{{ __('Tuliskan catatan penyelesaian (misal: dana dikembalikan)...') }}">{{ old('refund_note', $complaint->refund_note) }}</textarea>
                        <div class="form-text">{{ __('Catatan penyelesaian garansi akan diinformasikan ke pelanggan.') }}</div>
                    </div>
                    
                    {{-- Replacement block --}}
                    <div id="replacement-block" class="mb-3 d-none">
                        @if(isset($orderTargetUnits) && $orderTargetUnits->count() > 0)
                        <div class="mb-3">
                            <label for="problem_stock_id" class="form-label text-muted small fw-bold">{{ __('Unit Akun Rusak yang Ditarik ke Karantina (Opsional)') }}</label>
                            <select name="problem_stock_id" id="problem_stock_id" class="form-select form-select-sm">
                                <option value="">{{ __('-- Jangan tarik unit lama (hanya kirim tambahan) --') }}</option>
                                @foreach($orderTargetUnits as $u)
                                    <option value="{{ $u->id }}" {{ (string) old('problem_stock_id', $orderTargetUnits->count() === 1 ? $u->id : '') === (string) $u->id ? 'selected' : '' }}>
                                        Unit #{{ $u->id }} — {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $u->raw_text), 48) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('Unit rusak yang dipilih akan otomatis dipindah ke status karantina (Verifikasi).') }}</div>
                        </div>
                        @endif

                        @if($availableStockCount > 0)
                            <div class="mb-2">
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="replacement_mode" id="mode_stock" value="stock" {{ old('replacement_mode', 'stock') === 'stock' ? 'checked' : '' }}>
                                    <label class="btn btn-sm btn-outline-success" for="mode_stock">{{ __('Stok Gudang (:count)', ['count' => $availableStockCount]) }}</label>

                                    <input type="radio" class="btn-check" name="replacement_mode" id="mode_manual" value="manual" {{ old('replacement_mode') === 'manual' ? 'checked' : '' }}>
                                    <label class="btn btn-sm btn-outline-secondary" for="mode_manual">{{ __('Input Manual') }}</label>
                                </div>
                            </div>

                            <div id="replacement-stock-pane">
                                @if(($stockSource ?? '') === 'warehouse_fallback')
                                    <div class="alert alert-info small py-2 mb-2">
                                        <i class="fas fa-info-circle me-1"></i>
                                        {{ __('Stok khusus pemilik produk kosong; menampilkan stok Ready lain yang tersedia di gudang untuk produk ini.') }}
                                    </div>
                                @endif
                                <label for="replacement_stock_id" class="form-label text-muted small fw-bold">{{ __('Pilih Unit Stok Pengganti') }}</label>
                                <select name="replacement_stock_id" id="replacement_stock_id" class="form-select form-select-sm mb-2">
                                    @foreach($availableStocks as $s)
                                        @php
                                            $ownerLabel = $s->seller ? ($s->seller->display_name ?? $s->seller->full_name ?? 'Seller #' . $s->seller_id) : __('Gudang Admin');
                                        @endphp
                                        <option value="{{ $s->id }}" data-raw="{{ $s->raw_text }}" {{ (string) old('replacement_stock_id', $randomStock?->id) === (string) $s->id ? 'selected' : '' }}>
                                            #{{ $s->id }} [{{ $ownerLabel }}] — {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $s->raw_text), 40) }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="alert alert-success small mb-2">
                                    <strong>{{ __('Preview Akun Terpilih:') }}</strong><br>
                                    <code id="selected-stock-preview" style="white-space: pre-wrap; word-break: break-all;">{{ $randomStock?->raw_text }}</code>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="confirm_random" name="confirm_random" value="1">
                                    <label class="form-check-label text-muted small" for="confirm_random">
                                        {{ __('Saya mengonfirmasi detail akun di atas valid dan setuju mengirimkannya ke pelanggan.') }}
                                    </label>
                                </div>
                                <div class="form-text text-danger d-none" id="confirm-error">{{ __('Harap centang konfirmasi untuk melanjutkan.') }}</div>
                            </div>

                            <div id="replacement-manual-pane" class="d-none">
                                <label for="replacement_data" class="form-label text-muted small fw-bold">{{ __('Input Manual Akun Pengganti') }}</label>
                                <textarea class="form-control" name="replacement_data" id="replacement_data" rows="4" placeholder="{{ __('Ketik email/password atau link akun pengganti...') }}">{{ old('replacement_data') }}</textarea>
                            </div>
                        @else
                            <input type="hidden" name="replacement_mode" value="manual">
                            <div class="alert alert-warning small mb-2">
                                <strong>{{ __('Stok Kosong!') }}</strong> {{ __('Tidak ada stok') }} <i>{{ __('Ready') }}</i> {{ __('di gudang untuk produk ini.') }}
                            </div>
                            <label for="replacement_data" class="form-label text-muted small fw-bold">{{ __('Input Manual Akun Pengganti') }}</label>
                            <textarea class="form-control" name="replacement_data" id="replacement_data" rows="4" placeholder="{{ __('Ketik email/password atau link akun pengganti...') }}">{{ old('replacement_data') }}</textarea>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-pill mt-3">
                        <i class="fas fa-save me-2"></i>{{ __('Simpan Resolusi') }}
                    </button>
                </form>
            </div>
        </div>

        {{-- Audit & Date Info --}}
        <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4 small">
                <h6 class="fw-bold mb-3">{{ __('Informasi Lain') }}</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">{{ __('Tanggal Dibuat') }}</span>
                    <span class="text-body">{{ $complaint->created_at ? $complaint->created_at->format('d M Y H:i') : '-' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">{{ __('Pembaruan Terakhir') }}</span>
                    <span class="text-body">{{ $complaint->updated_at ? $complaint->updated_at->format('d M Y H:i') : '-' }}</span>
                </div>
                @if($complaint->closed_at)
                <div class="d-flex justify-content-between">
                    <span class="text-muted">{{ __('Ditutup Pada') }}</span>
                    <span class="text-body">{{ $complaint->closed_at ? $complaint->closed_at->format('d M Y H:i') : '-' }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const select = document.getElementById('status-select');
        const rejectedBlock = document.getElementById('rejected-reason-block');
        const refundBlock = document.getElementById('refund-note-block');
        const replacementBlock = document.getElementById('replacement-block');
        const cancelOrderBlock = document.getElementById('cancel-order-option-block');

        const rejectedInput = document.getElementById('rejected_reason');
        const refundInput = document.getElementById('refund_note');
        const replacementInput = document.getElementById('replacement_data');
        const confirmRandom = document.getElementById('confirm_random');
        const confirmError = document.getElementById('confirm-error');
        const modeStockRadio = document.getElementById('mode_stock');
        const modeManualRadio = document.getElementById('mode_manual');
        const stockPane = document.getElementById('replacement-stock-pane');
        const manualPane = document.getElementById('replacement-manual-pane');
        const stockSelect = document.getElementById('replacement_stock_id');
        const stockPreview = document.getElementById('selected-stock-preview');

        function syncReplacementMode() {
            const isReplacement = select.value === 'replacement';
            if (!isReplacement) {
                if (replacementInput) replacementInput.removeAttribute('required');
                if (confirmRandom) confirmRandom.removeAttribute('required');
                return;
            }
            if (modeStockRadio && modeManualRadio) {
                const useManual = modeManualRadio.checked;
                if (stockPane) stockPane.classList.toggle('d-none', useManual);
                if (manualPane) manualPane.classList.toggle('d-none', !useManual);
                if (stockSelect) stockSelect.disabled = useManual;
                if (replacementInput) {
                    if (useManual) replacementInput.setAttribute('required', 'true');
                    else replacementInput.removeAttribute('required');
                }
                if (confirmRandom) {
                    if (!useManual) confirmRandom.setAttribute('required', 'true');
                    else confirmRandom.removeAttribute('required');
                }
            } else if (replacementInput) {
                replacementInput.setAttribute('required', 'true');
            }
        }

        function toggleBlocks() {
            const val = select.value;

            rejectedBlock.classList.add('d-none');
            refundBlock.classList.add('d-none');
            replacementBlock.classList.add('d-none');
            if (cancelOrderBlock) cancelOrderBlock.classList.add('d-none');

            rejectedInput.removeAttribute('required');
            refundInput.removeAttribute('required');
            if (replacementInput) replacementInput.removeAttribute('required');
            if (confirmRandom) confirmRandom.removeAttribute('required');
            if (confirmError) confirmError.classList.add('d-none');

            if (val === 'rejected') {
                rejectedBlock.classList.remove('d-none');
                rejectedInput.setAttribute('required', 'true');
            } else if (val === 'done' || val === 'refund' || val === 'refund_external') {
                refundBlock.classList.remove('d-none');
                refundInput.setAttribute('required', 'true');
                if (val === 'refund_external' && cancelOrderBlock) {
                    cancelOrderBlock.classList.remove('d-none');
                }
            } else if (val === 'refund_wallet') {
                refundBlock.classList.remove('d-none');
                if (cancelOrderBlock) cancelOrderBlock.classList.remove('d-none');
            } else if (val === 'replacement') {
                replacementBlock.classList.remove('d-none');
                syncReplacementMode();
            }
        }

        if (stockSelect && stockPreview) {
            stockSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                stockPreview.textContent = opt ? (opt.getAttribute('data-raw') || '') : '';
            });
        }
        if (modeStockRadio) modeStockRadio.addEventListener('change', syncReplacementMode);
        if (modeManualRadio) modeManualRadio.addEventListener('change', syncReplacementMode);
        if (confirmRandom) {
            confirmRandom.addEventListener('change', function() {
                if (this.checked && confirmError) confirmError.classList.add('d-none');
            });
        }

        select.addEventListener('change', toggleBlocks);
        toggleBlocks();
    });
</script>
@endpush
@endsection
