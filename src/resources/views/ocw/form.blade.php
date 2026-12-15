@extends('layouts.app')

@section('title', $ocw ? __('lms.ocw.edit_title') : __('lms.ocw.create_title'))

@section('content')
@php
    $isEdit = $ocw !== null;
    $oldBab = old('bab');

    if (is_array($oldBab) && count($oldBab) > 0) {
        $initialChapters = collect($oldBab)->values()->all();
    } elseif ($isEdit && $ocw->bab->isNotEmpty()) {
        $initialChapters = $ocw->bab->map(fn ($b) => [
            'id' => $b->id,
            'judul_bab' => $b->judul_bab,
            'judul_bab_en' => $b->judul_bab_en,
            'deskripsi_bab' => $b->deskripsi_bab,
            'deskripsi_bab_en' => $b->deskripsi_bab_en,
            'nama_file' => $b->nama_file,
        ])->all();
    } else {
        $initialChapters = [
            ['id' => '', 'judul_bab' => '', 'judul_bab_en' => '', 'deskripsi_bab' => '', 'deskripsi_bab_en' => '', 'nama_file' => null],
        ];
    }
@endphp

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ocw.index') }}" class="text-danger">{{ __('lms.nav.ocw') }}</a></li>
        <li class="breadcrumb-item active">{{ $isEdit ? __('lms.ocw.edit_title') : __('lms.ocw.create_title') }}</li>
    </ol>
</nav>

<div class="mb-4">
    <h3 class="fw-bold mb-1" style="color: #1e293b;">{{ $isEdit ? __('lms.ocw.edit_title') : __('lms.ocw.create_title') }}</h3>
    <p class="text-muted small mb-0">{{ __('lms.ocw.form_subtitle') }}</p>
</div>

<form method="POST"
      action="{{ $isEdit ? route('ocw.update', $ocw) : route('ocw.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($isEdit)
        @method('PATCH')
    @endif

    <div class="bg-white border border-secondary-subtle rounded-4 p-4 mb-4">
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label for="ocwTitle" class="form-label fw-semibold small">{{ __('lms.ocw.field_title') }} <span class="text-danger">*</span></label>
                <input type="text"
                       id="ocwTitle"
                       name="judul_materi"
                       class="form-control @error('judul_materi') is-invalid @enderror"
                       value="{{ old('judul_materi', $ocw->judul_materi ?? '') }}"
                       placeholder="{{ __('lms.ocw.field_title_placeholder') }}"
                       required>
            </div>
            <div class="col-12 col-md-6">
                <label for="ocwTitleEn" class="form-label fw-semibold small">{{ __('lms.ocw.field_title_en') }}</label>
                <input type="text"
                       id="ocwTitleEn"
                       name="judul_materi_en"
                       class="form-control @error('judul_materi_en') is-invalid @enderror"
                       value="{{ old('judul_materi_en', $ocw->judul_materi_en ?? '') }}"
                       placeholder="{{ __('lms.ocw.field_title_en_placeholder') }}">
            </div>
        </div>

        <div class="mb-3">
            <label for="ocwBanner" class="form-label fw-semibold small">{{ __('lms.ocw.field_banner') }}</label>
            @if($isEdit && $ocw->banner_img)
                <div class="mb-2">
                    <img src="{{ route('ocw.banner', $ocw) }}"
                         alt="{{ $ocw->judul_materi }}"
                         class="rounded-3 border"
                         style="max-height: 120px; object-fit: cover;">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" value="1" id="removeBannerCheck" name="remove_banner">
                        <label class="form-check-label small text-secondary" for="removeBannerCheck">{{ __('lms.ocw.remove_banner') }}</label>
                    </div>
                </div>
            @endif
            <input type="file"
                   id="ocwBanner"
                   name="banner_img"
                   accept="image/jpeg,image/png,image/webp"
                   class="form-control @error('banner_img') is-invalid @enderror">
            <div class="form-text">{{ __('lms.ocw.field_banner_hint') }}</div>
        </div>

        <div class="row g-3 mb-0">
            <div class="col-12 col-md-6">
                <label for="ocwIntro" class="form-label fw-semibold small">{{ __('lms.ocw.field_intro') }} <span class="text-danger">*</span></label>
                <textarea id="ocwIntro"
                          name="pengantar"
                          rows="4"
                          class="form-control @error('pengantar') is-invalid @enderror"
                          placeholder="{{ __('lms.ocw.field_intro_placeholder') }}"
                          required>{{ old('pengantar', $ocw->pengantar ?? '') }}</textarea>
            </div>
            <div class="col-12 col-md-6">
                <label for="ocwIntroEn" class="form-label fw-semibold small">{{ __('lms.ocw.field_intro_en') }}</label>
                <textarea id="ocwIntroEn"
                          name="pengantar_en"
                          rows="4"
                          class="form-control @error('pengantar_en') is-invalid @enderror"
                          placeholder="{{ __('lms.ocw.field_intro_en_placeholder') }}">{{ old('pengantar_en', $ocw->pengantar_en ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="bg-white border border-secondary-subtle rounded-4 p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: #1e293b;">{{ __('lms.ocw.chapters_form_heading') }}</h5>
            <button type="button" id="btnAddOcwBab" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                {{ __('lms.ocw.add_chapter_btn') }}
            </button>
        </div>

        <div id="ocwBabList" class="d-flex flex-column gap-3">
            @foreach($initialChapters as $i => $chapter)
                <div class="ocw-bab-item border border-secondary-subtle rounded-3 p-3 bg-light-subtle">
                    <input type="hidden" name="bab[{{ $i }}][id]" value="{{ $chapter['id'] ?? '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="ocw-bab-number fw-bold small text-dark">{{ __('lms.ocw.chapter_label', ['number' => $i + 1]) }}</span>
                        <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none p-0 small fw-semibold btn-remove-bab">
                            {{ __('lms.ocw.remove_chapter_btn') }}
                        </button>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_title') }} <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="bab[{{ $i }}][judul_bab]"
                                   class="form-control"
                                   value="{{ $chapter['judul_bab'] ?? '' }}"
                                   placeholder="{{ __('lms.ocw.field_chapter_title_placeholder') }}"
                                   required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_title_en') }}</label>
                            <input type="text"
                                   name="bab[{{ $i }}][judul_bab_en]"
                                   class="form-control"
                                   value="{{ $chapter['judul_bab_en'] ?? '' }}"
                                   placeholder="{{ __('lms.ocw.field_chapter_title_en_placeholder') }}">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_desc') }}</label>
                            <textarea name="bab[{{ $i }}][deskripsi_bab]"
                                      rows="2"
                                      class="form-control"
                                      placeholder="{{ __('lms.ocw.field_chapter_desc_placeholder') }}">{{ $chapter['deskripsi_bab'] ?? '' }}</textarea>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_desc_en') }}</label>
                            <textarea name="bab[{{ $i }}][deskripsi_bab_en]"
                                      rows="2"
                                      class="form-control"
                                      placeholder="{{ __('lms.ocw.field_chapter_desc_en_placeholder') }}">{{ $chapter['deskripsi_bab_en'] ?? '' }}</textarea>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_file') }}</label>
                        @if(! empty($chapter['nama_file']))
                            <div class="small text-secondary mb-1">
                                {{ __('lms.ocw.current_file', ['name' => $chapter['nama_file']]) }}
                            </div>
                        @endif
                        <input type="file" name="bab[{{ $i }}][file]" class="form-control">
                        <div class="form-text">{{ __('lms.ocw.field_chapter_file_hint') }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ $isEdit ? route('ocw.show', $ocw) : route('ocw.index') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold">
            {{ __('lms.ocw.cancel_btn') }}
        </a>
        <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">
            {{ $isEdit ? __('lms.ocw.submit_update') : __('lms.ocw.submit_create') }}
        </button>
    </div>
</form>

<template id="ocwBabTemplate">
    <div class="ocw-bab-item border border-secondary-subtle rounded-3 p-3 bg-light-subtle">
        <input type="hidden" name="bab[__INDEX__][id]" value="">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="ocw-bab-number fw-bold small text-dark"></span>
            <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none p-0 small fw-semibold btn-remove-bab">
                {{ __('lms.ocw.remove_chapter_btn') }}
            </button>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_title') }} <span class="text-danger">*</span></label>
                <input type="text"
                       name="bab[__INDEX__][judul_bab]"
                       class="form-control"
                       placeholder="{{ __('lms.ocw.field_chapter_title_placeholder') }}"
                       required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_title_en') }}</label>
                <input type="text"
                       name="bab[__INDEX__][judul_bab_en]"
                       class="form-control"
                       placeholder="{{ __('lms.ocw.field_chapter_title_en_placeholder') }}">
            </div>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_desc') }}</label>
                <textarea name="bab[__INDEX__][deskripsi_bab]"
                          rows="2"
                          class="form-control"
                          placeholder="{{ __('lms.ocw.field_chapter_desc_placeholder') }}"></textarea>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_desc_en') }}</label>
                <textarea name="bab[__INDEX__][deskripsi_bab_en]"
                          rows="2"
                          class="form-control"
                          placeholder="{{ __('lms.ocw.field_chapter_desc_en_placeholder') }}"></textarea>
            </div>
        </div>
        <div class="mb-0">
            <label class="form-label small fw-semibold">{{ __('lms.ocw.field_chapter_file') }}</label>
            <input type="file" name="bab[__INDEX__][file]" class="form-control">
            <div class="form-text">{{ __('lms.ocw.field_chapter_file_hint') }}</div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
(() => {
    const list = document.getElementById('ocwBabList');
    const addBtn = document.getElementById('btnAddOcwBab');
    const template = document.getElementById('ocwBabTemplate');
    const labelPattern = @js(__('lms.ocw.chapter_label', ['number' => '__NUM__']));
    let nextIndex = list.querySelectorAll('.ocw-bab-item').length;

    function syncChapterLabels() {
        const items = list.querySelectorAll('.ocw-bab-item');
        items.forEach((item, idx) => {
            const label = item.querySelector('.ocw-bab-number');
            if (label) {
                label.textContent = labelPattern.replace('__NUM__', String(idx + 1));
            }
            const removeBtn = item.querySelector('.btn-remove-bab');
            if (removeBtn) {
                removeBtn.classList.toggle('d-none', items.length <= 1);
            }
        });
    }

    addBtn.addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        list.appendChild(wrapper.firstElementChild);
        syncChapterLabels();
    });

    list.addEventListener('click', (event) => {
        const btn = event.target.closest('.btn-remove-bab');
        if (!btn) return;
        const items = list.querySelectorAll('.ocw-bab-item');
        if (items.length <= 1) return;
        btn.closest('.ocw-bab-item')?.remove();
        syncChapterLabels();
    });

    syncChapterLabels();
})();
</script>
@endpush
