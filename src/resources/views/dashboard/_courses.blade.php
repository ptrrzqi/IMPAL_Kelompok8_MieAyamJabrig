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

            <x-course-filters :action="route('dashboard')" :q="$q" :status="$status" :sort="$sort" :compact="true" />

            <div class="d-flex flex-column gap-3">
                @forelse($courses as $course)
                    <x-course-card :course="$course" :user="$user" />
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
