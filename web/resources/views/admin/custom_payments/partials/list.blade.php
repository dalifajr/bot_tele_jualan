<div data-m3-island="custom-payments-list">
    <div class="cp-card p-3 p-md-4">
        {{-- Filter & Search Bar --}}
        <form method="GET" action="{{ route('admin.custom-payments.index') }}" class="cp-filter-form mb-3" data-cp-filter-form>
            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-2 gap-md-3 mb-3">
                {{-- Status Chips (Scrollable on Mobile) --}}
                <div class="category-scroll-container m-0 pb-1">
                    @php
                        $statusChips = [
                            'all' => ['label' => __('Semua'), 'icon' => 'fa-layer-group'],
                            'pending' => ['label' => __('Menunggu'), 'icon' => 'fa-clock'],
                            'paid' => ['label' => __('Lunas'), 'icon' => 'fa-check-circle'],
                            'expired' => ['label' => __('Kedaluwarsa'), 'icon' => 'fa-hourglass-end'],
                            'cancelled' => ['label' => __('Dibatalkan'), 'icon' => 'fa-times-circle'],
                        ];
                    @endphp
                    @foreach($statusChips as $key => $chip)
                        <a href="{{ route('admin.custom-payments.index', array_filter(['status' => $key === 'all' ? null : $key, 'target' => $target === 'all' ? null : $target, 'q' => $q ?: null])) }}"
                           data-cp-soft-nav="true"
                           class="btn btn-sm rounded-pill px-3 fw-semibold {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                            <i class="fas {{ $chip['icon'] }} me-1"></i>{{ $chip['label'] }}
                        </a>
                    @endforeach
                </div>

                {{-- Target Filter + Search --}}
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <select name="target" class="form-select form-select-sm rounded-pill px-3" style="min-width: 155px; min-height: 38px;" data-cp-auto-submit>
                        <option value="all" {{ $target === 'all' ? 'selected' : '' }}>{{ __('Semua Target') }}</option>
                        <option value="customer" {{ $target === 'customer' ? 'selected' : '' }}>{{ __('Customer Website') }}</option>
                        <option value="guest" {{ $target === 'guest' ? 'selected' : '' }}>{{ __('Link Publik (Guest)') }}</option>
                    </select>

                    <div class="input-group input-group-sm" style="min-width: 230px;">
                        <span class="input-group-text rounded-start-pill border-end-0 bg-transparent text-muted">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="search"
                               name="q"
                               value="{{ $q }}"
                               class="form-control border-start-0 rounded-end-pill"
                               style="min-height: 38px;"
                               placeholder="{{ __('Cari invoice, judul, nama, nominal...') }}">
                    </div>

                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" style="min-height: 38px;">
                        {{ __('Cari') }}
                    </button>
                </div>
            </div>
        </form>

        @if($invoices->isEmpty())
            <div class="text-center py-5 px-3 cp-sub-surface rounded-4">
                <div class="mb-3 text-primary" style="font-size: 2.3rem; opacity: 0.75;">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <h6 class="fw-bold mb-1">{{ __('Belum ada tagihan custom payment') }}</h6>
                <p class="text-muted small mb-3">
                    {{ __('Buat tagihan QRIS dengan nominal, judul, dan catatan khusus untuk customer website atau salin link untuk pembeli yang belum mendaftar.') }}
                </p>
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#createCustomPaymentModal">
                    <i class="fas fa-plus me-1"></i>{{ __('Buat Tagihan Pertama') }}
                </button>
            </div>
        @else
            {{-- DESKTOP TABLE VIEW (>= 992px) --}}
            <div class="table-responsive cp-table-wrap d-none d-lg-block">
                <table class="table align-middle mb-0 cp-table">
                    <thead>
                        <tr>
                            <th>{{ __('Invoice & Judul') }}</th>
                            <th>{{ __('Penerima') }}</th>
                            <th>{{ __('Nominal Bayar') }}</th>
                            <th>{{ __('Status & Waktu') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $inv)
                            @php
                                $badgeClass = match($inv->status) {
                                    'paid' => 'bg-success-subtle text-success border border-success-subtle',
                                    'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'expired' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                    default => 'bg-danger-subtle text-danger border border-danger-subtle',
                                };
                                $statusLabel = match($inv->status) {
                                    'paid' => __('Lunas'),
                                    'pending' => __('Menunggu'),
                                    'expired' => __('Kedaluwarsa'),
                                    default => __('Dibatalkan'),
                                };
                            @endphp
                            <tr>
                                <td style="max-width: 320px;">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge rounded-pill font-monospace bg-body-secondary text-body border" style="font-size: 0.72rem;">
                                            {{ $inv->invoice_ref }}
                                        </span>
                                        @if($inv->isPaid() && str_starts_with((string) $inv->verified_source, 'ANDROID_LISTENER:'))
                                            <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size: 0.68rem;">
                                                <i class="fas fa-bolt me-1"></i>{{ __('Auto Listener') }}
                                            </span>
                                        @elseif($inv->isPaid())
                                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis" style="font-size: 0.68rem;">
                                                <i class="fas fa-user-check me-1"></i>{{ __('Manual') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="fw-semibold text-body text-truncate" title="{{ $inv->title }}">{{ $inv->title }}</div>
                                    @if($inv->notes)
                                        <div class="small text-muted text-truncate" title="{{ $inv->notes }}">{{ $inv->notes }}</div>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="cp-avatar-dot {{ $inv->customer_id ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                            <i class="fas {{ $inv->customer_id ? 'fa-user-check' : 'fa-link' }}"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold small text-truncate">{{ $inv->display_recipient }}</div>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                @if($inv->customer_id)
                                                    <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size: 0.66rem;">{{ __('Member') }}</span>
                                                    @if($inv->customer?->username)
                                                        <span class="small text-muted">{{ '@' . $inv->customer->username }}</span>
                                                    @endif
                                                @else
                                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary" style="font-size: 0.66rem;">{{ __('Link Guest') }}</span>
                                                    @if($inv->recipient_contact)
                                                        <span class="small text-muted">{{ $inv->recipient_contact }}</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="cp-tabular">
                                    <div class="fw-bold text-body">Rp {{ number_format($inv->total_pay, 0, ',', '.') }}</div>
                                    <div class="small text-muted">
                                        @if($inv->unique_code > 0)
                                            Rp {{ number_format($inv->amount, 0, ',', '.') }} + <span class="text-primary fw-semibold">{{ $inv->unique_code }}</span>
                                        @else
                                            {{ __('Nominal persis') }}
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    <span class="badge rounded-pill px-2 py-1 {{ $badgeClass }}">{{ $statusLabel }}</span>
                                    <div class="small text-muted mt-1 cp-tabular" style="font-size: 0.74rem;">
                                        @if($inv->isPaid() && $inv->paid_at)
                                            {{ $inv->paid_at->format('d M Y, H:i') }}
                                        @elseif($inv->expires_at)
                                            {{ __('Exp:') }} {{ $inv->expires_at->format('d M, H:i') }}
                                        @else
                                            {{ __('Tanpa batas waktu') }}
                                        @endif
                                    </div>
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-2"
                                                data-cp-copy="{{ $inv->public_url }}"
                                                title="{{ __('Salin Link Tagihan') }}">
                                            <i class="fas fa-link me-1"></i>{{ __('Salin') }}
                                        </button>

                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary rounded-pill px-2"
                                                data-cp-detail-url="{{ route('admin.custom-payments.detail', $inv->id) }}"
                                                title="{{ __('Preview QRIS & Detail') }}">
                                            <i class="fas fa-qrcode"></i>
                                        </button>

                                        <div class="dropdown d-inline-block">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary rounded-circle"
                                                    style="width: 32px; height: 32px; padding: 0;"
                                                    data-bs-toggle="dropdown"
                                                    data-bs-popper-config='{"strategy":"fixed"}'
                                                    aria-expanded="false"
                                                    aria-label="{{ __('Aksi lainnya') }}"
                                                    title="{{ __('Aksi lainnya') }}">
                                                <i class="fas fa-ellipsis-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 16px; min-width: 225px; z-index: 1060;">
                                                <li>
                                                    <a class="dropdown-item rounded-3 small" href="{{ $inv->public_url }}" target="_blank" rel="noopener">
                                                        <i class="fas fa-arrow-up-right-from-square me-2 text-primary"></i>{{ __('Buka Halaman Bayar') }}
                                                    </a>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item rounded-3 small" data-cp-copy="{{ $inv->buildShareMessage() }}" data-cp-copy-label="{{ __('Template pesan tagihan disalin!') }}">
                                                        <i class="fab fa-whatsapp me-2 text-success"></i>{{ __('Salin Pesan WA / Tele') }}
                                                    </button>
                                                </li>
                                                @if($inv->isPending() || $inv->isExpired())
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <form method="POST"
                                                              action="{{ route('admin.custom-payments.confirm', $inv->id) }}"
                                                              data-m3-soft-form="true"
                                                              onsubmit="return confirmAction(event, '{{ __('Konfirmasi tagihan :ref sebesar Rp :total sebagai LUNAS secara manual?', ['ref' => $inv->invoice_ref, 'total' => number_format($inv->total_pay, 0, ',', '.')]) }}', '{{ __('Konfirmasi Manual Lunas') }}')">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item rounded-3 small text-success fw-semibold">
                                                                <i class="fas fa-check-double me-2"></i>{{ __('Konfirmasi Manual Lunas') }}
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <button type="button"
                                                                class="dropdown-item rounded-3 small text-primary"
                                                                data-cp-extend-id="{{ $inv->id }}"
                                                                data-cp-extend-ref="{{ $inv->invoice_ref }}"
                                                                data-cp-extend-url="{{ route('admin.custom-payments.extend', $inv->id) }}">
                                                            <i class="fas fa-clock-rotate-left me-2"></i>{{ __('Perpanjang Masa Berlaku') }}
                                                        </button>
                                                    </li>
                                                @endif
                                                @if($inv->isPending())
                                                    <li>
                                                        <form method="POST"
                                                              action="{{ route('admin.custom-payments.cancel', $inv->id) }}"
                                                              data-m3-soft-form="true"
                                                              onsubmit="return confirmAction(event, '{{ __('Batalkan tagihan :ref? Pembayar tidak lagi bisa membayar lewat QRIS ini.', ['ref' => $inv->invoice_ref]) }}', '{{ __('Batalkan Tagihan') }}')">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item rounded-3 small text-danger">
                                                                <i class="fas fa-ban me-2"></i>{{ __('Batalkan Tagihan') }}
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                                @if($inv->isExpired() || $inv->isCancelled())
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <form method="POST"
                                                              action="{{ route('admin.custom-payments.destroy', $inv->id) }}"
                                                              data-m3-soft-form="true"
                                                              onsubmit="return confirmAction(event, '{{ __('Hapus permanen tagihan :ref?', ['ref' => $inv->invoice_ref]) }}', '{{ __('Hapus Tagihan') }}')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item rounded-3 small text-danger">
                                                                <i class="fas fa-trash me-2"></i>{{ __('Hapus Tagihan') }}
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- MOBILE CARD VIEW (< 992px) --}}
            <div class="d-lg-none d-flex flex-column gap-2">
                @foreach($invoices as $inv)
                    @php
                        $badgeClass = match($inv->status) {
                            'paid' => 'bg-success-subtle text-success border border-success-subtle',
                            'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            'expired' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                            default => 'bg-danger-subtle text-danger border border-danger-subtle',
                        };
                        $statusLabel = match($inv->status) {
                            'paid' => __('Lunas'),
                            'pending' => __('Menunggu'),
                            'expired' => __('Kedaluwarsa'),
                            default => __('Dibatalkan'),
                        };
                    @endphp
                    <div class="cp-mobile-item p-3 rounded-4">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div class="min-w-0">
                                <span class="badge rounded-pill font-monospace bg-body-secondary text-body border mb-1" style="font-size: 0.7rem;">
                                    {{ $inv->invoice_ref }}
                                </span>
                                <div class="fw-bold text-body" style="font-size: 0.95rem; line-height: 1.3;">{{ $inv->title }}</div>
                            </div>
                            <span class="badge rounded-pill px-2 py-1 flex-shrink-0 {{ $badgeClass }}">{{ $statusLabel }}</span>
                        </div>

                        @if($inv->notes)
                            <div class="small text-muted mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                {{ $inv->notes }}
                            </div>
                        @endif

                        <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-top border-bottom my-2">
                            <div class="min-w-0">
                                <div class="small text-muted">{{ $inv->customer_id ? __('Customer Website') : __('Link Guest Publik') }}</div>
                                <div class="fw-semibold small text-truncate">{{ $inv->display_recipient }}</div>
                            </div>
                            <div class="text-end cp-tabular flex-shrink-0">
                                <div class="fw-bold text-primary" style="font-size: 1rem;">Rp {{ number_format($inv->total_pay, 0, ',', '.') }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    @if($inv->unique_code > 0)
                                        +{{ __('Kode') }} {{ $inv->unique_code }}
                                    @else
                                        {{ __('Persis') }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between small text-muted mb-2" style="font-size: 0.74rem;">
                            <span>
                                @if($inv->isPaid() && $inv->paid_at)
                                    <i class="fas fa-check-circle text-success me-1"></i>{{ $inv->paid_at->format('d M Y, H:i') }}
                                @elseif($inv->expires_at)
                                    <i class="fas fa-clock me-1"></i>{{ __('Exp:') }} {{ $inv->expires_at->format('d M, H:i') }}
                                @else
                                    <i class="fas fa-infinity me-1"></i>{{ __('Tanpa batas waktu') }}
                                @endif
                            </span>
                            @if($inv->isPaid())
                                <span class="badge rounded-pill bg-primary-subtle text-primary">{{ $inv->verified_source_label }}</span>
                            @endif
                        </div>

                        <div class="d-flex gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-primary rounded-pill flex-grow-1 fw-semibold"
                                    style="min-height: 40px;"
                                    data-cp-copy="{{ $inv->public_url }}">
                                <i class="fas fa-link me-1"></i>{{ __('Salin Link') }}
                            </button>
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 fw-semibold"
                                    style="min-height: 40px;"
                                    data-cp-detail-url="{{ route('admin.custom-payments.detail', $inv->id) }}">
                                <i class="fas fa-qrcode me-1"></i>{{ __('QRIS / Detail') }}
                            </button>
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                                        style="min-height: 40px;"
                                        data-bs-toggle="dropdown"
                                        data-bs-popper-config='{"strategy":"fixed"}'
                                        aria-expanded="false"
                                        aria-label="{{ __('Aksi lainnya') }}">
                                    <i class="fas fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 16px; min-width: 220px; z-index: 1060;">
                                    <li>
                                        <a class="dropdown-item rounded-3 small" href="{{ $inv->public_url }}" target="_blank" rel="noopener">
                                            <i class="fas fa-arrow-up-right-from-square me-2 text-primary"></i>{{ __('Buka Link') }}
                                        </a>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item rounded-3 small" data-cp-copy="{{ $inv->buildShareMessage() }}" data-cp-copy-label="{{ __('Template pesan tagihan disalin!') }}">
                                            <i class="fab fa-whatsapp me-2 text-success"></i>{{ __('Salin Pesan WA/Tele') }}
                                        </button>
                                    </li>
                                    @if($inv->isPending() || $inv->isExpired())
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form method="POST"
                                                  action="{{ route('admin.custom-payments.confirm', $inv->id) }}"
                                                  data-m3-soft-form="true"
                                                  onsubmit="return confirmAction(event, '{{ __('Konfirmasi tagihan :ref sebagai LUNAS secara manual?', ['ref' => $inv->invoice_ref]) }}', '{{ __('Konfirmasi Manual Lunas') }}')">
                                                @csrf
                                                <button type="submit" class="dropdown-item rounded-3 small text-success fw-semibold">
                                                    <i class="fas fa-check-double me-2"></i>{{ __('Konfirmasi Manual') }}
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <button type="button"
                                                    class="dropdown-item rounded-3 small text-primary"
                                                    data-cp-extend-id="{{ $inv->id }}"
                                                    data-cp-extend-ref="{{ $inv->invoice_ref }}"
                                                    data-cp-extend-url="{{ route('admin.custom-payments.extend', $inv->id) }}">
                                                <i class="fas fa-clock-rotate-left me-2"></i>{{ __('Perpanjang') }}
                                            </button>
                                        </li>
                                    @endif
                                    @if($inv->isPending())
                                        <li>
                                            <form method="POST"
                                                  action="{{ route('admin.custom-payments.cancel', $inv->id) }}"
                                                  data-m3-soft-form="true"
                                                  onsubmit="return confirmAction(event, '{{ __('Batalkan tagihan :ref?', ['ref' => $inv->invoice_ref]) }}', '{{ __('Batalkan Tagihan') }}')">
                                                @csrf
                                                <button type="submit" class="dropdown-item rounded-3 small text-danger">
                                                    <i class="fas fa-ban me-2"></i>{{ __('Batalkan') }}
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                    @if($inv->isExpired() || $inv->isCancelled())
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form method="POST"
                                                  action="{{ route('admin.custom-payments.destroy', $inv->id) }}"
                                                  data-m3-soft-form="true"
                                                  onsubmit="return confirmAction(event, '{{ __('Hapus permanen tagihan :ref?', ['ref' => $inv->invoice_ref]) }}', '{{ __('Hapus Tagihan') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item rounded-3 small text-danger">
                                                    <i class="fas fa-trash me-2"></i>{{ __('Hapus') }}
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pagination (Soft Zero-Reload) --}}
            @if($invoices->hasPages())
                <div class="d-flex justify-content-center mt-4" data-cp-soft-pagination>
                    {{ $invoices->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
