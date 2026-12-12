@extends('layouts.app')

@section('title', __('Kelola Komplain Pelanggan'))
@section('page_subtitle', __('Komplain'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mb-md-4">
    <div>
        <h1 class="m3-page-title mb-1 fs-5 fs-md-4 fw-bold text-body">{{ __('Kelola Komplain Pelanggan') }}</h1>
        <p class="text-secondary small mb-0">{{ __('Daftar keluhan dari pembeli produk digital Anda.') }}</p>
    </div>
    <form method="GET" action="{{ route('seller.complaints.index') }}" class="d-flex gap-2 align-items-center">
        @if(!empty($statusFilter))
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif
        <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control form-control-sm rounded-pill px-3" placeholder="{{ __('Cari ref / order / keluhan...') }}" style="max-width: 220px;">
        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3"><i class="fas fa-search"></i></button>
    </form>
</div>

@php
    $counts = $statusCounts ?? collect();
    $curStatus = $statusFilter ?? '';
    $tabs = [
        '' => ['label' => __('Semua'), 'count' => $counts->sum()],
        'new' => ['label' => __('Baru'), 'count' => (int) ($counts['new'] ?? 0)],
        'review' => ['label' => __('Ditinjau'), 'count' => (int) ($counts['review'] ?? 0)],
        'refund_requested' => ['label' => __('Proses Refund'), 'count' => (int) ($counts['refund_requested'] ?? 0)],
        'done' => ['label' => __('Selesai'), 'count' => (int) ($counts['done'] ?? 0)],
        'rejected' => ['label' => __('Ditolak'), 'count' => (int) ($counts['rejected'] ?? 0)],
    ];
@endphp
<div class="d-flex flex-wrap gap-1.5 mb-3">
    @foreach($tabs as $stKey => $tab)
        <a href="{{ route('seller.complaints.index', array_filter(['status' => $stKey, 'search' => $search ?? ''])) }}"
           class="btn btn-sm rounded-pill px-3 {{ $curStatus === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ $tab['label'] }} <span class="badge {{ $curStatus === $stKey ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }} rounded-pill ms-1">{{ $tab['count'] }}</span>
        </a>
    @endforeach
</div>

<div class="card border-0 shadow-sm overflow-hidden" data-m3-island="seller-complaints-table" style="border-radius: var(--radius-lg, 20px);">
    <div class="card-body p-0">
        @if($complaints->count() > 0)
        {{-- Desktop Table View --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small border-bottom">
                        <th class="px-4 py-3 border-0">{{ __('Ref') }}</th>
                        <th class="py-3 border-0">{{ __('Pelanggan') }}</th>
                        <th class="py-3 border-0">{{ __('No Pesanan & Produk') }}</th>
                        <th class="py-3 border-0">{{ __('Keluhan') }}</th>
                        <th class="py-3 border-0">{{ __('Status') }}</th>
                        <th class="py-3 border-0">{{ __('Tanggal') }}</th>
                        <th class="py-3 border-0 text-end px-4">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($complaints as $complaint)
                    @php
                        $cProd = $complaint->resolveTargetProduct();
                        $badge = match($complaint->status) {
                            'new' => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Baru')],
                            'review' => ['bg' => 'warning-subtle', 'text' => 'warning', 'label' => __('Ditinjau')],
                            'refund_requested' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Proses Refund')],
                            'done' => ['bg' => 'success-subtle', 'text' => 'success', 'label' => __('Selesai')],
                            'rejected' => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => __('Ditolak')],
                            default => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => ucfirst($complaint->status)],
                        };
                    @endphp
                    <tr>
                        <td class="px-4 fw-bold text-muted font-monospace small">{{ $complaint->complaint_ref }}</td>
                        <td class="fw-bold text-primary small">{{ $complaint->customer->full_name ?? $complaint->customer_username_snapshot ?? 'Unknown' }}</td>
                        <td class="small">
                            <div class="font-monospace">{{ $complaint->order_ref_snapshot }}</div>
                            @if($cProd)
                                <div class="text-muted" style="font-size: 0.74rem;">{{ Str::limit($cProd->name, 28) }}</div>
                            @endif
                        </td>
                        <td class="small text-body">{{ Str::limit($complaint->complaint_text, 30) }}</td>
                        <td>
                            <span class="badge bg-{{ $badge['bg'] }} text-{{ $badge['text'] }} rounded-pill px-3 py-1 fw-semibold">{{ $badge['label'] }}</span>
                        </td>
                        <td class="text-secondary small text-nowrap">{{ $complaint->created_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td class="text-end px-4">
                            <a href="{{ route('seller.complaints.show', $complaint->id) }}" class="btn btn-sm btn-tonal rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" title="{{ __('Lihat Detail & Resolusi') }}">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Collapsible Compact List --}}
        <div class="d-md-none p-2.5 m3-collapsible-list" id="sellerComplaintsAccordion">
            @foreach($complaints as $complaint)
            @php
                $badge = match($complaint->status) {
                    'new' => ['bg' => 'danger-subtle', 'text' => 'danger', 'label' => __('Baru')],
                    'review' => ['bg' => 'warning-subtle', 'text' => 'warning', 'label' => __('Ditinjau')],
                    'refund_requested' => ['bg' => 'info-subtle', 'text' => 'info', 'label' => __('Proses Refund')],
                    'done' => ['bg' => 'success-subtle', 'text' => 'success', 'label' => __('Selesai')],
                    'rejected' => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => __('Ditolak')],
                    default => ['bg' => 'secondary-subtle', 'text' => 'secondary', 'label' => ucfirst($complaint->status)],
                };
            @endphp
            <div class="m3-mobile-item-card m3-collapsible-card">
                <div class="m3-compact-row">
                    <button type="button"
                            class="m3-compact-trigger"
                            data-bs-toggle="collapse"
                            data-bs-target="#sellerComplaintCollapse-{{ $complaint->id }}"
                            aria-expanded="false"
                            aria-controls="sellerComplaintCollapse-{{ $complaint->id }}">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-body text-truncate" style="font-size: 0.84rem;">
                                <span class="font-monospace text-primary">{{ $complaint->complaint_ref }}</span> · {{ $complaint->customer->full_name ?? $complaint->customer_username_snapshot ?? 'Unknown' }}
                            </div>
                            <div class="text-secondary text-truncate" style="font-size: 0.72rem;">
                                <span class="font-monospace">{{ $complaint->order_ref_snapshot }}</span> · {{ $complaint->created_at?->format('d M, H:i') ?? '-' }}
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <span class="badge bg-{{ $badge['bg'] }} text-{{ $badge['text'] }} rounded-pill px-2 py-0.5" style="font-size: 0.66rem;">{{ $badge['label'] }}</span>
                            <i class="fas fa-chevron-down m3-compact-chevron"></i>
                        </div>
                    </button>
                </div>

                <div class="collapse" id="sellerComplaintCollapse-{{ $complaint->id }}" data-bs-parent="#sellerComplaintsAccordion">
                    <div class="m3-collapsible-body">
                        <p class="small text-secondary mb-2.5 lh-sm">{{ Str::limit($complaint->complaint_text, 120) }}</p>
                        <a href="{{ route('seller.complaints.show', $complaint->id) }}" class="btn btn-sm btn-tonal m3-compact-action-btn w-100">
                            <span>{{ __('Tanggapi') }}</span>
                            <i class="fas fa-arrow-right small"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="px-3 px-sm-4 py-3 border-top">
            {{ $complaints->links() }}
        </div>
        @else
        <div class="text-center py-5 px-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 56px; height: 56px; background: var(--surface-container); color: var(--on-surface-variant); font-size: 1.4rem;">
                <i class="fas fa-toolbox"></i>
            </span>
            <p class="text-muted mb-0 small">{{ __('Belum ada komplain pelanggan saat ini.') }}</p>
        </div>
        @endif
    </div>
</div>
@endsection
