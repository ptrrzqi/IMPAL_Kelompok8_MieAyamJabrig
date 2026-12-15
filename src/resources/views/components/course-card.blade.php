@props([
    'course',
    'user',
    'showLastAccessed' => false,
])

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
                    @if($showLastAccessed && $course->last_accessed_at)
                        <span class="text-muted" style="font-size: 0.72rem;">&bull; {{ __('lms.course.last_opened', ['time' => \Illuminate\Support\Carbon::parse($course->last_accessed_at)->diffForHumans()]) }}</span>
                    @endif
                </div>
                <h6 class="fw-bold mb-1 mt-1 text-dark">{{ $course->nama_mk }}</h6>
                <div class="text-muted small">
                    {{ __('lms.course.lecturer') }}: {{ $course->dosen->name ?? '-' }} &bull;
                    {{ $course->materi_count }} {{ __('lms.course.materials') }} &bull; {{ $course->tugas_count }} {{ __('lms.course.assignments') }} &bull; {{ $course->forum_diskusi_count }} {{ __('lms.course.discussions') }}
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
