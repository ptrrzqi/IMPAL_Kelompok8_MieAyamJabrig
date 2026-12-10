@props([
    'action',
    'q' => '',
    'status' => 'semua',
    'sort' => 'terakhir_diakses',
    'compact' => false,
])

<form method="GET" action="{{ $action }}" class="row g-2 {{ $compact ? 'mb-3' : 'mb-4' }}">
    <div class="{{ $compact ? 'col-12' : 'col-12 col-md-6' }}">
        <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('lms.course.search_placeholder') }}">
    </div>
    <div class="{{ $compact ? 'col-6' : 'col-6 col-md-3' }}">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="semua" @selected($status === 'semua')>{{ __('lms.course.status_all') }}</option>
            <option value="aktif" @selected($status === 'aktif')>{{ __('lms.course.status_active') }}</option>
            <option value="selesai" @selected($status === 'selesai')>{{ __('lms.course.status_completed') }}</option>
        </select>
    </div>
    <div class="{{ $compact ? 'col-6' : 'col-6 col-md-3' }}">
        <select name="sort" class="form-select" onchange="this.form.submit()">
            <option value="terakhir_diakses" @selected($sort === 'terakhir_diakses')>{{ __('lms.course.sort_last_accessed') }}</option>
            <option value="nama_asc" @selected($sort === 'nama_asc')>{{ __('lms.course.sort_name_asc') }}</option>
            <option value="nama_desc" @selected($sort === 'nama_desc')>{{ __('lms.course.sort_name_desc') }}</option>
            <option value="kode" @selected($sort === 'kode')>{{ __('lms.course.sort_code') }}</option>
        </select>
    </div>
</form>
