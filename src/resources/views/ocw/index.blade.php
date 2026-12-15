@extends('layouts.app')

@section('title', __('lms.ocw.page_title'))

@section('page_hero')
<section class="ocw-hero-band">
    <div class="container-fluid px-3 px-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <h1 class="ocw-hero-title">{{ __('lms.ocw.page_title') }}</h1>
                <p class="ocw-hero-subtitle">{{ __('lms.ocw.subtitle') }}</p>
                @guest
                    <div class="ocw-hero-note">{{ __('lms.ocw.guest_notice') }}</div>
                @endguest
            </div>
            @if($canManage)
                <div class="flex-shrink-0">
                    <a href="{{ route('ocw.create') }}" class="ocw-btn-upload">
                        {{ __('lms.ocw.upload_btn') }}
                    </a>
                </div>
            @endif
        </div>

        {{-- SearchOCW (P003) --}}
        <form method="GET" action="{{ route('ocw.index') }}" class="ocw-search-bar" role="search">
            <div class="ocw-search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.35-4.35"/>
                </svg>
                <input type="text"
                       name="q"
                       value="{{ $q }}"
                       class="ocw-search-input"
                       placeholder="{{ __('lms.ocw.search_placeholder') }}"
                       aria-label="{{ __('lms.ocw.search_placeholder') }}">
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @if($q !== '')
                    <a href="{{ route('ocw.index') }}" class="ocw-btn-reset">{{ __('lms.ocw.reset_btn') }}</a>
                @endif
                <button type="submit" class="ocw-btn-search">{{ __('lms.ocw.search_btn') }}</button>
            </div>
        </form>
    </div>
</section>
@endsection

@section('content')
<div class="ocw-catalog-stage">
    @if($materials->isNotEmpty())
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach($materials as $item)
                <div class="col">
                    <article class="ocw-card">
                        @if($item->banner_img)
                            <a href="{{ route('ocw.show', $item) }}" class="ocw-card-banner">
                                <img src="{{ route('ocw.banner', $item) }}" alt="{{ $item->localized_judul }}">
                            </a>
                        @else
                            <a href="{{ route('ocw.show', $item) }}" class="ocw-card-cover">
                                <span class="ocw-card-cover-label">OpenCourseWare</span>
                                <span class="ocw-card-cover-title">{{ $item->localized_judul }}</span>
                            </a>
                        @endif

                        <div class="ocw-card-body">
                            <div class="ocw-card-meta">
                                <span>
                                    <span class="ocw-card-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    &middot;
                                    {{ __('lms.ocw.chapter_count', ['count' => $item->bab_count]) }}
                                </span>
                                <time datetime="{{ $item->updated_at->toIso8601String() }}">
                                    {{ $item->updated_at->translatedFormat('d M Y') }}
                                </time>
                            </div>

                            <h2 class="ocw-card-title">
                                <a href="{{ route('ocw.show', $item) }}">
                                    {{ $item->localized_judul }}
                                </a>
                            </h2>

                            <p class="ocw-card-excerpt">
                                {{ \Illuminate\Support\Str::limit($item->localized_pengantar, 148) }}
                            </p>

                            <div class="ocw-card-footer">
                                <a href="{{ route('ocw.show', $item) }}" class="ocw-btn-open">
                                    {{ __('lms.ocw.open_material') }}
                                </a>
                                @if($canManage)
                                    <a href="{{ route('ocw.edit', $item) }}" class="ocw-link-edit">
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
        <div class="ocw-empty-state">
            @if($totalMaterials === 0)
                <h2 class="h5 fw-semibold text-dark mb-2">{{ __('lms.ocw.empty_available') }}</h2>
                <p class="text-muted small mb-0">{{ __('lms.ocw.empty_available_hint') }}</p>
                @if($canManage)
                    <div class="mt-3">
                        <a href="{{ route('ocw.create') }}" class="ocw-btn-search text-decoration-none d-inline-flex align-items-center">
                            {{ __('lms.ocw.upload_btn') }}
                        </a>
                    </div>
                @endif
            @else
                <h2 class="h5 fw-semibold text-dark mb-2">{{ __('lms.ocw.empty_search', ['q' => $q]) }}</h2>
                <a href="{{ route('ocw.index') }}" class="ocw-btn-reset mt-2">
                    {{ __('lms.ocw.reset_btn') }}
                </a>
            @endif
        </div>
    @endif
</div>
@endsection
