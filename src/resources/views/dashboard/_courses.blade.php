{{-- P002_HalamanMainCourse Preview (FR-04): up to 5 recently accessed courses + View More --}}
<div class="col-12 col-lg-8" id="mata-kuliah">
    <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body p-4 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="fw-bold mb-0" style="color: #1e293b;">
                    {{ $user->isDosen() ? __('lms.dashboard.taught_courses') : ($user->isAdmin() ? __('lms.dashboard.all_courses') : __('lms.dashboard.course_overview')) }}
                </h5>
                <span class="badge text-secondary border bg-light small rounded-pill">
                    @if($totalFiltered > $courses->count())
                        {{ __('lms.dashboard.showing_of', ['shown' => $courses->count(), 'total' => $totalFiltered]) }}
                    @else
                        {{ __('lms.dashboard.course_count', ['count' => $courses->count()]) }}
                    @endif
                </span>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="row g-2 mb-3">
                <div class="col-12">
                    <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('lms.course.search_placeholder') }}">
                </div>
                <div class="col-6">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="semua" @selected($status === 'semua')>{{ __('lms.course.status_all') }}</option>
                        <option value="aktif" @selected($status === 'aktif')>{{ __('lms.course.status_active') }}</option>
                        <option value="selesai" @selected($status === 'selesai')>{{ __('lms.course.status_completed') }}</option>
                    </select>
                </div>
                <div class="col-6">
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
                        {{-- P002 Tidak Terdaftar --}}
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

            <div class="mt-auto pt-4 d-flex justify-content-end">
                <a href="{{ route('matakuliah.index') }}" class="btn btn-outline-danger rounded-pill px-4 fw-semibold d-inline-flex align-items-center gap-2">
                    <span>{{ __('lms.dashboard.view_more') }}</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>
