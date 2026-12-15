@extends('layouts.app')

@section('title', $mataKuliah->nama_mk)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">{{ __('lms.nav.dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.index') }}" class="text-danger">{{ __('lms.nav.courses') }}</a></li>
        <li class="breadcrumb-item active">{{ $mataKuliah->kode_mk }}</li>
    </ol>
</nav>

{{-- Header mata kuliah --}}
<div class="p-4 rounded-4 text-white shadow-sm mb-3" style="background: linear-gradient(135deg, {{ $mataKuliah->warna }} 0%, #18212f 100%);">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
        <div>
            <span class="badge bg-white text-dark rounded-pill mb-2">{{ $mataKuliah->kode_mk }} &bull; {{ $mataKuliah->semester }}</span>
            <h2 class="fw-bold mb-1">{{ $mataKuliah->nama_mk }}</h2>
            <div class="small opacity-75">{{ __('lms.course.lecturer_in_charge') }}: {{ $mataKuliah->dosen->name ?? '-' }}</div>
            @if($mataKuliah->deskripsi)
                <p class="mb-0 mt-2 small" style="max-width: 720px;">{{ $mataKuliah->deskripsi }}</p>
            @endif
        </div>
        <div class="text-md-end">
            @if(! is_null($progress))
                <div class="small opacity-75">{{ __('lms.course.your_progress') }}</div>
                <div class="display-6 fw-bold">{{ $progress }}%</div>
            @endif
            @if($canManage)
                <div class="d-flex flex-wrap gap-2 mt-2 justify-content-md-end">
                    <button class="btn btn-outline-light btn-sm rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalMateri">{{ __('lms.course.add_material') }}</button>
                    <button class="btn btn-outline-light btn-sm rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTugas">{{ __('lms.course.add_assignment') }}</button>
                    <button class="btn btn-outline-light btn-sm rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTopikForum">{{ __('lms.course.add_forum') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>

@include('matakuliah._tabs', ['mataKuliah' => $mataKuliah, 'totalTopik' => $forumDiskusi->count()])

<div class="row g-4">
    {{-- P003 / P005 / P008: konten per minggu (materi, tugas, & forum minggu) --}}
    <div class="{{ $canManage ? 'col-lg-8' : 'col-12' }}">
        @forelse($minggu as $m)
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-white border-0 pt-3 px-4">
                    <h6 class="fw-bold mb-0">{{ __('lms.course.week', ['number' => $m]) }}</h6>
                </div>
                <div class="card-body px-4 pt-2">
                    <ul class="list-group list-group-flush">
                        @foreach($mataKuliah->materi->where('minggu_ke', $m) as $materi)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary me-2">{{ __('lms.course.material_badge') }}</span>
                                    <span class="fw-semibold">{{ $materi->judul_materi }}</span>
                                    @if($materi->deskripsi)<div class="text-muted small ms-1">{{ $materi->deskripsi }}</div>@endif
                                </div>
                                <div class="d-flex gap-2 flex-shrink-0">
                                    @if($materi->file_path)
                                        <a href="{{ route('materi.download', $materi) }}" class="btn btn-sm btn-outline-secondary rounded-pill">{{ __('lms.course.download') }}</a>
                                    @endif
                                    @if($canManage)
                                        <form method="POST" action="{{ route('materi.destroy', $materi) }}" onsubmit="return confirm(@js(__('lms.course.confirm_delete_mat')))">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger rounded-pill">{{ __('lms.course.delete') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                        @foreach($tugas->where('minggu_ke', $m) as $t)
                            @php $sub = $t->pengumpulan->first(); @endphp
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-warning-subtle text-warning-emphasis me-2">{{ __('lms.course.assignment_badge') }}</span>
                                    <a href="{{ route('tugas.show', $t) }}" class="fw-semibold text-dark">{{ $t->judul_tugas }}</a>
                                    <div class="text-muted small ms-1">
                                        {{ __('lms.course.deadline') }}: {{ $t->deadline->translatedFormat('d M Y, H:i') }} &bull; {{ $t->status_label }}
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    @if($canManage)
                                        <span class="badge bg-light text-dark border">{{ __('lms.course.submitted_count', ['done' => $t->pengumpulan_count, 'total' => $mahasiswa->count()]) }}</span>
                                    @elseif($sub)
                                        <span class="badge bg-success-subtle text-success">
                                            {{ is_null($sub->nilai) ? __('lms.course.submitted') : __('lms.course.grade_label', ['grade' => rtrim(rtrim($sub->nilai, '0'), '.')]) }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">{{ __('lms.course.not_submitted') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                        @foreach($forumDiskusi->where('minggu_ke', $m) as $forum)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-danger-subtle text-danger me-2">Forum</span>
                                    <a href="{{ route('forum.show', [$mataKuliah, $forum]) }}" class="fw-semibold text-dark">{{ $forum->topik }}</a>
                                    <div class="text-muted small ms-1">
                                        Dibuat oleh {{ $forum->pembuat->name }} &bull; {{ $forum->posts_count }} tanggapan
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <a href="{{ route('forum.show', [$mataKuliah, $forum]) }}" class="btn btn-sm btn-outline-danger rounded-pill">
                                        {{ $canManage ? 'Buka Diskusi' : 'Isi Diskusi' }}
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">{{ __('lms.course.empty_course') }}</div>
        @endforelse
    </div>

    @if($canManage)
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">{{ __('lms.course.participants', ['count' => $mahasiswa->count()]) }}</h6>
                    <ul class="list-unstyled small mb-0">
                        @forelse($mahasiswa as $mhs)
                            <li class="d-flex justify-content-between py-2 border-bottom">
                                <span>{{ $mhs->name }}<br><span class="text-muted">{{ $mhs->username }}</span></span>
                                <span class="fw-semibold">{{ $mhs->pivot->progress }}%</span>
                            </li>
                        @empty
                            <li class="text-muted">{{ __('lms.course.no_participants') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@if($canManage)
@section('modals')
{{-- P011: Modal buat forum diskusi per minggu (khusus dosen pengampu / admin) --}}
<div class="modal fade" id="modalTopikForum" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content rounded-4 border-0 shadow" method="POST" action="{{ route('forum.store', $mataKuliah) }}">
            @csrf
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold">Buat Forum Diskusi Mingguan</h5>
                    <div class="text-muted small">{{ $mataKuliah->kode_mk }} &mdash; {{ $mataKuliah->nama_mk }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Minggu Materi <span class="text-danger">*</span></label>
                    <select name="minggu_ke" class="form-select" required>
                        @for($i = 1; $i <= 16; $i++)
                            @php $materiMingguIni = $mataKuliah->materi->where('minggu_ke', $i)->pluck('judul_materi')->implode(', '); @endphp
                            <option value="{{ $i }}" @selected($i === ($minggu->first() ?? 1))>
                                Minggu {{ $i }}{{ $materiMingguIni ? ' — ' . \Illuminate\Support\Str::limit($materiMingguIni, 65) : '' }}
                            </option>
                        @endfor
                    </select>
                    <div class="form-text">Forum diskusi akan terhubung ke materi pada minggu yang dipilih.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Judul Topik Diskusi <span class="text-danger">*</span></label>
                    <input type="text" name="topik" class="form-control" placeholder="Contoh: Diskusi Materi Minggu 2" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Instruksi / Pertanyaan Diskusi <span class="text-danger">*</span></label>
                    <textarea name="deskripsi" class="form-control" rows="4" placeholder="Tuliskan pertanyaan atau arahan diskusi yang harus ditanggapi mahasiswa sesuai materi minggu ini..." required></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="mkForumIsPinned" name="is_pinned">
                    <label class="form-check-label small" for="mkForumIsPinned">Sematkan topik di bagian atas forum</label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">Simpan Forum</button>
            </div>
        </form>
    </div>
</div>

{{-- P004: Upload materi --}}
<div class="modal fade" id="modalMateri" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('materi.store', $mataKuliah) }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">{{ __('lms.course.modal_add_mat') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">{{ __('lms.course.week_number') }}</label><input type="number" name="minggu_ke" min="1" max="16" class="form-control" value="{{ ($minggu->max() ?? 0) + 1 }}" required></div>
                <div class="mb-3"><label class="form-label">{{ __('lms.course.material_title') }}</label><input type="text" name="judul_materi" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">{{ __('lms.course.description') }}</label><textarea name="deskripsi" class="form-control" rows="2"></textarea></div>
                <div class="mb-1"><label class="form-label">{{ __('lms.course.file_material_label') }}</label><input type="file" name="file" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button class="btn btn-danger rounded-pill px-4">{{ __('lms.course.save_material') }}</button></div>
        </form>
    </div>
</div>

{{-- P004: Upload tugas --}}
<div class="modal fade" id="modalTugas" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('tugas.store', $mataKuliah) }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">{{ __('lms.course.modal_add_task') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">{{ __('lms.course.week_number') }}</label><input type="number" name="minggu_ke" min="1" max="16" class="form-control" value="{{ ($minggu->max() ?? 0) + 1 }}" required></div>
                <div class="mb-3"><label class="form-label">{{ __('lms.course.assignment_title') }}</label><input type="text" name="judul_tugas" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">{{ __('lms.course.description') }}</label><textarea name="deskripsi" class="form-control" rows="3"></textarea></div>
                <div class="row g-2 mb-3">
                    <div class="col"><label class="form-label">{{ __('lms.course.opened_at') }}</label><input type="datetime-local" name="waktu_buka" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
                    <div class="col"><label class="form-label">{{ __('lms.course.deadline') }}</label><input type="datetime-local" name="deadline" class="form-control" value="{{ now()->addWeek()->format('Y-m-d\TH:i') }}" required></div>
                </div>
                <div class="mb-1"><label class="form-label">{{ __('lms.course.attachment_optional') }}</label><input type="file" name="lampiran" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-danger rounded-pill px-4">{{ __('lms.course.save_assignment') }}</button></div>
        </form>
    </div>
</div>
@endsection
@endif
