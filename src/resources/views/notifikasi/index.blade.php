@extends('layouts.app')

@section('title', __('lms.notification.page_title'))

@section('content')
{{-- N003: Halaman Daftar Notifikasi (FR-02) --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.notification.page_title') }}</li>
    </ol>
</nav>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1" style="color: #1e293b;">{{ __('lms.notification.page_title') }}</h3>
        <p class="text-muted small mb-0">
            {{ __('lms.notification.subtitle') }}
        </p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        @if(Auth::user()->isAdmin())
            <a href="{{ route('admin.notifikasi.log') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                {{ __('lms.notification.admin_log_btn') }}
            </a>
        @endif
        @if($totalBelumDibaca > 0)
            <form method="POST" action="{{ route('notifikasi.read-all') }}" class="m-0">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                    {{ __('lms.notification.mark_all_read', ['count' => $totalBelumDibaca]) }}
                </button>
            </form>
        @endif
    </div>
</div>

{{-- Filter Bar --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('notifikasi.index') }}" class="row g-3 align-items-center">
            <div class="col-12 col-md-7">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('notifikasi.index', array_filter(['kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                       class="btn btn-sm rounded-pill fw-semibold {{ $status !== 'belum_dibaca' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        {{ __('lms.notification.filter_all', ['count' => $totalSemua]) }}
                    </a>
                    <a href="{{ route('notifikasi.index', array_filter(['status' => 'belum_dibaca', 'kategori' => $kategori !== 'semua' ? $kategori : null])) }}"
                       class="btn btn-sm rounded-pill fw-semibold {{ $status === 'belum_dibaca' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        {{ __('lms.notification.filter_unread', ['count' => $totalBelumDibaca]) }}
                    </a>
                </div>
            </div>
            <div class="col-12 col-md-5">
                <div class="d-flex align-items-center gap-2 justify-content-md-end">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <label for="filter-kategori" class="small text-muted fw-semibold text-nowrap mb-0">{{ __('lms.notification.category_label') }}</label>
                    <select id="filter-kategori" name="kategori" class="form-select form-select-sm" style="max-width: 220px;" onchange="this.form.submit()">
                        <option value="semua" @selected($kategori === 'semua')>{{ __('lms.notification.all_categories') }}</option>
                        @foreach($kategoriLabels as $kode => $label)
                            <option value="{{ $kode }}" @selected($kategori === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Daftar Notifikasi --}}
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-3 p-md-4">
        @forelse($notifikasi as $item)
            <div class="p-3 rounded-3 border mb-3 {{ $item->sudah_dibaca ? 'bg-white border-light-subtle' : 'border-danger-subtle' }}"
                 @unless($item->sudah_dibaca) style="background-color: #fff5f5;" @endunless>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
                    <div class="d-flex align-items-start gap-3 flex-grow-1">
                        <span class="rounded-circle flex-shrink-0 mt-2"
                              style="width: 10px; height: 10px; background-color: {{ $item->sudah_dibaca ? '#cbd5e1' : '#ed1e28' }};"
                              title="{{ $item->sudah_dibaca ? __('lms.notification.status_read') : __('lms.notification.status_unread') }}"></span>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge rounded-pill {{ $item->kategori_badge_class }}" style="font-size: 0.72rem;">
                                    {{ $item->kategori_label }}
                                </span>
                                @if($item->mataKuliah)
                                    <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.7rem;">
                                        {{ $item->mataKuliah->kode_mk }} &bull; {{ $item->mataKuliah->nama_mk }}
                                    </span>
                                @endif
                                @unless($item->sudah_dibaca)
                                    <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;">{{ __('lms.notification.status_unread') }}</span>
                                @endunless
                            </div>
                            <a href="{{ route('notifikasi.show', $item) }}" class="text-decoration-none text-dark d-block">
                                <h6 class="mb-1 {{ $item->sudah_dibaca ? 'fw-semibold' : 'fw-bold' }}">{{ $item->judul }}</h6>
                                <p class="text-muted small mb-1">{{ $item->isi_pesan }}</p>
                            </a>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ $item->waktu_dikirim->translatedFormat('d M Y, H:i') }} &bull; {{ $item->waktu_dikirim->diffForHumans() }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        @unless($item->sudah_dibaca)
                            <form method="POST" action="{{ route('notifikasi.read', $item) }}" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                                    {{ __('lms.notification.mark_read') }}
                                </button>
                            </form>
                        @endunless
                        <a href="{{ route('notifikasi.show', $item) }}" class="btn btn-sm btn-outline-danger rounded-pill fw-semibold">
                            {{ __('lms.notification.open') }}
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <div class="mb-2 text-muted">
                    <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                </div>
                <h6 class="fw-bold text-dark">{{ __('lms.notification.empty_title') }}</h6>
                <p class="text-muted small mb-0">
                    @if($status === 'belum_dibaca' || $kategori !== 'semua')
                        {{ __('lms.notification.empty_filtered') }}
                    @else
                        {{ __('lms.notification.empty_all') }}
                    @endif
                </p>
            </div>
        @endforelse

        @if($notifikasi->hasPages())
            <div class="mt-4 d-flex justify-content-center">
                {{ $notifikasi->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
