@extends('layouts.app')

@section('title', __('lms.course.not_enrolled_title'))

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 text-center p-5">
            <div class="fs-1 mb-3">&#128276;</div>
            <h4 class="fw-bold">{{ __('lms.course.not_enrolled_title') }}</h4>
            <p class="text-muted">
                {{ __('lms.course.not_enrolled_course', ['course' => $mataKuliah->kode_mk . ' - ' . $mataKuliah->nama_mk]) }}
            </p>
            <a href="{{ route('matakuliah.index') }}" class="btn btn-danger rounded-pill px-4">{{ __('lms.course.back_to_courses') }}</a>
        </div>
    </div>
</div>
@endsection
