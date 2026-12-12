@php
    $notifContext = $context ?? 'hub';
    $notifUrl = \App\Http\Controllers\NotificationController::resolveUrl($notification, Auth::user());
    $rawIcon = trim((string) ($notification->data['icon'] ?? 'fas fa-bell'));
    $notifType = strtolower((string) ($notification->data['type'] ?? ''));
    $notifTitleRaw = (string) ($notification->data['title'] ?? 'Notifikasi');
    $notifMsgRaw = (string) ($notification->data['message'] ?? '');

    // Determine semantic M3 tonal color consistently across orders, chat, security & VPN notifications
    $toneHaystack = strtolower($rawIcon . ' ' . $notifType . ' ' . $notifTitleRaw);
    if (preg_match('/danger|error|fail|gagal|ban|revok|tamper|blokir|tolak|reject/', $toneHaystack)) {
        $notifTone = 'is-error';
    } elseif (preg_match('/warning|suspend|expir|kadaluarsa|pause|lock|kunci|alert|perhatian/', $toneHaystack)) {
        $notifTone = 'is-warning';
    } elseif (preg_match('/success|check|dibuka|unsuspend|aktif|lunas|paid|selesai|disetujui|approv|terkirim|deliver/', $toneHaystack)) {
        $notifTone = 'is-success';
    } else {
        $notifTone = 'is-primary';
    }

    // Strip Bootstrap text-* color overrides so .m3-notif-icon tonal palette applies uniformly
    $cleanIcon = preg_replace('/\btext-(primary|secondary|success|danger|warning|info|dark|light|body|muted|white)(-\w+)?\b/', '', $rawIcon);
    $cleanIcon = trim(preg_replace('/\s+/', ' ', (string) $cleanIcon));
    if ($cleanIcon === '') {
        $cleanIcon = 'fas fa-bell';
    } elseif (!preg_match('/\b(fas|far|fab|fal|fad|fa-solid|fa-regular|fa-brands)\b/', $cleanIcon) && str_contains($cleanIcon, 'fa-')) {
        $cleanIcon = 'fas ' . $cleanIcon;
    }

    $isRead = !empty($notification->read_at);
    $notifLocalTime = \App\Support\SystemTimezone::toSystem($notification->created_at);
@endphp

<div class="m3-notif-card {{ $isRead ? 'is-read' : 'is-unread' }}"
     data-notif-item
     data-notif-id="{{ $notification->id }}"
     data-notif-context="{{ $notifContext }}">
    <a href="{{ $notifUrl }}"
       class="m3-notif-card-link"
       onclick="markSingleNotificationAsRead('{{ $notification->id }}')">
        <div class="m3-notif-icon {{ $notifTone }}">
            <i class="{{ $cleanIcon }}"></i>
        </div>
        <div class="m3-notif-body">
            <div class="m3-notif-top">
                <div class="m3-notif-title">{{ __($notifTitleRaw) }}</div>
                @if(!$isRead && $notifContext === 'page')
                    <span data-notif-unread-pill class="badge rounded-pill flex-shrink-0" style="background: var(--primary-container); color: var(--on-primary-container); font-size: 0.65rem; font-weight: 700; padding: 3px 8px;">
                        {{ __('Baru') }}
                    </span>
                @endif
            </div>
            @if($notifMsgRaw !== '')
                <div class="m3-notif-msg">{{ __($notifMsgRaw) }}</div>
            @endif

            @if($notifType === 'login_gagal' && !empty($notification->data['ip_address']))
                <div class="mt-2" onclick="event.stopPropagation(); event.preventDefault();">
                    <button type="button"
                            class="btn btn-sm btn-danger rounded-pill px-2.5 py-0.5 fw-semibold"
                            style="font-size: 0.7rem;"
                            onclick="blockLoginIpInPlace(event, @js($notification->data['ip_address']))">
                        <i class="fas fa-ban me-1"></i>{{ __('Bukan Saya (Blokir IP)') }}
                    </button>
                </div>
            @endif

            <div class="m3-notif-meta" title="{{ $notifLocalTime?->format('d M Y, H:i') }} {{ \App\Support\SystemTimezone::abbr() }}">
                <span>
                    <i class="far fa-clock me-1"></i>{{ $notifLocalTime?->diffForHumans() }}
                    @if($notifContext === 'page' && $notifLocalTime)
                        &bull; {{ $notifLocalTime->format('H:i') }} {{ \App\Support\SystemTimezone::abbr() }}
                    @endif
                </span>
            </div>
        </div>
    </a>

    @if(!$isRead)
        <button type="button"
                class="m3-notif-icon-btn"
                data-notif-mark-btn
                title="{{ __('Tandai dibaca') }}"
                aria-label="{{ __('Tandai dibaca') }}"
                onclick="markSingleNotificationInPlace(event, '{{ $notification->id }}')">
            <i class="fas fa-check"></i>
        </button>
    @endif
</div>
