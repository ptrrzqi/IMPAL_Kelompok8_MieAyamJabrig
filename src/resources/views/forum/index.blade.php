@extends('layouts.app')

@section('title', 'Forum Diskusi - ' . $mataKuliah->nama_mk)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.show', $mataKuliah) }}" class="text-danger">{{ $mataKuliah->kode_mk }}</a></li>
        <li class="breadcrumb-item active">Forum Diskusi</li>
    </ol>
</nav>

{{-- Header ringkas mata kuliah agar konteks tetap di dalam mata kuliah --}}
<div class="p-4 rounded-4 text-white shadow-sm mb-3" style="background: linear-gradient(135deg, {{ $mataKuliah->warna }} 0%, #18212f 100%);">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge bg-white text-dark rounded-pill mb-2">{{ $mataKuliah->kode_mk }} &bull; {{ $mataKuliah->semester }}</span>
            <h3 class="fw-bold mb-1">Forum Diskusi &mdash; {{ $mataKuliah->nama_mk }}</h3>
            <div class="small opacity-75">
                Dosen Pengampu: {{ $mataKuliah->dosen->name ?? '-' }} &bull;
                {{ $canManage
                    ? 'Buat forum diskusi per minggu materi dan tanggapi jawaban mahasiswa jika diperlukan.'
                    : 'Pilih forum diskusi sesuai minggu materi untuk mengisi tanggapan Anda.' }}
            </div>
        </div>
        @if($canManage)
            <div class="flex-shrink-0">
                <button type="button" class="btn btn-light rounded-pill fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTopikForum">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Buat Forum Diskusi</span>
                </button>
            </div>
        @endif
    </div>
</div>

@include('matakuliah._tabs', ['mataKuliah' => $mataKuliah, 'totalTopik' => $totalTopik])

@if($canManage)
    {{-- P012: Alert sinkronisasi / koneksi terputus (client-side) --}}
    <div id="forumOfflineAlert" class="alert alert-warning rounded-4 d-none align-items-center gap-2 small" role="alert">
        <strong>Koneksi terputus:</strong> Forum gagal dikirim saat offline. Draf Anda tersimpan sementara di browser dan dapat dikirim ulang saat koneksi kembali aktif.
    </div>
@endif

{{-- P010: Pencarian & filter forum per minggu di dalam mata kuliah --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('forum.index', $mataKuliah) }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-7">
                <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari topik atau instruksi diskusi dalam {{ $mataKuliah->kode_mk }}...">
            </div>
            <div class="col-8 col-md-3">
                <select name="minggu" class="form-select" onchange="this.form.submit()">
                    <option value="semua" @selected($minggu === 'semua')>Semua Minggu</option>
                    @foreach($daftarMinggu as $m)
                        <option value="{{ $m }}" @selected($minggu === (string) $m)>Minggu {{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2 d-grid">
                <button type="submit" class="btn btn-danger fw-semibold">Cari</button>
            </div>
        </form>
    </div>
</div>

{{-- Daftar Topik Diskusi per Minggu --}}
<div class="d-flex flex-column gap-3">
    @forelse($forums as $forum)
        @php $materiTerkait = $materiPerMinggu->get($forum->minggu_ke, collect()); @endphp
        <div class="card border-0 shadow-sm rounded-4 {{ $forum->is_pinned ? 'border-start border-4 border-danger' : '' }}">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $forum->minggu_label }}</span>
                            @if($forum->is_pinned)
                                <span class="badge bg-danger-subtle text-danger rounded-pill">Disematkan</span>
                            @endif
                            @if($forum->is_locked)
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill">Dikunci</span>
                            @endif
                            @if($materiTerkait->isNotEmpty())
                                <span class="text-muted small">
                                    Materi: {{ $materiTerkait->pluck('judul_materi')->implode(', ') }}
                                </span>
                            @endif
                        </div>

                        <h5 class="fw-bold mb-1">
                            <a href="{{ route('forum.show', [$mataKuliah, $forum]) }}" class="text-dark text-decoration-none">
                                {{ $forum->topik }}
                            </a>
                        </h5>
                        <p class="text-muted small mb-3" style="max-width: 780px;">
                            {{ \Illuminate\Support\Str::limit($forum->deskripsi, 180) }}
                        </p>

                        <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                            <span>Dibuat oleh <strong class="text-dark">{{ $forum->pembuat->name }}</strong></span>
                            <span class="badge rounded-pill {{ $forum->pembuat->isDosen() ? 'bg-danger-subtle text-danger' : ($forum->pembuat->isAdmin() ? 'bg-dark text-white' : 'bg-light text-secondary border') }}" style="font-size: 0.7rem;">
                                {{ $forum->pembuat->role_badge }}
                            </span>
                            <span>&bull;</span>
                            <span>{{ $forum->created_at->translatedFormat('d M Y, H:i') }}</span>
                            @if($forum->latestPost)
                                <span>&bull;</span>
                                <span>Tanggapan terakhir oleh <strong>{{ $forum->latestPost->pengirim->name }}</strong> ({{ $forum->latestPost->waktu_post->diffForHumans() }})</span>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-row flex-md-column justify-content-between align-items-md-end gap-2 flex-shrink-0">
                        <a href="{{ route('forum.show', [$mataKuliah, $forum]) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                            {{ $canManage ? 'Buka & Jawab' : 'Isi Diskusi' }} ({{ $forum->posts_count }}) &rarr;
                        </a>

                        @if($canManage)
                            <div class="d-flex gap-1">
                                <form method="POST" action="{{ route('forum.pin', [$mataKuliah, $forum]) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-light border rounded-pill" title="{{ $forum->is_pinned ? 'Lepas sematan' : 'Sematkan topik' }}">
                                        {{ $forum->is_pinned ? 'Lepas Pin' : 'Pin' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('forum.destroy', [$mataKuliah, $forum]) }}" onsubmit="return confirm('Hapus forum diskusi ini beserta seluruh tanggapannya?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <h6 class="fw-bold mb-1">
                {{ $totalTopik === 0 ? 'Belum Ada Forum Diskusi' : 'Forum Diskusi Tidak Ditemukan' }}
            </h6>
            <p class="text-muted small mb-3">
                @if($totalTopik === 0)
                    {{ $canManage
                        ? 'Buat forum diskusi pertama sesuai minggu materi pada mata kuliah ' . $mataKuliah->nama_mk . '.'
                        : 'Dosen pengampu belum membuka forum diskusi pada mata kuliah ' . $mataKuliah->nama_mk . '.' }}
                @else
                    Coba ubah kata kunci pencarian atau pilih minggu perkuliahan lainnya.
                @endif
            </p>
            @if($canManage)
                <div>
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTopikForum">
                        + Buat Forum Diskusi
                    </button>
                </div>
            @endif
        </div>
    @endforelse
</div>
@endsection

@if($canManage)
@section('modals')
{{-- P011: Modal membuat forum diskusi baru per minggu (khusus dosen pengampu / admin) --}}
<div class="modal fade" id="modalTopikForum" tabindex="-1" aria-labelledby="modalTopikForumLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formBuatTopik" class="modal-content rounded-4 border-0 shadow" method="POST" action="{{ route('forum.store', $mataKuliah) }}">
            @csrf
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold" id="modalTopikForumLabel">Buat Forum Diskusi Mingguan</h5>
                    <div class="text-muted small">{{ $mataKuliah->kode_mk }} &mdash; {{ $mataKuliah->nama_mk }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label for="forumMingguKe" class="form-label fw-semibold small">Minggu Materi <span class="text-danger">*</span></label>
                    <select id="forumMingguKe" name="minggu_ke" class="form-select @error('minggu_ke') is-invalid @enderror" required>
                        @for($i = 1; $i <= 16; $i++)
                            @php $materiMingguIni = $materiPerMinggu->get($i, collect())->pluck('judul_materi')->implode(', '); @endphp
                            <option value="{{ $i }}" @selected((string) old('minggu_ke', $daftarMinggu->first() ?? 1) === (string) $i)>
                                Minggu {{ $i }}{{ $materiMingguIni ? ' — ' . \Illuminate\Support\Str::limit($materiMingguIni, 65) : '' }}
                            </option>
                        @endfor
                    </select>
                    @error('minggu_ke')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Mahasiswa akan mengisi forum diskusi ini sesuai materi pada minggu yang dipilih.</div>
                </div>
                <div class="mb-3">
                    <label for="forumTopik" class="form-label fw-semibold small">Judul Topik Diskusi <span class="text-danger">*</span></label>
                    <input id="forumTopik" type="text" name="topik" class="form-control @error('topik') is-invalid @enderror"
                           value="{{ old('topik') }}" placeholder="Contoh: Diskusi Minggu 2 — Pemetaan Arsitektur" required>
                    @error('topik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="forumDeskripsi" class="form-label fw-semibold small">Instruksi / Pertanyaan Diskusi <span class="text-danger">*</span></label>
                    <textarea id="forumDeskripsi" name="deskripsi" rows="5" class="form-control @error('deskripsi') is-invalid @enderror"
                              placeholder="Tuliskan pertanyaan, studi kasus, atau arahan yang harus ditanggapi mahasiswa berdasarkan materi minggu ini..." required>{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="forumIsPinned" name="is_pinned" @checked(old('is_pinned'))>
                    <label class="form-check-label small" for="forumIsPinned">
                        Sematkan topik ini di bagian atas forum mata kuliah
                    </label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">Simpan Forum</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formBuatTopik');
    const offlineAlert = document.getElementById('forumOfflineAlert');
    const draftKey = 'lms_forum_topic_draft_{{ $mataKuliah->id }}';
    const topikInput = document.getElementById('forumTopik');
    const deskripsiInput = document.getElementById('forumDeskripsi');

    const saved = localStorage.getItem(draftKey);
    if (saved && !topikInput.value && !deskripsiInput.value) {
        try {
            const parsed = JSON.parse(saved);
            if (parsed.topik) topikInput.value = parsed.topik;
            if (parsed.deskripsi) deskripsiInput.value = parsed.deskripsi;
        } catch (e) {}
    }

    if (form) {
        form.addEventListener('submit', (e) => {
            if (!navigator.onLine) {
                e.preventDefault();
                localStorage.setItem(draftKey, JSON.stringify({
                    topik: topikInput.value,
                    deskripsi: deskripsiInput.value
                }));
                offlineAlert.classList.remove('d-none');
                offlineAlert.classList.add('d-flex');
                const modalEl = document.getElementById('modalTopikForum');
                if (modalEl && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
            } else {
                localStorage.removeItem(draftKey);
            }
        });
    }

    @if ($errors->has('minggu_ke') || $errors->has('topik') || $errors->has('deskripsi'))
        const modalEl = document.getElementById('modalTopikForum');
        if (modalEl && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    @endif
});
</script>
@endpush
@endif
