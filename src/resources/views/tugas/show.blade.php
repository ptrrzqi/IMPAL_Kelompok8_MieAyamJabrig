@extends('layouts.app')

@section('title', $tugas->judul_tugas)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.index') }}" class="text-danger">{{ __('lms.nav.courses') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.show', $mk) }}" class="text-danger">{{ $mk->kode_mk }}</a></li>
        <li class="breadcrumb-item active">{{ __('lms.course.week', ['number' => $tugas->minggu_ke]) }}</li>
    </ol>
</nav>

<div class="row g-4">
    {{-- P006: detail tugas --}}
    <div class="col-lg-{{ $canManage ? '12' : '7' }}">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="badge bg-warning-subtle text-warning-emphasis mb-2">{{ __('lms.course.assignment_badge') }} &bull; {{ $tugas->status_label }}</span>
                        <h4 class="fw-bold">{{ $tugas->judul_tugas }}</h4>
                    </div>
                    @if($canManage)
                        <form method="POST" action="{{ route('tugas.destroy', $tugas) }}" onsubmit="return confirm(@js(__('lms.task.confirm_delete')))">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-pill">{{ __('lms.task.delete_task') }}</button>
                        </form>
                    @endif
                </div>
                <table class="table table-sm small mt-2 mb-3" style="max-width: 480px;">
                    <tr><th class="text-muted fw-normal">{{ __('lms.course.opened_at') }}</th><td>{{ $tugas->waktu_buka->translatedFormat('l, d F Y H:i') }}</td></tr>
                    <tr><th class="text-muted fw-normal">{{ __('lms.course.deadline') }}</th><td class="fw-semibold">{{ $tugas->deadline->translatedFormat('l, d F Y H:i') }}</td></tr>
                    <tr><th class="text-muted fw-normal">{{ __('lms.task.time_remaining') }}</th><td>{{ $tugas->isLewatDeadline() ? __('lms.task.time_passed') : $tugas->deadline->diffForHumans() }}</td></tr>
                </table>
                <p style="white-space: pre-line;">{{ $tugas->deskripsi }}</p>
                @if($tugas->file_lampiran)
                    <a href="{{ route('tugas.lampiran', $tugas) }}" class="btn btn-sm btn-outline-secondary rounded-pill">{{ __('lms.task.download_attach', ['name' => $tugas->nama_lampiran]) }}</a>
                @endif
            </div>
        </div>
    </div>

    @unless($canManage)
        {{-- Status & form submission mahasiswa --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('lms.task.submission_status') }}</h6>
                    @if($submission)
                        <table class="table table-sm small">
                            <tr><th class="text-muted fw-normal">{{ __('lms.task.status') }}</th><td><span class="badge bg-success-subtle text-success">{{ __('lms.course.submitted') }}</span>
                                @if($submission->isTerlambat())<span class="badge bg-danger-subtle text-danger">{{ __('lms.task.late') }}</span>@endif</td></tr>
                            <tr><th class="text-muted fw-normal">{{ __('lms.task.submitted_at') }}</th><td>{{ $submission->waktu_kumpul->translatedFormat('d M Y, H:i') }}</td></tr>
                            <tr><th class="text-muted fw-normal">{{ __('lms.task.file') }}</th><td><a href="{{ route('pengumpulan.download', $submission) }}" class="text-danger">{{ $submission->nama_file }}</a></td></tr>
                            <tr><th class="text-muted fw-normal">{{ __('lms.task.grade') }}</th><td class="fw-bold">{{ is_null($submission->nilai) ? __('lms.task.not_graded') : rtrim(rtrim($submission->nilai, '0'), '.') . ' / 100' }}</td></tr>
                            @if($submission->feedback)
                                <tr><th class="text-muted fw-normal">{{ __('lms.task.feedback') }}</th><td>{{ $submission->feedback }}</td></tr>
                            @endif
                        </table>
                    @else
                        <p class="text-muted small">{{ __('lms.task.not_submitted_yet') }}</p>
                    @endif

                    @if(Auth::user()->isMahasiswa() && ! $tugas->isBelumDibuka() && ! $tugas->isLewatDeadline() && is_null($submission?->nilai))
                        <form method="POST" action="{{ route('pengumpulan.store', $tugas) }}" enctype="multipart/form-data" class="mt-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">{{ $submission ? __('lms.task.replace_file') : __('lms.task.task_file') }} {{ __('lms.task.max_50mb') }}</label>
                                <input type="file" name="file" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('lms.task.note_optional') }}</label>
                                <textarea name="catatan" class="form-control" rows="2">{{ $submission?->catatan }}</textarea>
                            </div>
                            <button class="btn btn-danger w-100 rounded-pill fw-semibold">{{ $submission ? __('lms.task.update_submission') : __('lms.task.add_submission') }}</button>
                        </form>
                    @elseif($tugas->isBelumDibuka())
                        <div class="alert alert-secondary small mb-0">{{ __('lms.task.not_open_notice') }}</div>
                    @elseif($tugas->isLewatDeadline() && ! $submission)
                        <div class="alert alert-danger small mb-0">{{ __('lms.task.deadline_passed') }}</div>
                    @endif
                </div>
            </div>
        </div>
    @else
        {{-- Dosen: daftar pengumpulan & penilaian --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('lms.task.student_submissions', ['done' => $daftar->whereNotNull('pengumpulan')->count(), 'total' => $daftar->count()]) }}</h6>
                    <div class="table-responsive">
                        <table class="table align-middle small">
                            <thead><tr><th>{{ __('lms.task.student') }}</th><th>{{ __('lms.task.status') }}</th><th>{{ __('lms.task.file') }}</th><th style="width: 360px;">{{ __('lms.task.grade_and_feedback') }}</th></tr></thead>
                            <tbody>
                            @forelse($daftar as $row)
                                @php $p = $row['pengumpulan']; @endphp
                                <tr>
                                    <td>{{ $row['mahasiswa']->name }}<br><span class="text-muted">{{ $row['mahasiswa']->username }}</span></td>
                                    <td>
                                        @if($p)
                                            <span class="badge bg-success-subtle text-success">{{ __('lms.task.status_collected') }}</span>
                                            @if($p->isTerlambat())<span class="badge bg-danger-subtle text-danger">{{ __('lms.task.late') }}</span>@endif
                                            <div class="text-muted">{{ $p->waktu_kumpul->translatedFormat('d M Y, H:i') }}</div>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">{{ __('lms.task.status_none') }}</span>
                                        @endif
                                    </td>
                                    <td>@if($p)<a href="{{ route('pengumpulan.download', $p) }}" class="text-danger">{{ $p->nama_file }}</a>@else - @endif</td>
                                    <td>
                                        @if($p)
                                            <form method="POST" action="{{ route('pengumpulan.nilai', $p) }}" class="d-flex gap-2">
                                                @csrf @method('PATCH')
                                                <input type="number" name="nilai" min="0" max="100" step="0.01" class="form-control form-control-sm" style="width: 80px;" value="{{ $p->nilai }}" placeholder="0-100" required>
                                                <input type="text" name="feedback" class="form-control form-control-sm" value="{{ $p->feedback }}" placeholder="{{ __('lms.task.feedback') }}">
                                                <button class="btn btn-sm btn-danger">{{ __('lms.task.save') }}</button>
                                            </form>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('lms.task.no_students') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endunless
</div>
@endsection
