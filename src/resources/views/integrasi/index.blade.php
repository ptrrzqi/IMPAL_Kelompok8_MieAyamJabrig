@extends('layouts.app')

@section('title', __('lms.zoom.page_title') . ' - ' . $mataKuliah->nama_mk)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.index') }}" class="text-danger">{{ __('lms.nav.courses') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.show', $mataKuliah) }}" class="text-danger">{{ $mataKuliah->kode_mk }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.zoom.page_title') }}</li>
    </ol>
</nav>

{{-- Course Header --}}
<div class="p-4 rounded-4 text-white shadow-sm mb-4" style="background: linear-gradient(135deg, {{ $mataKuliah->warna }} 0%, #18212f 100%);">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge bg-white text-dark rounded-pill mb-2">{{ $mataKuliah->kode_mk }} &bull; {{ $mataKuliah->semester }}</span>
            <h2 class="fw-bold mb-1">{{ $mataKuliah->nama_mk }}</h2>
            <div class="small opacity-75">{{ __('lms.zoom.subtitle') }}</div>
        </div>
        @if($canManage)
            <div>
                <button class="btn btn-outline-light btn-sm rounded-pill fw-semibold px-3 py-2"
                        data-bs-toggle="modal"
                        data-bs-target="#modalCreateZoom"
                        @disabled(! $zoomConfigured)>
                    {{ __('lms.zoom.add_button') }}
                </button>
            </div>
        @endif
    </div>
</div>

@include('matakuliah._tabs', ['totalTopik' => $totalTopik, 'totalZoom' => $totalZoom])

@if($canManage && ! $zoomConfigured)
    <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1">{{ __('lms.zoom.not_configured_title') }}</div>
        <div class="small mb-0">{{ __('lms.zoom.not_configured_desc') }}</div>
    </div>
@endif

<div class="d-flex flex-column gap-3">
    @forelse($meetings as $meeting)
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0"
                             style="width: 48px; height: 48px; background-color: #2d8cff;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="23 7 16 12 23 17 23 7"/>
                                <rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>
                            </svg>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge rounded-pill {{ $meeting->status_badge_class }}">{{ $meeting->status_label }}</span>
                                @if($meeting->minggu_ke)
                                    <span class="badge bg-light text-secondary border rounded-pill">{{ __('lms.course.week', ['number' => $meeting->minggu_ke]) }}</span>
                                @endif
                                <span class="text-muted small">
                                    {{ $meeting->waktu_mulai->translatedFormat('l, d M Y · H:i') }} WIB
                                    ({{ __('lms.zoom.duration_minutes', ['minutes' => $meeting->durasi]) }})
                                </span>
                            </div>

                            <h5 class="fw-bold mb-1 text-dark">{{ $meeting->judul_meeting }}</h5>

                            @if($meeting->deskripsi)
                                <p class="text-muted small mb-2">{{ $meeting->deskripsi }}</p>
                            @endif

                            <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
                                @if($meeting->zoom_meeting_id)
                                    <span>{{ __('lms.zoom.meeting_id') }}: <code class="text-dark fw-semibold">{{ $meeting->zoom_meeting_id }}</code></span>
                                @endif
                                @if($meeting->passcode)
                                    <span>
                                        {{ __('lms.zoom.passcode') }}: <code class="text-dark fw-semibold">{{ $meeting->passcode }}</code>
                                        <button type="button"
                                                class="btn btn-link btn-sm p-0 ms-1 text-danger text-decoration-none"
                                                onclick="copyZoomText(@js($meeting->passcode), this)">
                                            {{ __('lms.zoom.copy_passcode') }}
                                        </button>
                                    </span>
                                @endif
                                <button type="button"
                                        class="btn btn-link btn-sm p-0 text-secondary text-decoration-none"
                                        onclick="copyZoomText(@js($meeting->tautan_zoom), this)">
                                    {{ __('lms.zoom.copy_link') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        <a href="{{ $meeting->tautan_zoom }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm rounded-pill px-3 fw-semibold text-white"
                           style="background-color: #2d8cff;">
                            {{ __('lms.zoom.join_button') }}
                        </a>

                        @if($canManage)
                            <a href="{{ route('zoom.start', [$mataKuliah, $meeting]) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                {{ __('lms.zoom.start_host_button') }}
                            </a>

                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditZoom{{ $meeting->id }}">
                                {{ __('lms.zoom.edit_button') }}
                            </button>

                            <form method="POST"
                                  action="{{ route('zoom.destroy', [$mataKuliah, $meeting]) }}"
                                  onsubmit="return confirm(@js(__('lms.zoom.confirm_delete')))"
                                  class="m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    {{ __('lms.zoom.delete_button') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <div class="fs-1 mb-2">&#128249;</div>
            <h6 class="fw-bold">{{ __('lms.zoom.empty_title') }}</h6>
            <p class="text-muted small mb-0">{{ __('lms.zoom.empty_desc') }}</p>
        </div>
    @endforelse
</div>
@endsection

@if($canManage)
@section('modals')
{{-- Create Zoom Meeting Modal --}}
<div class="modal fade" id="modalCreateZoom" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg rounded-4" method="POST" action="{{ route('zoom.store', $mataKuliah) }}">
            @csrf
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #ed1e28;">{{ __('lms.zoom.modal_create_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('lms.nav.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">{{ __('lms.zoom.field_topic') }}</label>
                    <input type="text" name="judul_meeting" class="form-control" value="{{ old('judul_meeting') }}" required maxlength="200">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_start') }}</label>
                        <input type="datetime-local" name="waktu_mulai" class="form-control" value="{{ old('waktu_mulai', now()->addHour()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_duration') }}</label>
                        <input type="number" name="durasi" class="form-control" min="15" max="300" value="{{ old('durasi', 60) }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_week') }}</label>
                        <input type="number" name="minggu_ke" class="form-control" min="1" max="16" value="{{ old('minggu_ke') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_passcode') }}</label>
                        <input type="text" name="passcode" class="form-control" maxlength="10" value="{{ old('passcode') }}" placeholder="Auto">
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">{{ __('lms.zoom.field_desc') }}</label>
                    <textarea name="deskripsi" class="form-control" rows="3" maxlength="2000">{{ old('deskripsi') }}</textarea>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">{{ __('lms.nav.close') }}</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">{{ __('lms.zoom.save_create') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Zoom Meeting Modals --}}
@foreach($meetings as $meeting)
<div class="modal fade" id="modalEditZoom{{ $meeting->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg rounded-4" method="POST" action="{{ route('zoom.update', [$mataKuliah, $meeting]) }}">
            @csrf
            @method('PATCH')
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: #ed1e28;">{{ __('lms.zoom.modal_edit_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('lms.nav.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">{{ __('lms.zoom.field_topic') }}</label>
                    <input type="text" name="judul_meeting" class="form-control" value="{{ $meeting->judul_meeting }}" required maxlength="200">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_start') }}</label>
                        <input type="datetime-local" name="waktu_mulai" class="form-control" value="{{ $meeting->waktu_mulai->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_duration') }}</label>
                        <input type="number" name="durasi" class="form-control" min="15" max="300" value="{{ $meeting->durasi }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_week') }}</label>
                        <input type="number" name="minggu_ke" class="form-control" min="1" max="16" value="{{ $meeting->minggu_ke }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">{{ __('lms.zoom.field_passcode') }}</label>
                        <input type="text" name="passcode" class="form-control" maxlength="10" value="{{ $meeting->passcode }}">
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">{{ __('lms.zoom.field_desc') }}</label>
                    <textarea name="deskripsi" class="form-control" rows="3" maxlength="2000">{{ $meeting->deskripsi }}</textarea>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">{{ __('lms.nav.close') }}</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">{{ __('lms.zoom.save_update') }}</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection
@endif

@push('scripts')
<script>
    window.copyZoomText = function(text, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(text).then(function() {
            var original = btn.textContent;
            btn.textContent = @json(__('lms.zoom.copied'));
            setTimeout(function() { btn.textContent = original; }, 1500);
        });
    };
</script>
@endpush
