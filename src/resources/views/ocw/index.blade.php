@extends('layouts.app')

@section('title', __('lms.ocw.page_title'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1" style="color: #1e293b;">{{ __('lms.ocw.page_title') }}</h3>
        <p class="text-muted mb-0 small">{{ __('lms.ocw.subtitle') }}</p>
        @guest
            <div class="text-secondary small mt-1">{{ __('lms.ocw.guest_notice') }}</div>
        @endguest
    </div>
    @if($canManage)
        <div class="flex-shrink-0">
            <a href="{{ route('ocw.create') }}" class="btn btn-danger rounded-pill px-4 fw-semibold">
                {{ __('lms.ocw.upload_btn') }}
            </a>
        </div>
    @endif
</div>

{{-- SearchOCW (P003) --}}
<form method="GET" action="{{ route('ocw.index') }}" class="bg-white border border-secondary-subtle rounded-4 p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md">
            <input type="text"
                   name="q"
                   value="{{ $q }}"
                   class="form-control"
                   placeholder="{{ __('lms.ocw.search_placeholder') }}"
                   aria-label="{{ __('lms.ocw.search_placeholder') }}">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">{{ __('lms.ocw.search_btn') }}</button>
            @if($q !== '')
                <a href="{{ route('ocw.index') }}" class="btn btn-outline-secondary rounded-pill px-3">{{ __('lms.ocw.reset_btn') }}</a>
            @endif
        </div>
    </div>
</form>

@if($materials->isNotEmpty())
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        @foreach($materials as $item)
            <div class="col">
                <article class="card h-100 border border-secondary-subtle rounded-4 overflow-hidden bg-white shadow-sm">
                    @if($item->banner_img)
                        <a href="{{ route('ocw.show', $item) }}" class="d-block bg-light border-bottom" style="height: 168px; overflow: hidden;">
                            <img src="{{ route('ocw.banner', $item) }}"
                                 alt="{{ $item->localized_judul }}"
                                 class="w-100 h-100"
                                 style="object-fit: cover;">
                        </a>
                    @else
                        <a href="{{ route('ocw.show', $item) }}"
                           class="d-flex flex-column justify-content-between p-3 text-white text-decoration-none"
                           style="height: 120px; background: linear-gradient(135deg, #18212f 0%, #9b0f15 100%);">
                            <span class="small fw-semibold text-uppercase opacity-75" style="letter-spacing: 0.08em; font-size: 0.68rem;">OpenCourseWare</span>
                            <span class="fw-bold fs-6 text-truncate">{{ $item->localized_judul }}</span>
                        </a>
                    @endif

                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge bg-light text-secondary border rounded-pill fw-semibold">
                                {{ __('lms.ocw.chapter_count', ['count' => $item->bab_count]) }}
                            </span>
                            <time class="text-muted small" datetime="{{ $item->updated_at->toIso8601String() }}">
                                {{ $item->updated_at->translatedFormat('d M Y') }}
                            </time>
                        </div>

                        <h5 class="fw-bold mb-2" style="color: #1e293b; font-size: 1.05rem;">
                            <a href="{{ route('ocw.show', $item) }}" class="text-decoration-none text-dark">
                                {{ $item->localized_judul }}
                            </a>
                        </h5>

                        <p class="text-muted small mb-4 flex-grow-1">
                            {{ \Illuminate\Support\Str::limit($item->localized_pengantar, 140) }}
                        </p>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                            <a href="{{ route('ocw.show', $item) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                                {{ __('lms.ocw.open_material') }}
                            </a>
                            @if($canManage)
                                <a href="{{ route('ocw.edit', $item) }}" class="small text-secondary text-decoration-none fw-semibold">
                                    {{ __('lms.ocw.edit_btn') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
@else
    <div class="bg-white border border-secondary-subtle rounded-4 p-5 text-center">
        @if($totalMaterials === 0)
            <h5 class="fw-bold text-dark mb-2">{{ __('lms.ocw.empty_available') }}</h5>
            <p class="text-muted small mb-0">{{ __('lms.ocw.empty_available_hint') }}</p>
            @if($canManage)
                <div class="mt-3">
                    <a href="{{ route('ocw.create') }}" class="btn btn-danger rounded-pill px-4 fw-semibold">
                        {{ __('lms.ocw.upload_btn') }}
                    </a>
                </div>
            @endif
        @else
            <h5 class="fw-bold text-dark mb-2">{{ __('lms.ocw.empty_search', ['q' => $q]) }}</h5>
            <a href="{{ route('ocw.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 mt-2">
                {{ __('lms.ocw.reset_btn') }}
            </a>
        @endif
    </div>
@endif
@endsection
