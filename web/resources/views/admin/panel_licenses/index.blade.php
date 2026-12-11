@extends('layouts.app')

@section('title', __('Lisensi PanelXray & Rilis Terenkripsi'))

@section('content')
<div class="container-fluid px-0 px-md-2 pb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-body">
                <i class="fas fa-key text-primary me-2"></i>{{ __('Lisensi PanelXray (Opsi P2)') }}
            </h4>
            <p class="text-muted small mb-0">
                {{ __('Kelola lisensi VPS berbasis IP + Machine ID, kunci dekripsi rilis AES-256, tanda tangan ECDSA P-256, dan pelacakan watermark.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createLicenseModal">
                <i class="fas fa-plus me-1"></i>{{ __('Buat Lisensi') }}
            </button>
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createReleaseModal">
                <i class="fas fa-lock me-1"></i>{{ __('Tambah Rilis .enc') }}
            </button>
        </div>
    </div>

    {{-- Summary KPI Row --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 h-100" style="background: var(--surface-container-low);">
                <div class="card-body py-3">
                    <div class="small text-muted">{{ __('Total Lisensi') }}</div>
                    <div class="fs-4 fw-bold text-body">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 h-100" style="background: var(--surface-container-low);">
                <div class="card-body py-3">
                    <div class="small text-muted">{{ __('Lisensi Aktif') }}</div>
                    <div class="fs-4 fw-bold text-success">{{ $stats['active'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 h-100" style="background: var(--surface-container-low);">
                <div class="card-body py-3">
                    <div class="small text-muted">{{ __('Suspend / Revoked') }}</div>
                    <div class="fs-4 fw-bold text-danger">{{ $stats['revoked'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 rounded-4 h-100" style="background: var(--surface-container-low);">
                <div class="card-body py-3">
                    <div class="small text-muted">{{ __('Rilis Aktif (.enc)') }}</div>
                    <div class="fs-5 fw-bold text-primary font-monospace">{{ $stats['active_version'] ?: __('Belum Ada') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <ul class="nav nav-pills gap-2 mb-3 p-1 rounded-pill" style="background: var(--surface-container-low); display: inline-flex;">
        <li class="nav-item">
            <a class="nav-link rounded-pill px-3 fw-semibold {{ $tab === 'licenses' ? 'active' : 'text-body' }}" href="{{ route('admin.panel-licenses.index', ['tab' => 'licenses']) }}">
                <i class="fas fa-id-badge me-1"></i>{{ __('Lisensi VPS') }} ({{ $stats['total'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill px-3 fw-semibold {{ $tab === 'releases' ? 'active' : 'text-body' }}" href="{{ route('admin.panel-licenses.index', ['tab' => 'releases']) }}">
                <i class="fas fa-box-archive me-1"></i>{{ __('Rilis Terenkripsi') }} ({{ $stats['releases'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link rounded-pill px-3 fw-semibold {{ $tab === 'security' ? 'active' : 'text-body' }}" href="{{ route('admin.panel-licenses.index', ['tab' => 'security']) }}">
                <i class="fas fa-shield-halved me-1"></i>{{ __('ECDSA & Watermark') }}
            </a>
        </li>
    </ul>

    @if($tab === 'licenses')
        <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
            <div class="card-body border-bottom py-3">
                <form method="GET" action="{{ route('admin.panel-licenses.index') }}" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" value="licenses">
                    <div class="col-md-5">
                        <input type="text" name="q" value="{{ $search }}" class="form-control rounded-pill" placeholder="{{ __('Cari label, license key, IP, atau watermark...') }}">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select rounded-pill">
                            <option value="">{{ __('Semua Status') }}</option>
                            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="revoked" {{ $statusFilter === 'revoked' ? 'selected' : '' }}>Revoked</option>
                        </select>
                    </div>
                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary rounded-pill px-3 fw-semibold">{{ __('Filter') }}</button>
                        @if($search !== '' || $statusFilter !== '')
                            <a href="{{ route('admin.panel-licenses.index', ['tab' => 'licenses']) }}" class="btn btn-light border rounded-pill px-3">{{ __('Reset') }}</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-muted" style="background: var(--surface-container-low);">
                        <tr>
                            <th class="ps-3">{{ __('Label & License Key') }}</th>
                            <th>{{ __('IP & Machine Binding') }}</th>
                            <th>{{ __('Masa Aktif') }}</th>
                            <th>{{ __('Install / Heartbeat') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end pe-3">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $lic)
                            @php
                                $badgeClass = match (true) {
                                    $lic->status === 'revoked' => 'bg-danger text-white',
                                    $lic->status === 'suspended' => 'bg-warning text-dark',
                                    $lic->isExpired() => 'bg-secondary text-white',
                                    default => 'bg-success text-white',
                                };
                                $badgeLabel = $lic->isExpired() && $lic->status === 'active' ? 'Expired' : ucfirst($lic->status);
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-body">{{ $lic->label }}</div>
                                    <div class="font-monospace small text-primary">{{ $lic->license_key }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        WM: <span class="font-monospace">{{ $lic->watermark_code }}</span>
                                        @if($lic->user)
                                            &bull; {{ $lic->user->full_name ?: $lic->user->username }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="font-monospace small">{{ $lic->allowed_ip ?: __('Auto-bind saat install') }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        Machine: {{ $lic->machine_id_hash ? substr($lic->machine_id_hash, 0, 12) . '…' : __('Belum terikat') }}
                                    </div>
                                </td>
                                <td class="small">
                                    @if($lic->isLifetime())
                                        <span class="badge bg-primary-subtle text-primary rounded-pill">Lifetime</span>
                                    @else
                                        <div class="fw-semibold">{{ $lic->expires_at->format('d M Y') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $lic->expires_at->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    <div>Install: <strong>{{ $lic->install_count }}/{{ $lic->max_installs }}</strong> &bull; Ganti IP: {{ $lic->ip_change_count }}/{{ $lic->max_ip_changes }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        HB: {{ $lic->last_heartbeat_at ? $lic->last_heartbeat_at->diffForHumans() : '-' }}
                                        @if($lic->last_panel_version)
                                            ({{ $lic->last_panel_version }})
                                        @endif
                                    </div>
                                    <div class="mt-1 d-flex flex-wrap align-items-center gap-1" style="font-size: 0.7rem;">
                                        @if($lic->push_agent_ready)
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2" title="{{ $lic->push_domain ? 'Push domain: ' . $lic->push_domain : 'Push via IP publik' }}">
                                                <i class="fas fa-bolt me-1"></i>Push Ready
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2" title="VPS belum memakai agent push terbaru; tetap disinkronkan via cron 1-menit">
                                                <i class="fas fa-clock me-1"></i>Cron Only
                                            </span>
                                        @endif
                                        @if($lic->push_domain)
                                            <span class="text-muted font-monospace">{{ $lic->push_domain }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $badgeClass }} rounded-pill px-2.5">{{ $badgeLabel }}</span>
                                </td>
                                <td class="text-end pe-3">
                                    @php
                                        $targetDisplay = $lic->push_domain ?: ($lic->allowed_ip ?: ($lic->last_ip ?: '-'));
                                    @endphp
                                    <div class="dropdown px-action-dropdown d-inline-block">
                                        <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-2.5"
                                                data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}'
                                                aria-expanded="false"
                                                title="{{ __('Menu Aksi Lisensi') }}">
                                            <i class="fas fa-bars"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 py-1.5">
                                            {{-- Merged Status + Instant Push-Sync --}}
                                            @if($lic->status === 'active')
                                                <li>
                                                    <form method="POST" action="{{ route('admin.panel-licenses.status', $lic->id) }}" class="m-0">
                                                        @csrf
                                                        <input type="hidden" name="status" value="revoked">
                                                        <button type="submit"
                                                                class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger fw-semibold"
                                                                onclick="return confirm('Cabut (revoke) lisensi ini & langsung kirim Push-Sync instan ke VPS?')">
                                                            <i class="fas fa-ban fa-fw"></i>
                                                            <span>{{ __('Revoke & Push Instan') }}</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            @else
                                                <li>
                                                    <form method="POST" action="{{ route('admin.panel-licenses.status', $lic->id) }}" class="m-0">
                                                        @csrf
                                                        <input type="hidden" name="status" value="active">
                                                        <button type="submit"
                                                                class="dropdown-item py-2 d-flex align-items-center gap-2 text-success fw-semibold">
                                                            <i class="fas fa-bolt fa-fw"></i>
                                                            <span>{{ __('Aktifkan & Push Instan') }}</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif

                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-px-remote-update"
                                                        data-update-url="{{ route('admin.panel-licenses.remote-update', $lic->id) }}"
                                                        data-label="{{ $lic->label }}"
                                                        data-target="{{ $targetDisplay }}">
                                                    <i class="fas fa-cloud-arrow-down text-primary fa-fw"></i>
                                                    <span>{{ __('Update PanelXray (Live Log)') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2 btn-px-web-term"
                                                        data-open-url="{{ route('admin.panel-licenses.web-term.open', $lic->id) }}"
                                                        data-full-url="{{ route('admin.panel-licenses.web-term.page', $lic->id) }}"
                                                        data-grant-url="{{ route('admin.panel-licenses.ssh-support.grant', $lic->id) }}"
                                                        data-revoke-url="{{ route('admin.panel-licenses.ssh-support.revoke', $lic->id) }}"
                                                        data-label="{{ $lic->label }}"
                                                        data-target="{{ $targetDisplay }}">
                                                    <i class="fas fa-terminal text-success fa-fw"></i>
                                                    <span>{{ __('Terminal SSH Web (Live)') }}</span>
                                                </button>
                                            </li>

                                            <li><hr class="dropdown-divider my-1"></li>

                                            <li>
                                                <button type="button"
                                                        class="dropdown-item py-2 d-flex align-items-center gap-2"
                                                        onclick="navigator.clipboard?.writeText(@js($installCommands[$lic->id] ?? '')); this.querySelector('span').textContent='Perintah Install Disalin!'; setTimeout(() => this.querySelector('span').textContent='Salin Perintah Install', 1800);">
                                                    <i class="fas fa-copy text-primary fa-fw"></i>
                                                    <span>{{ __('Salin Perintah Install') }}</span>
                                                </button>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.panel-licenses.extend', $lic->id) }}" class="m-0">
                                                    @csrf
                                                    <input type="hidden" name="mode" value="add_days">
                                                    <input type="hidden" name="days" value="30">
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                        <i class="fas fa-calendar-plus text-success fa-fw"></i>
                                                        <span>{{ __('Perpanjang +30 Hari') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.panel-licenses.push-sync', $lic->id) }}" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                        <i class="fas fa-rotate text-info fa-fw"></i>
                                                        <span>{{ __('Re-Sync Lisensi Manual') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.panel-licenses.reset-binding', $lic->id) }}" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2" onclick="return confirm('Reset ikatan IP & Machine ID lisensi ini?')">
                                                        <i class="fas fa-rotate-left text-warning fa-fw"></i>
                                                        <span>{{ __('Reset IP & Machine ID') }}</span>
                                                    </button>
                                                </form>
                                            </li>

                                            <li><hr class="dropdown-divider my-1"></li>

                                            <li>
                                                <form method="POST" action="{{ route('admin.panel-licenses.destroy', $lic->id) }}" class="m-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger" onclick="return confirm('Hapus permanen lisensi ini?')">
                                                        <i class="fas fa-trash fa-fw"></i>
                                                        <span>{{ __('Hapus Permanen') }}</span>
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    {{ __('Belum ada lisensi PanelXray. Klik "Buat Lisensi" untuk menambahkan lisensi pertama.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($licenses->hasPages())
                <div class="card-footer bg-transparent border-top py-2">
                    {{ $licenses->links() }}
                </div>
            @endif
        </div>
    @elseif($tab === 'releases')
        <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
            <div class="card-body border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small text-muted">
                    {{ __('Jalankan scripts/release/pack-release.ps1 di PC lokal Anda, push file dist/*.tar.gz.enc ke repo public GitHub, lalu daftarkan versi + kunci AES-256 di sini.') }}
                </div>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createReleaseModal">
                    <i class="fas fa-plus me-1"></i>{{ __('Tambah Rilis .enc') }}
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-muted" style="background: var(--surface-container-low);">
                        <tr>
                            <th class="ps-3">{{ __('Versi') }}</th>
                            <th>{{ __('URL Paket Terenkripsi (.enc)') }}</th>
                            <th>{{ __('SHA-256 (.enc / plain)') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end pe-3">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($releases as $rel)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold font-monospace text-body">{{ $rel->version }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $rel->released_at ? $rel->released_at->format('d M Y H:i') : '-' }}</div>
                                </td>
                                <td class="small font-monospace text-break" style="max-width: 340px;">{{ $rel->download_url }}</td>
                                <td class="font-monospace" style="font-size: 0.72rem;">
                                    <div>enc: {{ substr($rel->enc_sha256, 0, 16) }}…</div>
                                    <div>tar: {{ substr($rel->plain_sha256, 0, 16) }}…</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        @if($rel->is_active)
                                            <span class="badge bg-success text-white rounded-pill px-2.5">{{ __('Aktif') }}</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5">{{ __('Arsip') }}</span>
                                        @endif
                                        @if($rel->hasSignedManifest())
                                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2" style="font-size: 0.68rem;" title="Integrity Manifest bertanda tangan ECDSA P-256">
                                                <i class="fas fa-shield-halved me-1"></i>Signed Manifest ({{ $rel->manifestFileCount() }})
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border rounded-pill px-2" style="font-size: 0.68rem;">
                                                No Manifest
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1">
                                        @if(!$rel->is_active)
                                            <form method="POST" action="{{ route('admin.panel-licenses.releases.activate', $rel->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-2.5">{{ __('Aktifkan') }}</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.panel-licenses.releases.destroy', $rel->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger rounded-pill px-2" onclick="return confirm('Hapus rilis {{ $rel->version }}?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    {{ __('Belum ada rilis terenkripsi yang terdaftar.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-0 rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2"><i class="fas fa-signature text-primary me-1"></i>{{ __('Kunci Tanda Tangan ECDSA P-256') }}</h6>
                        <p class="small text-muted mb-3">
                            {{ __('Private key tersimpan terenkripsi di server belajaridn.id. Public key ditanam ke VPS untuk memverifikasi Signed Lease 72 jam secara offline dengan OpenSSL.') }}
                        </p>
                        @if($hasKeys)
                            <label class="form-label small fw-semibold">{{ __('Public Key PEM Aktif') }}</label>
                            <textarea class="form-control font-monospace small mb-3" rows="6" readonly>{{ $publicKeyPem }}</textarea>
                        @else
                            <div class="alert alert-warning small rounded-3">
                                {{ __('Belum ada pasangan kunci ECDSA P-256. Klik tombol di bawah untuk membuatnya sekarang.') }}
                            </div>
                        @endif
                        <form method="POST" action="{{ route('admin.panel-licenses.keys.generate') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary rounded-pill px-3 fw-semibold" onclick="return confirm('Generate pasangan kunci ECDSA P-256 baru? VPS lama perlu heartbeat ulang untuk menyegarkan lease.')">
                                <i class="fas fa-key me-1"></i>{{ $hasKeys ? __('Rotasi Keypair ECDSA P-256') : __('Generate Keypair ECDSA P-256') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2"><i class="fas fa-magnifying-glass text-danger me-1"></i>{{ __('Pelacak Watermark Kebocoran') }}</h6>
                        <p class="small text-muted mb-3">
                            {{ __('Tempel kode PXR-WM-XXXXXXXXXXXX, potongan script, atau unggah file bocoran dari grup/repo orang lain untuk melacak pemilik lisensi.') }}
                        </p>
                        <form method="POST" action="{{ route('admin.panel-licenses.trace-watermark') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">{{ __('Kode Watermark / Potongan Teks') }}</label>
                                <textarea name="snippet" class="form-control font-monospace small" rows="4" placeholder="PXR-WM-A1B2C3D4E5F6 atau isi /etc/panelxray/build.meta">{{ old('snippet', $traceQuery) }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('Atau Unggah File Bocoran (opsional, maks 2MB)') }}</label>
                                <input type="file" name="leak_file" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-danger rounded-pill px-3 fw-semibold">
                                <i class="fas fa-crosshairs me-1"></i>{{ __('Lacak Pemilik Watermark') }}
                            </button>
                        </form>

                        @if(is_array($traceResult))
                            <div class="alert alert-danger border-0 rounded-4 mt-3 mb-0 small">
                                <div class="fw-bold mb-1">{{ __('Sumber Kebocoran Terdeteksi') }}</div>
                                <div>Watermark: <span class="font-monospace fw-bold">{{ $traceResult['code'] }}</span></div>
                                <div>License Key: <span class="font-monospace fw-bold">{{ $traceResult['license_key'] }}</span> ({{ $traceResult['label'] }})</div>
                                <div>Pemilik: <strong>{{ $traceResult['owner'] }}</strong> &bull; IP: <span class="font-monospace">{{ $traceResult['allowed_ip'] ?: $traceResult['last_ip'] ?: '-' }}</span></div>
                                <div>Status: <span class="badge bg-dark rounded-pill">{{ $traceResult['status'] }}</span></div>
                                @if($traceResult['status'] !== 'revoked')
                                    <form method="POST" action="{{ route('admin.panel-licenses.status', $traceResult['id']) }}" class="mt-2">
                                        @csrf
                                        <input type="hidden" name="status" value="revoked">
                                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                            <i class="fas fa-ban me-1"></i>{{ __('Revoke Lisensi Ini Sekarang') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Anti-Tamper Policy Card --}}
            <div class="col-12">
                <div class="card border-0 rounded-4 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <h6 class="fw-bold mb-0"><i class="fas fa-shield-halved text-danger me-1"></i>{{ __('Kebijakan Anti-Tamper & Integrity Manifest (ECDSA + chattr +i)') }}</h6>
                            @if($autoRevokeOnTamper)
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">
                                    <i class="fas fa-lock me-1"></i>{{ __('Auto-Revoke: AKTIF') }}
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1">
                                    <i class="fas fa-bell me-1"></i>{{ __('Alert Only (Auto-Revoke OFF)') }}
                                </span>
                            @endif
                        </div>
                        <p class="small text-muted mb-3">
                            {{ __('Ketika VPS mendeteksi modifikasi ilegal pada file kritis (skrip menu, license.sh, panelxray-sync-agent.py, vpn-bridge.py, atau guard WebPanel), sistem selalu mencatat log tamper_detected dan mengirim alert Telegram ke Admin. Aktifkan opsi di bawah agar lisensi juga otomatis di-revoke secara instan.') }}
                        </p>
                        <form method="POST" action="{{ route('admin.panel-licenses.tamper-policy') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            @csrf
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="autoRevokeOnTamperSwitch" name="auto_revoke_on_tamper" value="1" {{ $autoRevokeOnTamper ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="autoRevokeOnTamperSwitch">
                                    {{ __('Auto-Revoke Lisensi saat Terdeteksi Tamper/Edit File') }}
                                </label>
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                                <i class="fas fa-save me-1"></i>{{ __('Simpan Kebijakan Anti-Tamper') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Auto-Publish Release API Token (1-Command release.ps1) --}}
            <div class="col-12">
                <div class="card border-0 rounded-4 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <h6 class="fw-bold mb-0"><i class="fas fa-rocket text-primary me-1"></i>{{ __('Auto-Publish Release API Token (1-Perintah release.ps1)') }}</h6>
                            @if($hasPublishToken)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                    <i class="fas fa-check-circle me-1"></i>{{ __('Aktif') }}: <span class="font-monospace">{{ $publishTokenPreview }}</span>
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">{{ __('Belum Dibuat') }}</span>
                            @endif
                        </div>
                        <p class="small text-muted mb-3">
                            {{ __('Token ini dipakai oleh skrip 1-perintah release.ps1 / release.sh (dengan tanda tangan HMAC-SHA256 + timestamp) agar setiap rilis .enc yang selesai di-push ke GitHub otomatis terdaftar & aktif di tab Rilis Terenkripsi.') }}
                        </p>

                        @if(!empty($freshPublishToken))
                            <div class="alert alert-success border-0 rounded-4 mb-3">
                                <div class="fw-bold small mb-1"><i class="fas fa-key me-1"></i>{{ __('Publish Token Baru (Salin sekarang — hanya ditampilkan 1 kali):') }}</div>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="text" class="form-control font-monospace bg-white" id="freshPublishTokenInput" value="{{ $freshPublishToken }}" readonly>
                                    <button type="button" class="btn btn-success fw-semibold px-3" onclick="navigator.clipboard?.writeText(document.getElementById('freshPublishTokenInput').value); this.textContent='Tersalin!';">
                                        <i class="fas fa-copy me-1"></i>{{ __('Salin Token') }}
                                    </button>
                                </div>
                                <div class="small text-body-secondary">
                                    {{ __('Jalankan perintah pertama kali di PowerShell laptop Anda (token akan disimpan aman di %USERPROFILE%\\.panelxray-release.env di luar repo):') }}
                                </div>
                                <pre class="bg-dark text-light rounded-3 p-2.5 mt-1 mb-0 small font-monospace overflow-auto">cd d:\bot_tele_jualan\vpnxray-main
.\scripts\release\release.ps1 -Token "{{ $freshPublishToken }}" -Changelog "release terbaru"</pre>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.panel-licenses.publish-token.generate') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary rounded-pill px-3 fw-semibold" onclick="return confirm('Buat / rotasi Auto-Publish Release Token baru? Token lama akan langsung tidak berlaku.')">
                                <i class="fas fa-rotate me-1"></i>{{ $hasPublishToken ? __('Rotasi Publish Token') : __('Generate Publish Token') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Create License Modal --}}
<div class="modal fade" id="createLicenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.panel-licenses.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">{{ __('Buat Lisensi PanelXray Baru') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('Label / Nama Pembeli / VPS') }} *</label>
                    <input type="text" name="label" class="form-control" required placeholder="Contoh: VPS SG Linode - Budi">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('Tautkan ke User (Opsional)') }}</label>
                    <select name="user_id" class="form-select">
                        <option value="">{{ __('-- Tanpa User --') }}</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->full_name ?: $u->username }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('IP VPS Diizinkan (Opsional — kosongkan untuk Auto-Bind saat install pertama)') }}</label>
                    <input type="text" name="allowed_ip" class="form-control font-monospace" placeholder="Contoh: 168.110.211.43">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">{{ __('Tipe Masa Aktif') }}</label>
                        <select name="duration_mode" class="form-select">
                            <option value="days">{{ __('Durasi (Hari)') }}</option>
                            <option value="lifetime">Lifetime</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">{{ __('Jumlah Hari') }}</label>
                        <input type="number" name="duration_days" class="form-control" value="30" min="1" max="3650">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">{{ __('Maks Ganti IP') }}</label>
                        <input type="number" name="max_ip_changes" class="form-control" value="2" min="0" max="50">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">{{ __('Maks Install') }}</label>
                        <input type="number" name="max_installs" class="form-control" value="5" min="1" max="100">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">{{ __('Catatan (Opsional)') }}</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Simpan Lisensi') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Create Encrypted Release Modal --}}
<div class="modal fade" id="createReleaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.panel-licenses.releases.store') }}" class="modal-content rounded-4 border-0">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">{{ __('Daftarkan Rilis Terenkripsi (.enc)') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('Versi Rilis') }} *</label>
                    <input type="text" name="version" class="form-control font-monospace" required placeholder="v2.1.0">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('URL Unduhan File .enc di Repo Public GitHub') }} *</label>
                    <input type="url" name="download_url" class="form-control font-monospace small" required placeholder="https://raw.githubusercontent.com/dalifajr/panelxray/main/dist/panelxray-v2.1.0.tar.gz.enc">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('SHA-256 File .enc (64 hex)') }} *</label>
                    <input type="text" name="enc_sha256" class="form-control font-monospace small" required maxlength="64">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('SHA-256 File .tar.gz Asli (64 hex)') }} *</label>
                    <input type="text" name="plain_sha256" class="form-control font-monospace small" required maxlength="64">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('Kunci Dekripsi AES-256 (dari pack-release)') }} *</label>
                    <input type="text" name="aes_key" class="form-control font-monospace small" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">{{ __('Changelog (Opsional)') }}</label>
                    <textarea name="changelog" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="set_active" value="1" id="setActiveRelease" checked>
                    <label class="form-check-label small" for="setActiveRelease">{{ __('Jadikan rilis aktif utama') }}</label>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">{{ __('Simpan Rilis') }}</button>
            </div>
        </form>
    </div>
</div>

@include('admin.panel_licenses.partials.remote_ops_modals')
@endsection
