@extends('layouts.app')

@section('title', __('lms.notification.admin_log_title'))

@section('content')
{{-- N005: Halaman Log Pengiriman & Gagal Kirim Notifikasi (Khusus Admin) --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('notifikasi.index') }}" class="text-danger">{{ __('lms.notification.page_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.notification.admin.breadcrumb') }}</li>
    </ol>
</nav>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1" style="color: #1e293b;">{{ __('lms.notification.admin_log_title') }}</h3>
        <p class="text-muted small mb-0">
            {{ __('lms.notification.admin.subtitle') }}
        </p>
    </div>
    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSimulasiGagal">
        {{ __('lms.notification.admin.simulate_btn') }}
    </button>
</div>

{{-- N005: Peringatan Gagal Kirim Notifikasi --}}
@if(session('notifikasi_gagal'))
    @php $gagalFlash = session('notifikasi_gagal'); @endphp
    <div class="alert alert-danger border-danger shadow-sm rounded-4 p-4 mb-4 d-flex align-items-start gap-3" role="alert">
        <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0 fw-bold"
             style="width: 38px; height: 38px;">!</div>
        <div class="flex-grow-1">
            <h6 class="fw-bold mb-1">{{ $gagalFlash['pesan'] ?? 'Notifikasi gagal terkirim!' }}</h6>
            <p class="small mb-1">
                {{ __('lms.notification.admin.recipient_prefix') }} <strong>{{ $gagalFlash['penerima'] ?? '-' }}</strong> &mdash; {{ $gagalFlash['detail'] ?? '' }}
            </p>
            <div class="small text-muted">
                {{ __('lms.notification.admin.failed_flash_hint') }}
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('lms.nav.close') }}"></button>
    </div>
@elseif($statistik['gagal'] > 0)
    <div class="alert alert-warning border-warning-subtle rounded-4 p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2" role="alert">
        <div class="small">
            <strong>{{ __('lms.notification.admin.failed_banner_lead') }}</strong>
            {{ __('lms.notification.admin.failed_banner_body', ['count' => $statistik['gagal']]) }}
        </div>
        <a href="{{ route('admin.notifikasi.log', ['status_kirim' => 'gagal']) }}" class="btn btn-sm btn-warning rounded-pill fw-semibold">
            {{ __('lms.notification.admin.show_failed_btn') }}
        </a>
    </div>
@endif

{{-- Ringkasan Statistik --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold">{{ __('lms.notification.admin.stat_total') }}</div>
                <div class="display-6 fw-bold text-dark mt-1">{{ $statistik['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold">{{ __('lms.notification.admin.stat_success') }}</div>
                <div class="display-6 fw-bold text-success mt-1">{{ $statistik['berhasil'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold">{{ __('lms.notification.admin.stat_failed') }}</div>
                <div class="display-6 fw-bold text-danger mt-1">{{ $statistik['gagal'] }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Log --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('admin.notifikasi.log') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted">{{ __('lms.notification.admin.filter_status') }}</label>
                <select name="status_kirim" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="semua" @selected($statusKirim === 'semua')>{{ __('lms.notification.admin.all_status') }}</option>
                    <option value="berhasil" @selected($statusKirim === 'berhasil')>{{ __('lms.notification.admin.status_success') }}</option>
                    <option value="gagal" @selected($statusKirim === 'gagal')>{{ __('lms.notification.admin.status_failed') }}</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted">{{ __('lms.notification.admin.filter_recipient') }}</label>
                <select name="user_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">{{ __('lms.notification.admin.all_recipients') }}</option>
                    @foreach($daftarPengguna as $u)
                        <option value="{{ $u->id }}" @selected((string) $penerimaId === (string) $u->id)>
                            {{ $u->name }} ({{ $u->username }} &bull; {{ $u->role_badge }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted">{{ __('lms.notification.category_col') }}</label>
                <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="semua" @selected($kategori === 'semua')>{{ __('lms.notification.all_categories') }}</option>
                    @foreach($kategoriLabels as $kode => $label)
                        <option value="{{ $kode }}" @selected($kategori === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-danger rounded-pill flex-grow-1 fw-semibold">{{ __('lms.notification.admin.filter_btn') }}</button>
                <a href="{{ route('admin.notifikasi.log') }}" class="btn btn-sm btn-outline-secondary rounded-pill">{{ __('lms.notification.admin.reset_btn') }}</a>
            </div>
        </form>
    </div>
</div>

{{-- Tabel Log Pengiriman --}}
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-3 p-md-4">
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('lms.notification.admin.col_sent_at') }}</th>
                        <th>{{ __('lms.notification.admin.col_recipient') }}</th>
                        <th>{{ __('lms.notification.admin.col_category') }}</th>
                        <th>{{ __('lms.notification.admin.col_message') }}</th>
                        <th>{{ __('lms.notification.admin.col_status') }}</th>
                        <th>{{ __('lms.notification.admin.col_log_detail') }}</th>
                        <th class="text-end">{{ __('lms.notification.admin.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr class="{{ $log->isGagal() ? 'table-danger' : '' }}">
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $log->waktu_dikirim->translatedFormat('d M Y') }}</div>
                                <div class="text-muted">{{ $log->waktu_dikirim->format('H:i:s') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $log->user?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $log->user?->username ?? '-' }} &bull; {{ $log->user?->role_badge ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $log->kategori_badge_class }}">{{ $log->kategori_label }}</span>
                            </td>
                            <td style="max-width: 290px;">
                                <div class="fw-semibold text-dark">{{ $log->judul }}</div>
                                <div class="text-muted">{{ \Illuminate\Support\Str::limit($log->isi_pesan, 100) }}</div>
                            </td>
                            <td>
                                @if($log->isGagal())
                                    <span class="badge bg-danger rounded-pill">{{ __('lms.notification.admin.status_failed') }}</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">{{ __('lms.notification.admin.status_success') }}</span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        {{ $log->sudah_dibaca ? __('lms.notification.status_read') : __('lms.notification.status_unread') }}
                                    </div>
                                @endif
                            </td>
                            <td style="max-width: 240px;">
                                <span class="{{ $log->isGagal() ? 'text-danger fw-semibold' : 'text-muted' }}">
                                    {{ $log->keterangan_log ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($log->isGagal())
                                    <form method="POST" action="{{ route('admin.notifikasi.retry', $log) }}" class="m-0 d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger rounded-pill fw-semibold">
                                            {{ __('lms.notification.admin.retry_btn') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                {{ __('lms.notification.admin.empty_logs') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="mt-4 d-flex justify-content-center">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@section('modals')
{{-- Modal Simulasi Gagal Kirim (Demo Alternative Flow DPPL N005) --}}
<div class="modal fade" id="modalSimulasiGagal" tabindex="-1" aria-labelledby="modalSimulasiGagalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" action="{{ route('admin.notifikasi.simulasi-gagal') }}">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalSimulasiGagalLabel">{{ __('lms.notification.admin.modal_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('lms.nav.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        {{ __('lms.notification.admin.modal_desc') }}
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('lms.notification.admin.modal_recipient') }}</label>
                        <select name="user_id" class="form-select" required>
                            @foreach($daftarPengguna as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->username }} &bull; {{ $u->role_badge }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('lms.notification.admin.modal_course') }}</label>
                        <select name="matakuliah_id" class="form-select">
                            <option value="">{{ __('lms.notification.admin.modal_none') }}</option>
                            @foreach($daftarMataKuliah as $mk)
                                <option value="{{ $mk->id }}">{{ $mk->kode_mk }} &mdash; {{ $mk->nama_mk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('lms.notification.admin.modal_task') }}</label>
                        <select name="tugas_id" class="form-select">
                            <option value="">{{ __('lms.notification.admin.modal_none') }}</option>
                            @foreach($daftarTugas as $t)
                                <option value="{{ $t->id }}">[{{ $t->mataKuliah?->kode_mk }}] {{ $t->judul_tugas }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">{{ __('lms.notification.admin.modal_reason') }}</label>
                        <textarea name="alasan" class="form-control" rows="2">{{ __('lms.notification.admin.modal_default_msg') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">{{ __('lms.notification.admin.modal_cancel') }}</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">{{ __('lms.notification.admin.modal_submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
