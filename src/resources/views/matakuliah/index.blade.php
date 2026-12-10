@extends('layouts.app')

@section('title', __('lms.course.page_title'))

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.nav.courses') }}</li>
    </ol>
</nav>

<div class="p-4 rounded-4 text-white shadow-sm mb-4"
     style="background: linear-gradient(135deg, #ed1e28 0%, #b8141d 55%, #74080d 100%);">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge bg-white text-dark rounded-pill mb-2">FR-04 &bull; {{ __('lms.nav.courses') }}</span>
            <h2 class="fw-bold mb-1">
                {{ $user->isDosen() ? __('lms.dashboard.taught_courses') : ($user->isAdmin() ? __('lms.dashboard.all_courses') : __('lms.course.list_title')) }}
            </h2>
            <p class="mb-0 small text-white text-opacity-90">
                {{ __('lms.course.list_desc') }}
            </p>
        </div>
        <div class="text-md-end">
            <div class="small text-white text-opacity-75">{{ __('lms.course.total_courses') }}</div>
            <div class="display-6 fw-bold">{{ $totalTerdaftar }}</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <form method="GET" action="{{ route('matakuliah.index') }}" class="row g-2 mb-4">
            <div class="col-12 col-md-6">
                <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('lms.course.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="semua" @selected($status === 'semua')>{{ __('lms.course.status_all') }}</option>
                    <option value="aktif" @selected($status === 'aktif')>{{ __('lms.course.status_active') }}</option>
                    <option value="selesai" @selected($status === 'selesai')>{{ __('lms.course.status_completed') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="sort" class="form-select" onchange="this.form.submit()">
                    <option value="terakhir_diakses" @selected($sort === 'terakhir_diakses')>{{ __('lms.course.sort_last_accessed') }}</option>
                    <option value="nama_asc" @selected($sort === 'nama_asc')>{{ __('lms.course.sort_name_asc') }}</option>
                    <option value="nama_desc" @selected($sort === 'nama_desc')>{{ __('lms.course.sort_name_desc') }}</option>
                    <option value="kode" @selected($sort === 'kode')>{{ __('lms.course.sort_code') }}</option>
                </select>
            </div>
        </form>

        <div class="d-flex flex-column gap-3">
            @forelse($courses as $course)
                @php
                    $selesai = $user->isMahasiswa() ? $course->status_course === 'selesai' : ! $course->status_aktif;
                @endphp
                <a href="{{ route('matakuliah.show', $course) }}" class="card border border-light-subtle rounded-3 p-3 text-decoration-none hover-shadow">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                                 style="width: 48px; height: 48px; background-color: {{ $course->warna }}; font-size: 0.75rem;">
                                {{ substr($course->kode_mk, 0, 3) }}
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.7rem;">{{ $course->kode_mk }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">{{ $course->semester }}</span>
                                    @if($selesai)
                                        <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.7rem;">{{ __('lms.course.status_completed') }}</span>
                                    @endif
                                    @if($course->last_accessed_at)
                                        <span class="text-muted" style="font-size: 0.72rem;">&bull; {{ __('lms.course.last_opened', ['time' => \Illuminate\Support\Carbon::parse($course->last_accessed_at)->diffForHumans()]) }}</span>
                                    @endif
                                </div>
                                <h6 class="fw-bold mb-1 mt-1 text-dark">{{ $course->nama_mk }}</h6>
                                <div class="text-muted small">
                                    {{ __('lms.course.lecturer') }}: {{ $course->dosen->name ?? '-' }} &bull;
                                    {{ $course->materi_count }} {{ __('lms.course.materials') }} &bull; {{ $course->tugas_count }} {{ __('lms.course.assignments') }}
                                    @unless($user->isMahasiswa()) &bull; {{ $course->mahasiswa_count }} {{ __('lms.course.students') }} @endunless
                                </div>
                            </div>
                        </div>
                        @if($user->isMahasiswa())
                            <div class="text-md-end pt-2 pt-md-0" style="min-width: 140px;">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>{{ __('lms.course.progress') }}</span>
                                    <span class="fw-bold text-dark">{{ $course->progress }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" role="progressbar" style="width: {{ $course->progress }}%; background-color: {{ $course->warna }};"></div>
                                </div>
                            </div>
                        @endif
                    </div>
                </a>
            @empty
                @if($totalTerdaftar === 0)
                    <div class="text-center py-5">
                        <div class="fs-1 mb-2">&#128276;</div>
                        <h6 class="fw-bold">{{ __('lms.course.not_enrolled_title') }}</h6>
                        <p class="text-muted small mb-0">{{ __('lms.course.not_enrolled_desc') }}</p>
                    </div>
                @else
                    <div class="text-center text-muted py-4">{{ __('lms.course.no_match') }}</div>
                @endif
            @endforelse
        </div>
    </div>
</div>
@endsection
