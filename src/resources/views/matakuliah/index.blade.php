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
        <x-course-filters :action="route('matakuliah.index')" :q="$q" :status="$status" :sort="$sort" />

        <div class="d-flex flex-column gap-3">
            @forelse($courses as $course)
                <x-course-card :course="$course" :user="$user" :show-last-accessed="true" />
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
