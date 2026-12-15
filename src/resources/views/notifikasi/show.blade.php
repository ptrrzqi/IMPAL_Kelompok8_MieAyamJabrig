@extends('layouts.app')

@section('title', __('lms.notification.detail_title'))

@section('content')
{{-- N004: Halaman Detail Notifikasi (FR-02) --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('notifikasi.index') }}" class="text-danger">{{ __('lms.notification.page_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.notification.detail_breadcrumb') }}</li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge rounded-pill {{ $notifikasi->kategori_badge_class }}">
                            {{ $notifikasi->kategori_label }}
                        </span>
                        <span class="badge bg-success-subtle text-success rounded-pill">
                            {{ __('lms.notification.status_read') }}
                        </span>
                    </div>
                    <span class="text-muted small">
                        {{ $notifikasi->waktu_dikirim->translatedFormat('l, d F Y H:i') }}
                    </span>
                </div>

                <h4 class="fw-bold mb-3" style="color: #1e293b;">{{ $notifikasi->judul }}</h4>

                <div class="p-3 p-md-4 rounded-3 bg-light border mb-4">
                    <p class="mb-0" style="white-space: pre-line; line-height: 1.65;">{{ $notifikasi->isi_pesan }}</p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if($tautanTujuan)
                        <a href="{{ $tautanTujuan }}" class="btn btn-danger rounded-pill px-4 fw-semibold">
                            {{ $notifikasi->tugas ? __('lms.notification.open_task') : ($notifikasi->mataKuliah ? __('lms.notification.open_course') : __('lms.notification.open_activity')) }}
                        </a>
                    @endif
                    <a href="{{ route('notifikasi.index') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold">
                        {{ __('lms.notification.back_to_list') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3" style="color: #1e293b;">{{ __('lms.notification.related_info') }}</h6>

                <table class="table table-sm small mb-0">
                    <tr>
                        <th class="text-muted fw-normal">{{ __('lms.notification.category_col') }}</th>
                        <td class="fw-semibold">{{ $notifikasi->kategori_label }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-normal">{{ __('lms.notification.sent_at_col') }}</th>
                        <td>{{ $notifikasi->waktu_dikirim->translatedFormat('d M Y, H:i') }}</td>
                    </tr>
                    @if($notifikasi->mataKuliah)
                        <tr>
                            <th class="text-muted fw-normal">{{ __('lms.notification.course_col') }}</th>
                            <td class="fw-semibold">
                                {{ $notifikasi->mataKuliah->kode_mk }} &mdash; {{ $notifikasi->mataKuliah->nama_mk }}
                            </td>
                        </tr>
                        @if($notifikasi->mataKuliah->dosen)
                            <tr>
                                <th class="text-muted fw-normal">{{ __('lms.course.lecturer_in_charge') }}</th>
                                <td>{{ $notifikasi->mataKuliah->dosen->name }}</td>
                            </tr>
                        @endif
                    @endif
                    @if($notifikasi->tugas)
                        <tr>
                            <th class="text-muted fw-normal">{{ __('lms.notification.task_title_col') }}</th>
                            <td class="fw-semibold">{{ $notifikasi->tugas->judul_tugas }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">{{ __('lms.notification.task_status_col') }}</th>
                            <td>
                                <span class="badge bg-warning-subtle text-warning-emphasis">{{ $notifikasi->tugas->status_label }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">{{ __('lms.course.deadline') }}</th>
                            <td class="fw-semibold text-danger">{{ $notifikasi->tugas->deadline->translatedFormat('l, d M Y H:i') }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted fw-normal">{{ __('lms.task.time_remaining') }}</th>
                            <td>{{ $notifikasi->tugas->isLewatDeadline() ? __('lms.task.time_passed') : $notifikasi->tugas->deadline->diffForHumans() }}</td>
                        </tr>
                    @endif
                </table>

                @if($notifikasi->tugas && filled($notifikasi->tugas->deskripsi))
                    <hr class="my-3">
                    <div class="small text-muted fw-semibold mb-1">{{ __('lms.notification.task_desc_label') }}</div>
                    <p class="small text-secondary mb-0" style="white-space: pre-line;">{{ $notifikasi->tugas->deskripsi }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
