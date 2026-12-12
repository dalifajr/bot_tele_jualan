@extends('layouts.app')

@section('title', __('Pusat Notifikasi'))

@section('content')
<div class="container py-4" style="max-width: 860px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1 fw-bold d-flex align-items-center gap-2" style="color: var(--on-surface);">
                <span class="m3-notif-icon is-primary" style="width: 38px; height: 38px;">
                    <i class="fas fa-bell"></i>
                </span>
                <span>{{ __('Pusat Notifikasi') }}</span>
            </h4>
            <p class="small mb-0" style="color: var(--on-surface-variant);">{{ __('Semua pemberitahuan pesanan, chat, keamanan, dan aktivitas VPN Anda') }}</p>
        </div>
        @php $pageUnreadCount = Auth::user()->unreadNotifications->count(); @endphp
        <button id="btnMarkAllNotifsPage" data-m3-mark-all-btn onclick="markAllNotificationsRead()" class="btn btn-outline-primary rounded-pill px-3.5 fw-semibold btn-sm d-inline-flex align-items-center gap-1.5 {{ $pageUnreadCount > 0 ? '' : 'd-none' }}">
            <i class="fas fa-check-double"></i>
            <span>{{ __('Tandai Semua Dibaca') }}</span>
        </button>
    </div>

    <div class="p-2.5 p-md-3 rounded-4 border" style="background: var(--surface-container-low); border-color: var(--outline-variant) !important;" data-m3-island="notifications-page-list">
        @if($notifications->isNotEmpty())
            <div class="m3-notif-list-stack">
                @foreach($notifications as $notification)
                    @include('partials.m3-notif-card', ['notification' => $notification, 'context' => 'page'])
                @endforeach
            </div>
        @else
            <div class="m3-notif-empty py-5">
                <div class="m3-notif-icon is-primary mb-2.5" style="width: 48px; height: 48px; font-size: 1.2rem;">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <div class="fw-bold mb-1" style="color: var(--on-surface); font-size: 0.96rem;">{{ __('Belum ada notifikasi') }}</div>
                <p class="small mb-0" style="color: var(--on-surface-variant);">{{ __('Anda belum menerima pemberitahuan apa pun.') }}</p>
            </div>
        @endif

        @if($notifications->hasPages())
        <div class="pt-3 mt-3 border-top d-flex justify-content-center" style="border-color: var(--outline-variant) !important;">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection
