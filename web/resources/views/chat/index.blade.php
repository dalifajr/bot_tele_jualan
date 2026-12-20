@extends('layouts.app')

@section('title', __('Pusat Chat'))
@section('page_subtitle', __('Pesan'))

@push('styles')
<style>
    @media (max-width: 767.98px) {
        /* Pepetkan container fluid di mobile ke header toko dan tepi layar */
        .main-content > .container-fluid.position-relative.px-4,
        .main-content > .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
            min-height: auto !important;
        }

        .main-background {
            display: none !important;
        }

        html,
        body {
            height: 100% !important;
            overflow: hidden !important;
            overscroll-behavior: none !important;
        }

        body {
            padding-bottom: calc(66px + env(safe-area-inset-bottom, 0px)) !important;
        }

        .chat-viewport-card {
            position: fixed !important;
            top: var(--total-header-height, 56px) !important;
            left: 0 !important;
            right: 0 !important;
            bottom: calc(66px + env(safe-area-inset-bottom, 0px)) !important;
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            z-index: 20 !important;
            border-radius: 0 !important;
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            width: 100% !important;
        }

        .chat-viewport-card.is-keyboard-open {
            bottom: var(--chat-kb-bottom, 0px) !important;
        }

        .chat-contacts-header,
        .chat-box-header {
            border-top: none !important;
            padding: 10px 14px !important;
        }

        .chat-contacts-header h5 {
            font-size: 1.05rem !important;
        }

        #chatHistory {
            padding: 12px 12px !important;
        }

        .chat-form-footer {
            padding: 8px 10px !important;
            border-bottom: none !important;
        }

        .chat-form-footer form {
            margin-bottom: 0 !important;
        }

        .chat-form-footer input#messageInput {
            height: 42px !important;
            font-size: 0.88rem !important;
            padding-left: 1rem !important;
            padding-right: 1rem !important;
        }

        .chat-form-footer button#sendBtn,
        .chat-form-footer button#attachBtn {
            width: 42px !important;
            height: 42px !important;
            min-width: 42px !important;
        }

        .chat-bubble {
            max-width: 80% !important;
        }
    }

    /* Lock flex columns so header & footer never scroll off-screen */
    .chat-viewport-card > .row,
    .chat-col-pane {
        min-height: 0 !important;
        overflow: hidden !important;
    }

    .chat-box-header,
    .chat-contacts-header,
    .chat-form-footer {
        flex-shrink: 0 !important;
    }

    #chatHistory {
        flex: 1 1 0 !important;
        min-height: 0 !important;
        -webkit-overflow-scrolling: touch;
        overflow-x: hidden;
    }

    /* Flat M3 Expressive Chat Surfaces (Light & Dark Safe) */
    .chat-box-header,
    .chat-form-footer {
        background-color: var(--surface-container-low, var(--bs-body-bg)) !important;
        border-color: var(--outline-variant, var(--bs-border-color)) !important;
    }

    .chat-thread-surface {
        background-color: var(--surface-bg, var(--bs-tertiary-bg)) !important;
    }

    .chat-msg-row {
        position: relative;
        display: flex;
        align-items: flex-end;
        gap: 8px;
        margin-bottom: 0.85rem;
        border-radius: 16px;
        padding: 2px 4px;
        transition: transform 180ms cubic-bezier(0.2, 0, 0, 1), background-color 260ms ease;
        touch-action: pan-y;
    }

    .chat-msg-row.is-swiping {
        transition: none !important;
    }

    .chat-msg-row.is-mine {
        justify-content: flex-end;
    }

    .chat-msg-row.is-other {
        justify-content: flex-start;
    }

    .chat-swipe-hint {
        position: absolute;
        right: -36px;
        top: 50%;
        width: 32px;
        height: 32px;
        border-radius: 999px;
        background: var(--primary-container, rgba(101, 85, 143, 0.2));
        color: var(--on-primary-container, var(--primary));
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        pointer-events: none;
        opacity: 0;
        transform: translateY(-50%) scale(0.5);
        transition: opacity 120ms ease, transform 120ms ease;
    }

    .chat-swipe-hint.is-latched {
        background: var(--primary);
        color: var(--on-primary, #ffffff);
    }

    .chat-bubble {
        max-width: 72%;
        padding: 10px 14px;
        border-radius: 18px;
        position: relative;
        word-break: break-word;
    }

    .chat-bubble-mine {
        background-color: var(--primary);
        color: var(--on-primary, #ffffff);
        border-bottom-right-radius: 5px;
    }

    .chat-bubble-other {
        background-color: var(--surface-container-lowest, #ffffff);
        color: var(--on-surface, var(--bs-body-color));
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        border-bottom-left-radius: 5px;
    }

    [data-bs-theme="dark"] .chat-bubble-other {
        background-color: var(--surface-container-high, #2b2930);
        border-color: var(--outline-variant, #49454f);
        color: var(--on-surface, #e6e0e9);
    }

    .chat-bubble-meta-mine {
        color: var(--on-primary, #ffffff);
        color: color-mix(in srgb, var(--on-primary, #ffffff) 76%, transparent);
        font-size: 0.69rem;
    }

    .chat-tick-read {
        color: #a7f3d0;
    }

    [data-bs-theme="dark"] .chat-tick-read {
        color: #0f766e;
    }

    .chat-tick-sent {
        color: var(--on-primary, #ffffff);
        color: color-mix(in srgb, var(--on-primary, #ffffff) 58%, transparent);
    }

    .chat-bubble-meta-other {
        color: var(--on-surface-variant, var(--bs-secondary-color));
        font-size: 0.69rem;
    }

    /* Subtle Reply Trigger Button beside each bubble (36px touch-friendly target on mobile) */
    .chat-reply-trigger {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 999px;
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-low, rgba(127, 127, 127, 0.08));
        color: var(--on-surface-variant, var(--bs-secondary-color));
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        cursor: pointer;
        opacity: 0.85;
        transition: opacity 150ms ease, background-color 150ms ease, color 150ms ease, transform 120ms ease;
    }

    @media (max-width: 767.98px) {
        /* Smartphone already supports swipe-to-reply, so hide inline reply button for a cleaner chat canvas */
        .chat-reply-trigger {
            display: none !important;
        }
        .chat-bubble {
            max-width: 84%;
        }
    }

    @media (hover: hover) and (min-width: 768px) {
        .chat-reply-trigger {
            opacity: 0;
            border-color: transparent;
            background: transparent;
        }
        .chat-msg-row:hover .chat-reply-trigger,
        .chat-msg-row:focus-within .chat-reply-trigger {
            opacity: 0.9;
        }
    }

    .chat-reply-trigger:hover {
        opacity: 1 !important;
        background-color: var(--surface-container-high, rgba(127, 127, 127, 0.14));
        color: var(--primary-ink, var(--primary));
    }

    .chat-reply-trigger:active {
        transform: scale(0.9);
    }

    /* Quoted Reply Box inside Bubble */
    .chat-reply-quote {
        display: block;
        width: 100%;
        text-align: left;
        border: none;
        border-left: 3px solid currentColor;
        border-radius: 10px;
        padding: 6px 10px;
        margin-bottom: 8px;
        cursor: pointer;
        transition: filter 150ms ease, transform 120ms ease;
    }

    .chat-reply-quote:active {
        transform: scale(0.985);
    }

    .chat-bubble-mine .chat-reply-quote {
        background: rgba(255, 255, 255, 0.15);
        background: color-mix(in srgb, var(--on-primary, #ffffff) 14%, transparent);
        border-left-color: color-mix(in srgb, var(--on-primary, #ffffff) 82%, transparent);
        color: var(--on-primary, #ffffff);
    }

    .chat-bubble-other .chat-reply-quote {
        background: var(--surface-container-low, rgba(0, 0, 0, 0.04));
        border-left-color: var(--primary-ink, var(--primary));
        color: var(--on-surface, var(--bs-body-color));
    }

    [data-bs-theme="dark"] .chat-bubble-other .chat-reply-quote {
        background: rgba(255, 255, 255, 0.06);
    }

    .chat-reply-quote-sender {
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1.2;
        margin-bottom: 2px;
    }

    .chat-bubble-other .chat-reply-quote-sender {
        color: var(--primary-ink, var(--primary));
    }

    .chat-reply-quote-text {
        font-size: 0.76rem;
        opacity: 0.86;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.3;
    }

    /* Product Mention Card inside Bubble */
    .chat-product-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 12px;
        margin-bottom: 8px;
        text-decoration: none !important;
        transition: transform 140ms ease, background-color 150ms ease;
    }

    .chat-product-card:hover {
        transform: translateY(-1px);
    }

    .chat-bubble-mine .chat-product-card {
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        color: var(--on-primary, #ffffff);
    }

    .chat-bubble-other .chat-product-card {
        background: var(--surface-container-low, var(--bs-tertiary-bg));
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        color: var(--on-surface, var(--bs-body-color));
    }

    [data-bs-theme="dark"] .chat-bubble-other .chat-product-card {
        background: rgba(255, 255, 255, 0.06);
    }

    .chat-product-thumb {
        width: 46px;
        height: 46px;
        min-width: 46px;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(127, 127, 127, 0.16);
    }

    .chat-product-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .chat-product-price {
        font-size: 0.78rem;
        font-weight: 700;
    }

    .chat-bubble-other .chat-product-price {
        color: var(--primary-ink, var(--primary));
    }

    /* Composer Context Stack (Product Mention & Reply Bar) */
    .chat-composer-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 14px;
        background: var(--surface-container, var(--bs-tertiary-bg));
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        margin-bottom: 8px;
    }

    html:not([data-motion="reduced"]) .chat-composer-bar {
        animation: m3ComposerSlideUp 180ms cubic-bezier(0.05, 0.7, 0.1, 1) both;
    }

    .chat-composer-reply {
        border-left: 3.5px solid var(--primary-ink, var(--primary));
    }

    .chat-quick-chip {
        border: 1px solid var(--outline-variant, var(--bs-border-color));
        background: var(--surface-container-lowest, var(--bs-body-bg));
        color: var(--on-surface, var(--bs-body-color));
        font-size: 0.74rem;
        font-weight: 500;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 140ms ease, border-color 140ms ease, transform 120ms ease;
    }

    .chat-quick-chip:hover {
        border-color: var(--primary-ink, var(--primary));
        color: var(--primary-ink, var(--primary));
    }

    .chat-quick-chip:active {
        transform: scale(0.96);
    }

    /* Jump-to-Original Highlight Pulse */
    @keyframes m3ChatHighlightPulse {
        0% {
            background-color: rgba(var(--primary-rgb, 101, 85, 143), 0.28);
        }
        65% {
            background-color: rgba(var(--primary-rgb, 101, 85, 143), 0.14);
        }
        100% {
            background-color: transparent;
        }
    }

    .chat-msg-highlight {
        animation: m3ChatHighlightPulse 1.25s cubic-bezier(0.2, 0, 0, 1) both;
    }

    @keyframes m3ComposerSlideUp {
        from {
            opacity: 0;
            transform: translate3d(0, 6px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }
</style>
@endpush

@section('content')
<div class="card border chat-viewport-card" id="chatViewportCard" style="border-radius: 16px; overflow: hidden; height: calc(100vh - 180px); min-height: 500px;">
    <div class="row g-0 h-100">
        {{-- Left Contacts List --}}
        <div id="chatContactsPane" class="col-md-4 border-end d-flex flex-column h-100 chat-col-pane {{ $selectedContact ? 'd-none d-md-flex' : '' }}" style="background-color: var(--surface-container-low, var(--bs-body-bg));">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between chat-contacts-header">
                <h5 class="fw-bold mb-0 text-body"><i class="fas fa-comments text-primary me-2"></i>{{ __('Obrolan Saya') }}</h5>
                @if(in_array(Auth::user()->role, ['admin', 'seller']))
                    <button class="btn btn-sm btn-primary rounded-pill px-3" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#startChatModal">
                        <i class="fas fa-plus me-1"></i>{{ __('Mulai Chat') }}
                    </button>
                @endif
            </div>
            
            <div id="chatContactListScroll" class="overflow-y-auto flex-grow-1 p-3 d-flex flex-column gap-2" style="overscroll-behavior: contain;">
                @forelse($contacts as $contact)
                    @php
                        $isActive = $selectedContact && $selectedContact->id === $contact->id;
                        $cName = $contact->full_name ?? $contact->username;
                        $cRoleLabel = $contact->role === 'admin' ? 'Administrator' : ($contact->role === 'seller' ? 'Seller' : 'Customer');
                        $cAvatarUrl = $contact->avatar ? \Illuminate\Support\Facades\Storage::url($contact->avatar) : '';
                        $cInitial = strtoupper(substr((string) $cName, 0, 1));
                        $cOnline = $contact->isOnline();
                    @endphp
                    @if($contact->unread_count > 0 && !$isActive)
                        {{-- UNREAD STYLE (M3 Expressive Squircle Pill) --}}
                        <a href="{{ route('chat.index', ['contact_id' => $contact->id]) }}"
                           class="d-flex align-items-center gap-3 p-3 text-decoration-none chat-contact-link no-loader is-unread-contact"
                           data-contact-id="{{ $contact->id }}"
                           data-contact-name="{{ $cName }}"
                           data-contact-role="{{ $cRoleLabel }}"
                           data-contact-avatar="{{ $cAvatarUrl }}"
                           data-contact-initial="{{ $cInitial }}"
                           data-contact-online="{{ $cOnline ? '1' : '0' }}"
                           data-contact-last-active="{{ $contact->last_active_label }}"
                           style="border-radius: var(--radius-lg, 16px); background: var(--primary-container, #eaddff); color: var(--on-primary-container, #21005d); transition: background-color 0.15s ease;">
                            <div class="position-relative">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold small overflow-hidden" style="width: 44px; height: 44px; min-width: 44px; background: var(--primary); color: var(--on-primary);">
                                    @if($cAvatarUrl)
                                        <img src="{{ $cAvatarUrl }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        {{ $cInitial }}
                                    @endif
                                </div>
                                @if($cOnline)
                                    <span class="position-absolute bottom-0 end-0 bg-success border border-white border-2 rounded-circle" style="width: 12px; height: 12px;" title="{{ __('Online') }}"></span>
                                @endif
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small chat-contact-title" style="color: var(--on-primary-container);">{{ Str::limit($cName, 16) }}</span>
                                    <span class="badge bg-danger ms-2 chat-unread-pill" style="font-size: 0.65rem;">{{ __('BARU') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="fw-semibold text-truncate d-inline-block w-75 chat-contact-preview" style="color: var(--on-primary-container); opacity: 0.88;">{{ $contact->last_message ?: __('Kirim pesan pertama Anda...') }}</small>
                                    @if($contact->last_message_time)
                                        <span class="chat-contact-time" style="font-size: 0.7rem; color: var(--on-primary-container); opacity: 0.75;">{{ $contact->last_message_time->format('H:i') }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @else
                        {{-- NORMAL / ACTIVE STYLE (M3 Expressive Squircle Pill Highlight) --}}
                        <a href="{{ route('chat.index', ['contact_id' => $contact->id]) }}"
                           class="d-flex align-items-center gap-3 p-3 text-decoration-none chat-contact-link no-loader {{ $isActive ? 'active-chat-item' : 'text-body' }}"
                           data-contact-id="{{ $contact->id }}"
                           data-contact-name="{{ $cName }}"
                           data-contact-role="{{ $cRoleLabel }}"
                           data-contact-avatar="{{ $cAvatarUrl }}"
                           data-contact-initial="{{ $cInitial }}"
                           data-contact-online="{{ $cOnline ? '1' : '0' }}"
                           data-contact-last-active="{{ $contact->last_active_label }}"
                           style="border-radius: var(--radius-lg, 16px); transition: background-color 0.15s ease;">
                            <div class="position-relative">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold small overflow-hidden" style="width: 44px; height: 44px; min-width: 44px; background: var(--primary); color: var(--on-primary);">
                                    @if($cAvatarUrl)
                                        <img src="{{ $cAvatarUrl }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        {{ $cInitial }}
                                    @endif
                                </div>
                                @if($cOnline)
                                    <span class="position-absolute bottom-0 end-0 bg-success border border-white border-2 rounded-circle" style="width: 12px; height: 12px;" title="{{ __('Online') }}"></span>
                                @endif
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small text-body chat-contact-title">{{ Str::limit($cName, 16) }}</span>
                                    @if($contact->last_message_time)
                                        <span class="text-muted chat-contact-time" style="font-size: 0.7rem;">{{ $contact->last_message_time->format('H:i') }}</span>
                                    @endif
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-secondary text-truncate d-inline-block w-100 chat-contact-preview">{{ $contact->last_message ?: __('Kirim pesan pertama Anda...') }}</small>
                                </div>
                            </div>
                        </a>
                    @endif
                @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-comment-slash fs-2 mb-2"></i>
                        <p class="small mb-0">{{ __('Belum ada riwayat pesan.') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right Chat Box --}}
        <div id="chatThreadPane" class="col-md-8 d-flex flex-column h-100 chat-col-pane chat-thread-surface {{ !$selectedContact ? 'd-none d-md-flex' : '' }}">
            <div id="chatActiveThread" class="d-flex flex-column h-100 {{ $selectedContact ? '' : 'd-none' }}">
                {{-- Chat Box Header --}}
                <div class="p-3 border-bottom d-flex align-items-center gap-3 chat-box-header">
                    <a href="{{ route('chat.index', ['view' => 'list']) }}" class="btn btn-light d-md-none rounded-circle d-flex align-items-center justify-content-center p-0 chat-back-list-btn no-loader" style="width: 40px; height: 40px; min-width: 40px;" aria-label="{{ __('Kembali') }}">
                        <i class="fas fa-arrow-left text-body"></i>
                    </a>
                    <div class="position-relative">
                        <div id="headerContactAvatar" class="rounded-circle d-flex align-items-center justify-content-center fw-bold small overflow-hidden" style="width: 40px; height: 40px; min-width: 40px; background: var(--primary); color: var(--on-primary);">
                            @if($selectedContact && $selectedContact->avatar)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedContact->avatar) }}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            @elseif($selectedContact)
                                {{ strtoupper(substr($selectedContact->full_name ?? $selectedContact->username, 0, 1)) }}
                            @endif
                        </div>
                        <span id="headerOnlineDot" class="position-absolute bottom-0 end-0 bg-success border border-white border-2 rounded-circle {{ ($selectedContact && $selectedContact->isOnline()) ? '' : 'd-none' }}" style="width: 11px; height: 11px;"></span>
                    </div>
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-0 text-body text-truncate">
                            <span id="headerContactName">{{ $selectedContact ? ($selectedContact->full_name ?? $selectedContact->username) : '' }}</span>
                            <span id="headerContactRole" class="text-muted fw-normal ms-1" style="font-size: 0.82rem;">
                                @if($selectedContact)
                                    {{ $selectedContact->role === 'admin' ? 'Administrator' : ($selectedContact->role === 'seller' ? 'Seller' : 'Customer') }}
                                @endif
                            </span>
                        </h6>
                        <small id="headerStatusText" class="small {{ ($selectedContact && $selectedContact->isOnline()) ? 'text-success fw-bold' : 'text-muted' }}">
                            @if($selectedContact)
                                {{ $selectedContact->isOnline() ? 'Online' : $selectedContact->last_active_label }}
                            @endif
                        </small>
                    </div>
                </div>

                {{-- Message History Display Area --}}
                <div class="flex-grow-1 p-3 p-md-4 overflow-y-auto" id="chatHistory" style="height: 0; overscroll-behavior: contain;">
                    <div class="text-center text-muted small my-3">
                        <i class="fas fa-lock me-1"></i> {{ __('Pesan terenkripsi secara aman') }}
                    </div>
                    <div id="messageBubbleContainer">
                        {{-- Filled dynamically via Javascript --}}
                    </div>
                </div>

                {{-- Chat Form & Context Composer --}}
                <div class="p-3 border-top position-relative chat-form-footer">
                    <div id="uploadProgressContainer" class="progress position-absolute top-0 start-0 w-100 d-none" style="height: 4px; border-radius: 0;">
                        <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%;"></div>
                    </div>

                    {{-- Composer Context Bars: Mentioned Product + Reply Preview + Attachment Preview --}}
                    <div id="composerContextStack">
                        {{-- Mentioned Product Card (Auto-loaded when opened from Product Detail page) --}}
                        <div id="productMentionComposer" class="{{ isset($mentionedProduct) && $mentionedProduct ? '' : 'd-none' }}">
                            <div class="chat-composer-bar">
                                <div class="chat-product-thumb">
                                    @if(isset($mentionedProduct) && $mentionedProduct && $mentionedProduct->image_url)
                                        <img id="mentionedProductImg" src="{{ $mentionedProduct->image_url }}" alt="{{ $mentionedProduct->name }}">
                                    @else
                                        <img id="mentionedProductImg" src="" alt="" class="d-none">
                                        <i id="mentionedProductFallbackIcon" class="fas fa-box-open text-primary"></i>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.04em;">
                                        <i class="fas fa-tag text-primary me-1"></i>{{ __('Menanyakan Produk') }}
                                    </div>
                                    <div id="mentionedProductName" class="fw-bold text-body text-truncate" style="font-size: 0.84rem;">
                                        {{ isset($mentionedProduct) && $mentionedProduct ? $mentionedProduct->name : '' }}
                                    </div>
                                    <div id="mentionedProductPrice" class="fw-bold text-primary m3-tabular-nums" style="font-size: 0.78rem;">
                                        {{ isset($mentionedProduct) && $mentionedProduct ? $mentionedProduct->formatted_price : '' }}
                                    </div>
                                </div>
                                <button type="button" class="btn-close flex-shrink-0" style="font-size: 0.7rem;" aria-label="{{ __('Hapus mention produk') }}" onclick="clearMentionedProduct()"></button>
                            </div>
                            <div id="productQuickPrompts" class="d-flex flex-nowrap gap-1.5 mb-2 m3-scroll-pills">
                                <button type="button" class="chat-quick-chip" data-prompt="{{ __('Halo, apakah produk ini masih tersedia?') }}">
                                    {{ __('Masih tersedia?') }}
                                </button>
                                <button type="button" class="chat-quick-chip" data-prompt="{{ __('Halo, bisa dibantu info detail produk ini?') }}">
                                    {{ __('Tanya detail produk') }}
                                </button>
                                <button type="button" class="chat-quick-chip" data-prompt="{{ __('Halo, apakah pengiriman produk ini otomatis?') }}">
                                    {{ __('Pengiriman otomatis?') }}
                                </button>
                            </div>
                        </div>

                        {{-- Reply-to-Message Preview Bar --}}
                        <div id="replyPreviewComposer" class="chat-composer-bar chat-composer-reply d-none">
                            <i class="fas fa-reply text-primary flex-shrink-0" style="font-size: 0.85rem;"></i>
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-bold text-primary text-truncate" style="font-size: 0.74rem;">
                                    {{ __('Membalas') }} <span id="replyPreviewSender"></span>
                                </div>
                                <div id="replyPreviewSnippet" class="text-secondary text-truncate" style="font-size: 0.78rem;"></div>
                            </div>
                            <button type="button" class="btn-close flex-shrink-0" style="font-size: 0.7rem;" aria-label="{{ __('Batal balas pesan') }}" onclick="clearReplyTarget()"></button>
                        </div>

                        {{-- Attachment Preview Chip --}}
                        <div id="filePreviewContainer" class="d-none mb-2">
                            <div class="d-inline-flex align-items-center border rounded-pill px-3 py-1" style="background: var(--surface-container);">
                                <i class="fas fa-file-alt text-muted me-2"></i>
                                <span id="filePreviewName" class="small text-body text-truncate" style="max-width: 180px;"></span>
                                <button type="button" class="btn-close ms-2" style="font-size: 0.6rem;" aria-label="{{ __('Hapus lampiran') }}" onclick="clearAttachment()"></button>
                            </div>
                        </div>
                    </div>

                    <form id="chatForm" class="d-flex gap-2 align-items-center no-loader">
                        @csrf
                        <input type="hidden" name="receiver_id" id="receiver_id" value="{{ $selectedContact ? $selectedContact->id : '' }}">
                        <input type="hidden" name="product_id" id="mentionedProductId" value="{{ isset($mentionedProduct) && $mentionedProduct ? $mentionedProduct->id : '' }}">
                        <input type="hidden" name="reply_to_message_id" id="replyToMessageId" value="">
                        
                        <input type="file" name="attachment" id="attachmentInput" class="d-none" accept="image/*,video/*">
                        <button type="button" id="attachBtn" class="btn btn-light rounded-circle border text-muted d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; min-width: 46px;" aria-label="{{ __('Lampirkan file') }}" onclick="document.getElementById('attachmentInput').click()">
                            <i class="fas fa-paperclip"></i>
                        </button>

                        <input type="text" name="message" id="messageInput" class="form-control rounded-pill px-4 border" placeholder="{{ __('Tulis pesan Anda disini...') }}" autocomplete="off" style="height: 46px;">
                        
                        <button type="submit" id="sendBtn" class="btn btn-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; min-width: 46px;" aria-label="{{ __('Kirim pesan') }}">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div id="chatEmptyState" class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-muted {{ $selectedContact ? 'd-none' : '' }}">
                <i class="far fa-comments fs-1 mb-3 opacity-50"></i>
                <h6 class="fw-bold text-body">{{ __('Pilih Obrolan') }}</h6>
                <p class="small text-muted mb-0">{{ __('Pilih salah satu kontak di sebelah kiri untuk mulai mengobrol.') }}</p>
            </div>
        </div>
    </div>
</div>

@endsection

@push('modals')
@if(in_array(Auth::user()->role, ['admin', 'seller']))
<!-- Start Chat Modal -->
<div class="modal fade" id="startChatModal" tabindex="-1" aria-labelledby="startChatModalLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable m3-sheet-modal">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="m3-sheet-handle d-md-none"></div>
            <div class="modal-header border-bottom p-3">
                <h6 class="modal-title fw-bold text-body" id="startChatModalLabel">{{ __('Mulai Obrolan Baru') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
            </div>
            <div class="modal-body p-3">
                <div class="input-group mb-3 border rounded-pill overflow-hidden" style="height: 42px; background: var(--surface-container-low);">
                    <span class="input-group-text border-0 bg-transparent text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" id="userSearchInput" class="form-control border-0 bg-transparent" placeholder="{{ __('Cari nama atau username...') }}" style="font-size: 0.9rem;">
                </div>
                <div id="userSearchResults" class="list-group list-group-flush overflow-y-auto" style="max-height: 300px; min-height: 100px;">
                    <div class="text-center text-muted py-4 small">
                        {{ __('Memuat daftar kontak...') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endpush

@push('scripts')
@php
    $initialMentionedProductPayload = isset($mentionedProduct) && $mentionedProduct ? [
        'id' => $mentionedProduct->id,
        'name' => $mentionedProduct->name,
        'formatted_price' => $mentionedProduct->formatted_price,
        'image_url' => $mentionedProduct->image_url,
        'url' => route('catalog.show', $mentionedProduct->id),
        'is_deleted' => false,
    ] : null;
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chatViewportCard = document.getElementById('chatViewportCard');
        const mobileBottomWrapper = document.getElementById('mobileBottomWrapper');
        const chatContactsPane = document.getElementById('chatContactsPane');
        const chatThreadPane = document.getElementById('chatThreadPane');
        const chatActiveThread = document.getElementById('chatActiveThread');
        const chatEmptyState = document.getElementById('chatEmptyState');
        const chatHistory = document.getElementById('chatHistory');
        const container = document.getElementById('messageBubbleContainer');

        // Keep mobile chat card strictly pinned between top navbar and soft keyboard / bottom nav
        const syncMobileChatViewport = () => {
            if (!chatViewportCard) return;
            if (window.innerWidth >= 768) {
                chatViewportCard.classList.remove('is-keyboard-open');
                chatViewportCard.style.removeProperty('--chat-kb-bottom');
                chatViewportCard.style.top = '';
                if (mobileBottomWrapper) {
                    mobileBottomWrapper.style.visibility = '';
                    mobileBottomWrapper.style.pointerEvents = '';
                }
                return;
            }

            // Prevent Android Chrome document scroll from pushing chat header behind fixed navbar
            if (window.scrollY !== 0) {
                window.scrollTo(0, 0);
            }

            if (window.visualViewport) {
                const vv = window.visualViewport;
                const kbInset = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
                const isKeyboardOpen = kbInset > 90;

                if (vv.offsetTop > 1) {
                    chatViewportCard.style.top = `calc(var(--total-header-height, 56px) + ${Math.round(vv.offsetTop)}px)`;
                } else {
                    chatViewportCard.style.top = '';
                }

                if (isKeyboardOpen) {
                    chatViewportCard.classList.add('is-keyboard-open');
                    chatViewportCard.style.setProperty('--chat-kb-bottom', kbInset + 'px');
                    if (mobileBottomWrapper) {
                        mobileBottomWrapper.style.visibility = 'hidden';
                        mobileBottomWrapper.style.pointerEvents = 'none';
                    }
                } else {
                    chatViewportCard.classList.remove('is-keyboard-open');
                    chatViewportCard.style.removeProperty('--chat-kb-bottom');
                    if (mobileBottomWrapper) {
                        mobileBottomWrapper.style.visibility = '';
                        mobileBottomWrapper.style.pointerEvents = '';
                    }
                }
            }
        };

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncMobileChatViewport);
            window.visualViewport.addEventListener('scroll', syncMobileChatViewport);
        }
        window.addEventListener('resize', syncMobileChatViewport);
        window.addEventListener('scroll', () => {
            if (window.innerWidth < 768 && window.scrollY !== 0) {
                window.scrollTo(0, 0);
            }
        }, { passive: true });
        window.addEventListener('pagehide', () => {
            if (mobileBottomWrapper) {
                mobileBottomWrapper.style.visibility = '';
                mobileBottomWrapper.style.pointerEvents = '';
            }
        });
        syncMobileChatViewport();
        const chatForm = document.getElementById('chatForm');
        const messageInput = document.getElementById('messageInput');
        const attachmentInput = document.getElementById('attachmentInput');
        const filePreviewContainer = document.getElementById('filePreviewContainer');
        const filePreviewName = document.getElementById('filePreviewName');
        const uploadProgressContainer = document.getElementById('uploadProgressContainer');
        const uploadProgressBar = document.getElementById('uploadProgressBar');
        const sendBtn = document.getElementById('sendBtn');
        const receiverIdInput = document.getElementById('receiver_id');
        let activeContactId = @json($selectedContact ? (string) $selectedContact->id : '');
        let activeFetchSeq = 0;

        // Product mention & Reply composer elements
        const productMentionComposer = document.getElementById('productMentionComposer');
        const mentionedProductIdInput = document.getElementById('mentionedProductId');
        const replyPreviewComposer = document.getElementById('replyPreviewComposer');
        const replyToMessageIdInput = document.getElementById('replyToMessageId');
        const replyPreviewSender = document.getElementById('replyPreviewSender');
        const replyPreviewSnippet = document.getElementById('replyPreviewSnippet');

        const labelYou = @json(__('Anda'));
        const labelReplyBtn = @json(__('Balas pesan ini'));
        const labelProductDeleted = @json(__('Produk tidak lagi tersedia'));
        const labelPhoto = @json(__('📷 Foto'));
        const labelVideo = @json(__('🎬 Video'));

        let activeMentionedProduct = @json($initialMentionedProductPayload);
        let activeReplyTarget = null;
        let messagesById = new Map();
        let lastRenderSignature = '';
        let lastMessageCount = 0;

        // Prefill message if provided in URL
        const urlParams = new URLSearchParams(window.location.search);
        const prefill = urlParams.get('prefill');
        if (prefill && messageInput) {
            messageInput.value = prefill;
            if (sendBtn) sendBtn.disabled = false;
        }

        // Remove product_id from URL cleanly so browser reload won't re-attach already handled product draft
        const stripProductQueryFromUrl = () => {
            try {
                const url = new URL(window.location.href);
                if (url.searchParams.has('product_id')) {
                    url.searchParams.delete('product_id');
                    window.history.replaceState({}, '', url.pathname + (url.search ? url.search : '') + url.hash);
                }
            } catch (e) {}
        };

        window.clearAttachment = function() {
            attachmentInput.value = '';
            filePreviewContainer.classList.add('d-none');
            filePreviewName.textContent = '';
        };

        window.clearMentionedProduct = function() {
            activeMentionedProduct = null;
            if (mentionedProductIdInput) mentionedProductIdInput.value = '';
            if (productMentionComposer) productMentionComposer.classList.add('d-none');
            stripProductQueryFromUrl();
        };

        window.clearReplyTarget = function() {
            activeReplyTarget = null;
            if (replyToMessageIdInput) replyToMessageIdInput.value = '';
            if (replyPreviewComposer) replyPreviewComposer.classList.add('d-none');
            if (replyPreviewSender) replyPreviewSender.textContent = '';
            if (replyPreviewSnippet) replyPreviewSnippet.textContent = '';
        };

        const buildClientSnippet = (msg) => {
            if (!msg) return '';
            const txt = (msg.message || '').trim();
            if (txt) return txt.length > 120 ? txt.slice(0, 120) + '…' : txt;
            if (msg.product && msg.product.name) return '📦 ' + msg.product.name;
            if (msg.attachment_path) return msg.attachment_type === 'video' ? labelVideo : labelPhoto;
            return '';
        };

        const setReplyTarget = (msgId) => {
            const msg = messagesById.get(String(msgId));
            if (!msg) return;

            activeReplyTarget = {
                id: msg.id,
                sender_name: msg.is_mine ? labelYou : (msg.sender_name || 'User'),
                is_mine: !!msg.is_mine,
                snippet: buildClientSnippet(msg),
            };

            if (replyToMessageIdInput) replyToMessageIdInput.value = String(msg.id);
            if (replyPreviewSender) replyPreviewSender.textContent = activeReplyTarget.sender_name;
            if (replyPreviewSnippet) replyPreviewSnippet.textContent = activeReplyTarget.snippet || '...';
            if (replyPreviewComposer) {
                replyPreviewComposer.classList.remove('d-none');
            }
            if (messageInput) {
                messageInput.focus();
            }
        };

        const jumpToMessage = (targetId) => {
            const row = document.getElementById('chat-msg-' + targetId);
            if (!row) return;
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            row.classList.remove('chat-msg-highlight');
            void row.offsetWidth;
            row.classList.add('chat-msg-highlight');
            setTimeout(() => row.classList.remove('chat-msg-highlight'), 1300);
        };

        // Quick-prompt chip click handler
        document.querySelectorAll('#productQuickPrompts .chat-quick-chip').forEach(chip => {
            chip.addEventListener('click', function() {
                const promptText = this.getAttribute('data-prompt') || '';
                if (messageInput && promptText) {
                    messageInput.value = promptText;
                    messageInput.focus();
                }
            });
        });

        // Escape key cancels active reply (or product mention if no reply active)
        if (messageInput) {
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (activeReplyTarget) {
                        clearReplyTarget();
                    } else if (activeMentionedProduct) {
                        clearMentionedProduct();
                    }
                }
            });
            messageInput.addEventListener('focus', function() {
                setTimeout(scrollToBottom, 300);
            });
        }

        attachmentInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const maxSize = 100 * 1024 * 1024; // 100MB
                if (file.size > maxSize) {
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('File Terlalu Besar') }}',
                        text: '{{ __('Ukuran maksimal file adalah 100MB.') }}'
                    });
                    clearAttachment();
                    return;
                }
                filePreviewName.textContent = file.name;
                filePreviewContainer.classList.remove('d-none');
            }
        });

        const scrollToBottom = () => {
            chatHistory.scrollTop = chatHistory.scrollHeight;
        };

        const renderAttachment = (path, type) => {
            if (!path) return '';
            const safePath = escapeHtml(path);
            if (type === 'video') {
                return `<div class="mb-2"><video src="${safePath}" controls class="w-100 rounded-3" style="max-height: 250px; background: #000;"></video></div>`;
            }
            return `<div class="mb-2"><a href="${safePath}" target="_blank" rel="noopener"><img src="${safePath}" class="w-100 rounded-3" style="max-height: 250px; object-fit: cover;"></a></div>`;
        };

        const renderProductCard = (product) => {
            if (!product) return '';
            const thumb = product.image_url
                ? `<img src="${escapeHtml(product.image_url)}" alt="${escapeHtml(product.name)}">`
                : `<i class="fas fa-box-open" style="font-size: 1.05rem;"></i>`;
            const priceLine = product.is_deleted
                ? `<span class="opacity-75" style="font-size: 0.72rem;">${escapeHtml(labelProductDeleted)}</span>`
                : `<div class="chat-product-price m3-tabular-nums">${escapeHtml(product.formatted_price || '')}</div>`;
            const inner = `
                <div class="chat-product-thumb">${thumb}</div>
                <div class="min-w-0 flex-grow-1">
                    <div class="fw-bold text-truncate" style="font-size: 0.82rem;">${escapeHtml(product.name || '')}</div>
                    ${priceLine}
                </div>
                ${product.url ? '<i class="fas fa-arrow-up-right-from-square opacity-75 flex-shrink-0" style="font-size: 0.72rem;"></i>' : ''}
            `;
            if (product.url) {
                return `<a href="${escapeHtml(product.url)}" class="chat-product-card">${inner}</a>`;
            }
            return `<div class="chat-product-card">${inner}</div>`;
        };

        const renderReplyQuote = (replyTo) => {
            if (!replyTo) return '';
            const senderLabel = replyTo.is_mine ? labelYou : (replyTo.sender_name || 'User');
            return `
                <button type="button" class="chat-reply-quote" data-jump-msg-id="${escapeHtml(replyTo.id)}">
                    <div class="chat-reply-quote-sender text-truncate">${escapeHtml(senderLabel)}</div>
                    <div class="chat-reply-quote-text">${escapeHtml(replyTo.snippet || '...')}</div>
                </button>
            `;
        };

        const buildBubbleRowHtml = (msg, isOptimistic = false) => {
            const replyHtml = renderReplyQuote(msg.reply_to);
            const productHtml = renderProductCard(msg.product);
            const attachmentHtml = msg.optimistic_attachment || renderAttachment(msg.attachment_path, msg.attachment_type);
            const rawMessage = (msg.message || '').trim();
            const messageHtml = rawMessage
                ? `<p class="mb-1 text-break" style="font-size: 0.92rem; white-space: pre-wrap;">${escapeHtml(rawMessage)}</p>`
                : '';

            const replyBtn = isOptimistic
                ? ''
                : `<button type="button" class="chat-reply-trigger" data-reply-msg-id="${escapeHtml(msg.id)}" title="${escapeHtml(labelReplyBtn)}" aria-label="${escapeHtml(labelReplyBtn)}"><i class="fas fa-reply"></i></button>`;

            if (msg.is_mine) {
                const statusIcon = isOptimistic
                    ? `<i class="fas fa-clock"></i>`
                    : `<i class="fas fa-check-double ${msg.is_read ? 'chat-tick-read' : 'chat-tick-sent'}" style="font-size: 0.78rem;"></i>`;
                return `
                    <div class="chat-msg-row is-mine" id="${isOptimistic ? '' : 'chat-msg-' + escapeHtml(msg.id)}" data-msg-id="${isOptimistic ? '' : escapeHtml(msg.id)}">
                        ${replyBtn}
                        <div class="chat-bubble chat-bubble-mine" style="${isOptimistic ? 'opacity: 0.72;' : ''}">
                            ${replyHtml}
                            ${productHtml}
                            ${attachmentHtml}
                            ${messageHtml}
                            <div class="chat-bubble-meta-mine mt-1 d-flex justify-content-end align-items-center gap-1">
                                <span>${escapeHtml(msg.time || '')}</span>
                                ${statusIcon}
                            </div>
                        </div>
                        ${isOptimistic ? '' : '<span class="chat-swipe-hint" aria-hidden="true"><i class="fas fa-reply"></i></span>'}
                    </div>
                `;
            }

            return `
                <div class="chat-msg-row is-other" id="chat-msg-${escapeHtml(msg.id)}" data-msg-id="${escapeHtml(msg.id)}">
                    <div class="chat-bubble chat-bubble-other">
                        ${replyHtml}
                        ${productHtml}
                        ${attachmentHtml}
                        ${messageHtml}
                        <div class="chat-bubble-meta-other mt-1">${escapeHtml(msg.time || '')}</div>
                    </div>
                    ${replyBtn}
                    <span class="chat-swipe-hint" aria-hidden="true"><i class="fas fa-reply"></i></span>
                </div>
            `;
        };

        // Render message bubbles (smart diff: skips DOM thrashing when unchanged)
        const renderMessages = (messages, forceRender = false) => {
            const signature = messages.map(m => `${m.id}:${m.is_read ? 1 : 0}`).join('|');
            if (!forceRender && signature === lastRenderSignature) {
                return false;
            }
            lastRenderSignature = signature;

            messagesById = new Map();
            let html = '';
            messages.forEach(msg => {
                messagesById.set(String(msg.id), msg);
                html += buildBubbleRowHtml(msg, false);
            });
            container.innerHTML = html;
            return true;
        };

        // Delegated click: Reply button & Jump-to-Original reply quote
        container.addEventListener('click', function(e) {
            const replyTrigger = e.target.closest('.chat-reply-trigger');
            if (replyTrigger) {
                const msgId = replyTrigger.getAttribute('data-reply-msg-id');
                if (msgId) setReplyTarget(msgId);
                return;
            }

            const quoteBtn = e.target.closest('.chat-reply-quote');
            if (quoteBtn) {
                const targetId = quoteBtn.getAttribute('data-jump-msg-id');
                if (targetId) jumpToMessage(targetId);
            }
        });

        // Mobile Touch Swipe-to-Reply (Telegram-style Swipe-LEFT on ALL messages, plus safe Swipe-RIGHT away from Android edge on incoming)
        let swipeRow = null;
        let swipeHint = null;
        let swipeStartX = 0;
        let swipeStartY = 0;
        let swipePull = 0;
        let swipeLatched = false;
        let swipeCancelled = false;

        container.addEventListener('touchstart', function(e) {
            if (e.touches.length !== 1) return;
            const row = e.target.closest('.chat-msg-row[data-msg-id]');
            if (!row || !row.getAttribute('data-msg-id')) return;
            swipeRow = row;
            swipeHint = row.querySelector('.chat-swipe-hint');
            swipeStartX = e.touches[0].clientX;
            swipeStartY = e.touches[0].clientY;
            swipePull = 0;
            swipeLatched = false;
            swipeCancelled = false;
        }, { passive: true });

        container.addEventListener('touchmove', function(e) {
            if (!swipeRow || swipeCancelled || e.touches.length !== 1) return;
            const dx = e.touches[0].clientX - swipeStartX;
            const dy = e.touches[0].clientY - swipeStartY;

            if (Math.abs(dy) > Math.abs(dx) && Math.abs(dy) > 10) {
                swipeCancelled = true;
                swipeRow.classList.remove('is-swiping');
                swipeRow.style.transform = '';
                if (swipeHint) {
                    swipeHint.style.opacity = '0';
                    swipeHint.classList.remove('is-latched');
                }
                return;
            }

            const isOther = swipeRow.classList.contains('is-other');
            let pull = 0;
            let visualOffset = 0;

            if (dx < -10) {
                // Swipe LEFT works on ALL bubbles (never triggers Android Back gesture)
                pull = Math.min(Math.abs(dx), 64);
                visualOffset = -(pull * 0.72);
            } else if (dx > 10 && isOther && swipeStartX > 44) {
                // Safe swipe RIGHT on incoming bubble away from screen left edge
                pull = Math.min(dx, 64);
                visualOffset = pull * 0.62;
            }

            if (pull > 0) {
                swipePull = pull;
                swipeRow.classList.add('is-swiping');
                swipeRow.style.transform = `translate3d(${visualOffset}px, 0, 0)`;

                const progress = Math.min(1, pull / 44);
                if (swipeHint) {
                    swipeHint.style.opacity = String(progress);
                    swipeHint.style.transform = `translateY(-50%) scale(${0.55 + progress * 0.45})`;
                    swipeHint.classList.toggle('is-latched', pull >= 44);
                }

                if (pull >= 44 && !swipeLatched) {
                    swipeLatched = true;
                    if (navigator.vibrate) {
                        try { navigator.vibrate(10); } catch (err) {}
                    }
                } else if (pull < 44 && swipeLatched) {
                    swipeLatched = false;
                }
            }
        }, { passive: true });

        const finishSwipeReply = () => {
            if (!swipeRow) return;
            const row = swipeRow;
            const hint = swipeHint;
            const triggered = !swipeCancelled && swipePull >= 44;
            const msgId = row.getAttribute('data-msg-id');

            row.classList.remove('is-swiping');
            row.style.transform = '';
            if (hint) {
                hint.style.opacity = '0';
                hint.style.transform = 'translateY(-50%) scale(0.5)';
                hint.classList.remove('is-latched');
            }

            swipeRow = null;
            swipeHint = null;
            swipePull = 0;
            swipeLatched = false;
            swipeCancelled = false;

            if (triggered && msgId) {
                setReplyTarget(msgId);
            }
        };

        container.addEventListener('touchend', finishSwipeReply, { passive: true });
        container.addEventListener('touchcancel', finishSwipeReply, { passive: true });

        const updateHeaderFromContact = (c) => {
            if (!c) return;
            const avatarEl = document.getElementById('headerContactAvatar');
            const nameEl = document.getElementById('headerContactName');
            const roleEl = document.getElementById('headerContactRole');
            const dotEl = document.getElementById('headerOnlineDot');
            const statusEl = document.getElementById('headerStatusText');

            if (avatarEl) {
                if (c.avatar_url) {
                    avatarEl.innerHTML = `<img src="${escapeHtml(c.avatar_url)}" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">`;
                } else {
                    avatarEl.textContent = c.initial || (c.name ? String(c.name).charAt(0).toUpperCase() : '?');
                }
            }
            if (nameEl && c.name) nameEl.textContent = c.name;
            if (roleEl && c.role_label !== undefined) roleEl.textContent = c.role_label;
            if (dotEl && statusEl) {
                if (c.is_online) {
                    dotEl.classList.remove('d-none');
                    statusEl.textContent = 'Online';
                    statusEl.classList.add('text-success', 'fw-bold');
                    statusEl.classList.remove('text-muted');
                } else {
                    dotEl.classList.add('d-none');
                    statusEl.textContent = c.last_active_label || 'Offline';
                    statusEl.classList.remove('text-success', 'fw-bold');
                    statusEl.classList.add('text-muted');
                }
            }
        };

        const syncContactListHighlight = (targetId) => {
            const idStr = String(targetId || '');
            document.querySelectorAll('.chat-contact-link').forEach((link) => {
                const isTarget = link.getAttribute('data-contact-id') === idStr;
                if (isTarget) {
                    link.classList.add('active-chat-item');
                    link.classList.remove('text-body', 'is-unread-contact');
                    link.style.background = '';
                    link.style.color = '';
                    const pill = link.querySelector('.chat-unread-pill');
                    if (pill) pill.remove();
                    const titleEl = link.querySelector('.chat-contact-title');
                    if (titleEl) { titleEl.style.color = ''; titleEl.classList.add('text-body'); }
                    const previewEl = link.querySelector('.chat-contact-preview');
                    if (previewEl) { previewEl.style.color = ''; previewEl.style.opacity = ''; previewEl.classList.remove('fw-semibold'); previewEl.classList.add('text-secondary'); }
                } else {
                    link.classList.remove('active-chat-item');
                    if (!link.classList.contains('is-unread-contact')) {
                        link.classList.add('text-body');
                    }
                }
            });
        };

        const showChatListMobile = (opts = {}) => {
            const pushState = opts.pushState !== false;
            activeContactId = '';
            if (receiverIdInput) receiverIdInput.value = '';
            if (chatContactsPane) {
                chatContactsPane.classList.remove('d-none', 'd-md-flex');
            }
            if (chatThreadPane) {
                chatThreadPane.classList.add('d-none', 'd-md-flex');
            }
            if (chatActiveThread) chatActiveThread.classList.add('d-none');
            if (chatEmptyState) chatEmptyState.classList.remove('d-none');
            syncContactListHighlight('');

            if (pushState) {
                try {
                    window.history.pushState({ chatContactId: '' }, '', '/chat?view=list');
                } catch (e) {}
            }
        };

        const switchChatContact = (contactId, meta = null, opts = {}) => {
            const nextId = String(contactId || '').trim();
            if (!nextId) {
                showChatListMobile(opts);
                return;
            }
            const pushState = opts.pushState !== false;
            const isChanged = activeContactId !== nextId;
            activeContactId = nextId;
            if (receiverIdInput) receiverIdInput.value = nextId;

            if (chatContactsPane) {
                chatContactsPane.classList.add('d-none', 'd-md-flex');
            }
            if (chatThreadPane) {
                chatThreadPane.classList.remove('d-none', 'd-md-flex');
            }
            if (chatActiveThread) chatActiveThread.classList.remove('d-none');
            if (chatEmptyState) chatEmptyState.classList.add('d-none');

            syncContactListHighlight(nextId);

            if (meta) {
                updateHeaderFromContact(meta);
            } else {
                const existingLink = document.querySelector(`.chat-contact-link[data-contact-id="${CSS.escape(nextId)}"]`);
                if (existingLink) {
                    updateHeaderFromContact({
                        id: nextId,
                        name: existingLink.getAttribute('data-contact-name') || '',
                        role_label: existingLink.getAttribute('data-contact-role') || '',
                        avatar_url: existingLink.getAttribute('data-contact-avatar') || '',
                        initial: existingLink.getAttribute('data-contact-initial') || '',
                        is_online: existingLink.getAttribute('data-contact-online') === '1',
                        last_active_label: existingLink.getAttribute('data-contact-last-active') || 'Offline',
                    });
                }
            }

            if (isChanged) {
                clearReplyTarget();
                clearAttachment();
                if (activeMentionedProduct && opts.keepMentionedProduct !== true) {
                    clearMentionedProduct();
                }
                lastRenderSignature = '';
                lastMessageCount = 0;
                messagesById = new Map();
                container.innerHTML = `<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary" role="status"></div></div>`;
            }

            if (pushState) {
                try {
                    const targetUrl = '/chat?contact_id=' + encodeURIComponent(nextId);
                    if (window.location.pathname + window.location.search !== targetUrl) {
                        window.history.pushState({ chatContactId: nextId }, '', targetUrl);
                    }
                } catch (e) {}
            }

            loadMessages(true, true);
        };

        window.switchChatContact = switchChatContact;
        window.showChatListMobile = showChatListMobile;

        // Delegated zero-reload contact & mobile back button clicks
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;

            const backBtn = e.target && typeof e.target.closest === 'function' ? e.target.closest('.chat-back-list-btn') : null;
            if (backBtn) {
                e.preventDefault();
                showChatListMobile({ pushState: true });
                return;
            }

            const contactLink = e.target && typeof e.target.closest === 'function' ? e.target.closest('.chat-contact-link') : null;
            if (contactLink) {
                const cid = contactLink.getAttribute('data-contact-id');
                if (!cid) return;
                e.preventDefault();
                switchChatContact(cid, {
                    id: cid,
                    name: contactLink.getAttribute('data-contact-name') || '',
                    role_label: contactLink.getAttribute('data-contact-role') || '',
                    avatar_url: contactLink.getAttribute('data-contact-avatar') || '',
                    initial: contactLink.getAttribute('data-contact-initial') || '',
                    is_online: contactLink.getAttribute('data-contact-online') === '1',
                    last_active_label: contactLink.getAttribute('data-contact-last-active') || 'Offline',
                }, { pushState: true });
            }
        });

        window.addEventListener('popstate', () => {
            if (window.location.pathname !== '/chat') return;
            const params = new URLSearchParams(window.location.search);
            const cid = params.get('contact_id') || '';
            if (cid) {
                switchChatContact(cid, null, { pushState: false });
            } else {
                showChatListMobile({ pushState: false });
            }
        });

        // Fetch messages via API (guarded with sequence counter against rapid contact switches)
        const loadMessages = (forceRender = false, refreshLiveBadges = false) => {
            if (!activeContactId) return;
            const targetContactId = activeContactId;
            const seq = ++activeFetchSeq;

            fetch(`/chat/messages/${encodeURIComponent(targetContactId)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(data => {
                    if (seq !== activeFetchSeq || targetContactId !== activeContactId) return;
                    if (data.success) {
                        const count = data.messages.length;
                        const wasNearBottom = (chatHistory.scrollHeight - chatHistory.scrollTop - chatHistory.clientHeight) < 120;
                        renderMessages(data.messages, forceRender);

                        if (data.contact) {
                            updateHeaderFromContact(data.contact);
                        } else {
                            updateHeaderFromContact({
                                is_online: Boolean(data.contact_online),
                                last_active_label: data.contact_last_active,
                            });
                        }

                        // Scroll down on initial load or when new messages arrive
                        if (lastMessageCount === 0 || (count > lastMessageCount && (wasNearBottom || forceRender))) {
                            scrollToBottom();
                        }
                        lastMessageCount = count;

                        if (refreshLiveBadges && window.M3TaskHub && typeof window.M3TaskHub.pollLivePulse === 'function') {
                            window.M3TaskHub.pollLivePulse(true);
                        }
                    }
                })
                .catch(err => console.error("Error loading chat messages:", err));
        };

        // Initial Load (if a contact is selected)
        if (activeContactId) {
            loadMessages(true, false);
        }

        // AJAX Polling (every 3 seconds — pauses when no active contact or hidden tab)
        setInterval(() => {
            if (activeContactId && !document.hidden) {
                loadMessages(false, false);
            }
        }, 3000);

        // Submit form via AJAX
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!activeContactId) return;
            const messageText = messageInput.value.trim();
            const file = attachmentInput.files[0];
            const productIdVal = mentionedProductIdInput ? mentionedProductIdInput.value.trim() : '';
            const replyToIdVal = replyToMessageIdInput ? replyToMessageIdInput.value.trim() : '';

            if (!messageText && !file && !productIdVal) return;

            const formData = new FormData();
            formData.append('receiver_id', activeContactId);
            if (messageText) formData.append('message', messageText);
            if (file) formData.append('attachment', file);
            if (productIdVal) formData.append('product_id', productIdVal);
            if (replyToIdVal) formData.append('reply_to_message_id', replyToIdVal);
            formData.append('_token', "{{ csrf_token() }}");

            // Optimistic UI
            const timeNow = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            let optimisticAttachment = '';
            if (file) {
                if (file.type.startsWith('video/')) {
                    optimisticAttachment = `<div class="mb-2"><div class="w-100 rounded-3 bg-dark d-flex align-items-center justify-content-center text-white-50" style="height: 150px;"><i class="fas fa-video fa-2x"></i></div></div>`;
                } else {
                    optimisticAttachment = `<div class="mb-2"><div class="w-100 rounded-3 bg-secondary d-flex align-items-center justify-content-center text-white-50" style="height: 150px;"><i class="fas fa-image fa-2x"></i></div></div>`;
                }
            }

            const optimisticMsg = {
                id: 'opt-' + Date.now(),
                message: messageText,
                optimistic_attachment: optimisticAttachment,
                product: activeMentionedProduct,
                reply_to: activeReplyTarget,
                is_mine: true,
                is_read: false,
                time: timeNow,
            };

            container.insertAdjacentHTML('beforeend', buildBubbleRowHtml(optimisticMsg, true));
            scrollToBottom();

            // Clear inputs & context bars immediately
            messageInput.value = '';
            clearAttachment();
            if (productIdVal) clearMentionedProduct();
            if (replyToIdVal) clearReplyTarget();
            sendBtn.disabled = true;

            const isLargeFile = file && file.size > (2 * 1024 * 1024); // > 2MB
            if (isLargeFile) {
                uploadProgressContainer.classList.remove('d-none');
                uploadProgressBar.style.width = '0%';
            }

            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/chat/send', true);
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.onprogress = function(event) {
                if (event.lengthComputable && isLargeFile) {
                    const percentComplete = Math.round((event.loaded / event.total) * 100);
                    uploadProgressBar.style.width = percentComplete + '%';
                }
            };

            xhr.onload = function() {
                sendBtn.disabled = false;
                if (isLargeFile) {
                    uploadProgressContainer.classList.add('d-none');
                    uploadProgressBar.style.width = '0%';
                }
                
                if (xhr.status >= 200 && xhr.status < 300) {
                    const data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        loadMessages(true);
                        return;
                    }
                }
                let errMsg = '{{ __('Silakan periksa koneksi internet Anda.') }}';
                try {
                    const parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) errMsg = parsed.message;
                } catch (err) {}
                handleSendError(errMsg);
            };

            xhr.onerror = function() {
                sendBtn.disabled = false;
                if (isLargeFile) uploadProgressContainer.classList.add('d-none');
                handleSendError('{{ __('Silakan periksa koneksi internet Anda.') }}');
            };

            xhr.send(formData);
        });

        function handleSendError(errorText) {
            Swal.fire({
                icon: 'error',
                title: '{{ __('Pesan Gagal Terkirim') }}',
                text: errorText || '{{ __('Silakan periksa koneksi internet Anda.') }}',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3200
            });
            // Reload to clear optimistic UI
            loadMessages(true);
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    });
</script>

@if(in_array(Auth::user()->role, ['admin', 'seller']))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const userSearchInput = document.getElementById('userSearchInput');
        const userSearchResults = document.getElementById('userSearchResults');
        let searchTimeout = null;

        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        const performSearch = (query) => {
            userSearchResults.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                </div>
            `;
            
            fetch(`/chat/search-users?q=${encodeURIComponent(query)}`)
                .then(res => {
                    if (!res.ok) {
                        return res.json().then(errData => {
                            throw new Error(errData.message || `HTTP error! status: ${res.status}`);
                        }).catch(() => {
                            throw new Error(`HTTP error! status: ${res.status}`);
                        });
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.success) {
                        if (data.users.length === 0) {
                            userSearchResults.innerHTML = `
                                <div class="text-center text-muted py-4 small">
                                    {{ __('Tidak ada pengguna ditemukan.') }}
                                </div>
                            `;
                            return;
                        }

                        let html = '';
                        data.users.forEach(u => {
                            const roleLbl = u.role === 'admin' ? 'Administrator' : (u.role === 'seller' ? 'Seller' : 'Customer');
                            const initial = u.name ? String(u.name).charAt(0).toUpperCase() : '?';
                            html += `
                                <a href="/chat?contact_id=${u.id}"
                                   class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2 border-0 rounded-3 mb-1 chat-modal-user-pick no-loader"
                                   data-contact-id="${u.id}"
                                   data-contact-name="${escapeHtml(u.name)}"
                                   data-contact-role="${escapeHtml(roleLbl)}"
                                   data-contact-initial="${escapeHtml(initial)}">
                                    <div>
                                        <div class="fw-bold small text-body">${escapeHtml(u.name)}</div>
                                        <div class="text-muted small">@${escapeHtml(u.username)}</div>
                                    </div>
                                    <span class="badge bg-secondary-subtle text-secondary small text-capitalize" style="font-size: 0.7rem;">${escapeHtml(u.role)}</span>
                                </a>
                            `;
                        });
                        userSearchResults.innerHTML = html;
                    } else {
                        throw new Error(data.message || '{{ __('Gagal memuat pengguna.') }}');
                    }
                })
                .catch(err => {
                    console.error("Error searching users:", err);
                    userSearchResults.innerHTML = `
                        <div class="text-center text-danger py-4 small fw-bold">
                            {{ __('Gagal memuat pengguna:') }} ${escapeHtml(err.message)}
                        </div>
                    `;
                });
        };

        userSearchInput.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(searchTimeout);

            if (query.length === 0) {
                performSearch('');
                return;
            }

            if (query.length < 2) {
                return;
            }

            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 300);
        });

        const startChatModal = document.getElementById('startChatModal');
        if (userSearchResults) {
            userSearchResults.addEventListener('click', function (ev) {
                const item = ev.target && typeof ev.target.closest === 'function' ? ev.target.closest('.chat-modal-user-pick') : null;
                if (!item || typeof window.switchChatContact !== 'function') return;
                ev.preventDefault();
                const cid = item.getAttribute('data-contact-id');
                if (startChatModal && window.bootstrap && window.bootstrap.Modal) {
                    const inst = window.bootstrap.Modal.getInstance(startChatModal);
                    if (inst) inst.hide();
                }
                window.switchChatContact(cid, {
                    id: cid,
                    name: item.getAttribute('data-contact-name') || '',
                    role_label: item.getAttribute('data-contact-role') || '',
                    initial: item.getAttribute('data-contact-initial') || '',
                    is_online: false,
                    last_active_label: '',
                }, { pushState: true });
            });
        }
        if (startChatModal) {
            startChatModal.addEventListener('shown.bs.modal', function () {
                userSearchInput.focus();
                performSearch('');
            });
            startChatModal.addEventListener('hidden.bs.modal', function () {
                userSearchInput.value = '';
                userSearchResults.innerHTML = `
                    <div class="text-center text-muted py-4 small">
                        {{ __('Memuat daftar kontak...') }}
                    </div>
                `;
            });
        }
    });
</script>
@endif
@endpush
