@extends('layouts.app')

@section('title', $ocw->localized_judul)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        @auth
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        @endauth
        <li class="breadcrumb-item"><a href="{{ route('ocw.index') }}" class="text-danger">{{ __('lms.nav.ocw') }}</a></li>
        <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($ocw->localized_judul, 60) }}</li>
    </ol>
</nav>

{{-- P004: Detail Materi OCW --}}
<article class="bg-white border border-secondary-subtle rounded-4 overflow-hidden shadow-sm mb-4">
    @if($ocw->banner_img)
        <div class="bg-light border-bottom" style="max-height: 300px; overflow: hidden;">
            <img src="{{ route('ocw.banner', $ocw) }}"
                 alt="{{ $ocw->localized_judul }}"
                 class="w-100"
                 style="max-height: 300px; object-fit: cover;">
        </div>
    @endif

    <div class="p-4 p-md-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill" style="background-color: #fee2e2; color: #ed1e28;">OpenCourseWare</span>
                    <span class="badge bg-light text-secondary border rounded-pill">
                        {{ __('lms.ocw.chapter_count', ['count' => $ocw->bab->count()]) }}
                    </span>
                    <span class="text-muted small">
                        {{ __('lms.ocw.updated_at', ['date' => $ocw->updated_at->translatedFormat('d M Y')]) }}
                    </span>
                </div>
                <h2 class="fw-bold mb-1" style="color: #1e293b;">{{ $ocw->localized_judul }}</h2>
                @if($ocw->pembuat)
                    <div class="text-muted small">{{ __('lms.ocw.published_by', ['name' => $ocw->pembuat->name]) }}</div>
                @endif
            </div>

            @if($canManage)
                <div class="d-flex gap-2 flex-shrink-0">
                    <a href="{{ route('ocw.edit', $ocw) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        {{ __('lms.ocw.edit_btn') }}
                    </a>
                    <form method="POST" action="{{ route('ocw.destroy', $ocw) }}" onsubmit="return confirm(@js(__('lms.ocw.confirm_delete')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                            {{ __('lms.ocw.delete_btn') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <hr class="my-4">

        <h6 class="fw-bold text-uppercase text-muted small mb-2" style="letter-spacing: 0.06em;">
            {{ __('lms.ocw.intro_heading') }}
        </h6>
        <p class="mb-0 text-secondary" style="white-space: pre-line; line-height: 1.7;">{{ $ocw->localized_pengantar }}</p>
    </div>
</article>

{{-- Daftar Bab & Unduh Materi per Bab (DownloadCourse4) --}}
<section class="bg-white border border-secondary-subtle rounded-4 overflow-hidden shadow-sm">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0" style="color: #1e293b;">{{ __('lms.ocw.chapters_heading') }}</h5>
        <span class="small text-secondary">{{ __('lms.ocw.chapter_count', ['count' => $ocw->bab->count()]) }}</span>
    </div>

    <div class="list-group list-group-flush">
        @forelse($ocw->bab as $chapter)
            <div class="list-group-item p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">
                        {{ __('lms.ocw.chapter_label', ['number' => $chapter->urutan]) }}
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ $chapter->localized_judul }}</h6>
                    @if($chapter->localized_deskripsi)
                        <p class="text-muted small mb-1" style="white-space: pre-line;">{{ $chapter->localized_deskripsi }}</p>
                    @endif
                    @if($chapter->nama_file)
                        <div class="small text-secondary">{{ $chapter->nama_file }}</div>
                    @endif
                </div>
                <div class="flex-shrink-0">
                    @if($chapter->file_path)
                        <a href="{{ route('ocw.bab.download', [$ocw, $chapter]) }}" class="btn btn-sm btn-danger rounded-pill px-4 fw-semibold">
                            {{ __('lms.ocw.download_btn') }}
                        </a>
                    @else
                        <span class="small text-muted">{{ __('lms.ocw.no_file') }}</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-4 text-center text-muted small">{{ __('lms.ocw.empty_available') }}</div>
        @endforelse
    </div>
</section>

<div class="mt-4">
    <a href="{{ route('ocw.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
        {{ __('lms.ocw.back_to_list') }}
    </a>
</div>
@endsection
