@extends('layouts.app')

@section('title', __('Semua Notifikasi Sistem'))
@section('page_subtitle', __('Notifikasi'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ __('Pusat Notifikasi') }}</h4>
        <p class="text-muted mb-0">{{ __('Daftar semua notifikasi sistem yang memerlukan tindakan Anda.') }}</p>
    </div>
</div>

<div class="row">
    {{-- Akun Siap Diverifikasi --}}
    @if($readyToVerify->count() > 0)
    <div class="col-12 mb-4">
        <div class="card border" style="border-radius: 16px;">
            <div class="card-header bg-transparent border-0 pt-4 pb-2">
                <h5 class="fw-bold text-primary mb-0"><i class="fas fa-clipboard-check me-2"></i>{{ __('Akun Siap Diverifikasi') }} ({{ $readyToVerify->count() }})</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    @foreach($readyToVerify as $stock)
                    <a href="{{ route('admin.stock.index', ['status' => 'saved_for_verification', 'search' => $stock->id]) }}" class="list-group-item list-group-item-action m3-tonal-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 border mb-2">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="mb-1 fw-bold text-body text-truncate">Stock ID #{{ $stock->id }} - {{ $stock->product->name ?? 'Unknown' }}</h6>
                            <small class="text-muted">{{ __('Siap sejak') }} {{ \Carbon\Carbon::parse($stock->available_at ?? $stock->created_at->addHours(\App\Models\BotSetting::where('key', 'github_pack.save_hours')->value('value') ?? 80))->diffForHumans() }}</small>
                        </div>
                        <span class="btn btn-sm btn-primary rounded-pill px-3 flex-shrink-0">{{ __('Verifikasi') }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Pesanan Pending --}}
    @if($pendingOrders->count() > 0)
    <div class="col-12 mb-4">
        <div class="card border" style="border-radius: 16px;">
            <div class="card-header bg-transparent border-0 pt-4 pb-2">
                <h5 class="fw-bold text-warning mb-0"><i class="fas fa-shopping-cart me-2"></i>{{ __('Pesanan Pending') }} ({{ $pendingOrders->count() }})</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    @foreach($pendingOrders as $order)
                    <a href="{{ route('admin.orders.index', ['search' => $order->order_ref]) }}" class="list-group-item list-group-item-action m3-tonal-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 border mb-2">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="mb-1 fw-bold text-body text-truncate">{{ $order->order_ref }} - Rp {{ number_format($order->total_price, 0, ',', '.') }}</h6>
                            <small class="text-muted">{{ __('Dari') }} {{ $order->customer->full_name ?? $order->customer->username ?? 'Unknown' }} &bull; {{ $order->created_at->diffForHumans() }}</small>
                        </div>
                        <span class="btn btn-sm btn-warning rounded-pill px-3 text-dark flex-shrink-0">{{ __('Proses') }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Percobaan Login --}}
    @if($pendingLogins->count() > 0)
    <div class="col-12 mb-4">
        <div class="card border" style="border-radius: 16px;">
            <div class="card-header bg-transparent border-0 pt-4 pb-2">
                <h5 class="fw-bold text-info mb-0"><i class="fas fa-sign-in-alt me-2"></i>{{ __('Percobaan Login Web') }} ({{ $pendingLogins->count() }})</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    @foreach($pendingLogins as $login)
                    <a href="{{ route('admin.logins.index') }}" class="list-group-item list-group-item-action m3-tonal-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 border mb-2">
                        <div class="min-w-0 flex-grow-1">
                            <h6 class="mb-1 fw-bold text-body text-truncate">{{ __('Pengguna ID:') }} {{ $login->telegram_id }}</h6>
                            <small class="text-muted">IP: {{ $login->ip_address }} &bull; {{ $login->created_at->diffForHumans() }}</small>
                        </div>
                        <span class="btn btn-sm btn-info rounded-pill px-3 text-white flex-shrink-0">{{ __('Konfirmasi') }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($readyToVerify->isEmpty() && $pendingOrders->isEmpty() && $pendingLogins->isEmpty())
    <div class="col-12 text-center py-5">
        <i class="fas fa-check-circle text-success mb-3" style="font-size: 4rem;"></i>
        <h4 class="fw-bold">{{ __('Semua Bersih!') }}</h4>
        <p class="text-muted">{{ __('Tidak ada notifikasi sistem baru yang memerlukan tindakan saat ini.') }}</p>
    </div>
    @endif
</div>
@endsection
