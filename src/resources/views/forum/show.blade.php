@extends('layouts.app')

@section('title', $forumDiskusi->topik . ' - Forum ' . $mataKuliah->kode_mk)

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-danger">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('matakuliah.show', $mataKuliah) }}" class="text-danger">{{ $mataKuliah->kode_mk }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('forum.index', $mataKuliah) }}" class="text-danger">Forum Diskusi</a></li>
        <li class="breadcrumb-item active text-truncate" style="max-width: 260px;">{{ $forumDiskusi->minggu_label }}</li>
    </ol>
</nav>

@include('matakuliah._tabs', ['mataKuliah' => $mataKuliah, 'totalTopik' => $totalTopik])

{{-- P012: Alert saat offline --}}
<div id="postOfflineAlert" class="alert alert-warning rounded-4 d-none align-items-center gap-2 small" role="alert">
    <strong>Pesan gagal dikirim:</strong> Koneksi internet terputus. Draf Anda disimpan sementara dan dapat dikirim ulang setelah online.
</div>

{{-- Kartu Topik Utama (dibuat oleh Dosen) --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $mataKuliah->kode_mk }} &bull; {{ $forumDiskusi->minggu_label }}</span>
                    @if($forumDiskusi->is_pinned)
                        <span class="badge bg-danger-subtle text-danger rounded-pill">Disematkan</span>
                    @endif
                    @if($forumDiskusi->is_locked)
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill">Dikunci</span>
                    @endif
                </div>
                <h4 class="fw-bold mb-0">{{ $forumDiskusi->topik }}</h4>
            </div>

            {{-- Kontrol Moderasi (khusus Dosen pengampu / Admin) --}}
            @if($canManage)
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <form method="POST" action="{{ route('forum.pin', [$mataKuliah, $forumDiskusi]) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                            {{ $forumDiskusi->is_pinned ? 'Lepas Sematan' : 'Sematkan' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('forum.lock', [$mataKuliah, $forumDiskusi]) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                            {{ $forumDiskusi->is_locked ? 'Buka Kunci' : 'Kunci Forum' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('forum.destroy', [$mataKuliah, $forumDiskusi]) }}" onsubmit="return confirm('Hapus forum diskusi ini beserta seluruh tanggapannya?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus Forum</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Identitas pembuat forum (Dosen/Admin) --}}
        <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                 style="width: 38px; height: 38px; font-size: 0.9rem; background-color: {{ $forumDiskusi->pembuat->isDosen() ? '#ed1e28' : '#18212f' }};">
                {{ strtoupper(substr($forumDiskusi->pembuat->name, 0, 1)) }}
            </div>
            <div class="small lh-sm">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-bold text-dark">{{ $forumDiskusi->pembuat->name }}</span>
                    <span class="badge rounded-pill {{ $forumDiskusi->pembuat->isDosen() ? 'bg-danger-subtle text-danger' : 'bg-dark text-white' }}" style="font-size: 0.7rem;">
                        {{ $forumDiskusi->pembuat->role_badge }}
                    </span>
                </div>
                <div class="text-muted mt-1">
                    {{ $forumDiskusi->pembuat->identifier_label }}: {{ $forumDiskusi->pembuat->username }} &bull;
                    {{ $forumDiskusi->created_at->translatedFormat('l, d F Y H:i') }}
                </div>
            </div>
        </div>

        <div class="text-dark mb-3" style="white-space: pre-line; line-height: 1.65;">{{ $forumDiskusi->deskripsi }}</div>

        {{-- Referensi Materi Minggu Terkait --}}
        @if($materiMinggu->isNotEmpty())
            <div class="bg-light border rounded-3 p-3 mt-3">
                <div class="small fw-bold text-dark mb-2">Materi Acuan ({{ $forumDiskusi->minggu_label }})</div>
                <div class="d-flex flex-column gap-2">
                    @foreach($materiMinggu as $materi)
                        <div class="d-flex justify-content-between align-items-center gap-2 small">
                            <div>
                                <span class="badge bg-primary-subtle text-primary me-1">Materi</span>
                                <span class="fw-semibold text-dark">{{ $materi->judul_materi }}</span>
                                @if($materi->deskripsi)
                                    <span class="text-muted">&mdash; {{ $materi->deskripsi }}</span>
                                @endif
                            </div>
                            @if($materi->file_path)
                                <a href="{{ route('materi.download', $materi) }}" class="btn btn-sm btn-outline-secondary rounded-pill flex-shrink-0">Unduh</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

{{-- P013: Daftar Tanggapan Mahasiswa & Jawaban Dosen --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Tanggapan &amp; Diskusi ({{ $forumDiskusi->posts->count() }})</h6>
    <a href="{{ route('forum.index', $mataKuliah) }}" class="small text-danger text-decoration-none fw-semibold">&larr; Kembali ke Daftar Forum</a>
</div>

<div class="d-flex flex-column gap-3 mb-4">
    @forelse($forumDiskusi->posts as $post)
        <div id="post-{{ $post->id }}" class="card border-0 shadow-sm rounded-4 {{ $post->pengirim->isDosen() ? 'border-start border-4 border-danger' : '' }}">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                             style="width: 34px; height: 34px; font-size: 0.85rem; background-color: {{ $post->pengirim->isDosen() ? '#ed1e28' : ($post->pengirim->isAdmin() ? '#18212f' : '#64748b') }};">
                            {{ strtoupper(substr($post->pengirim->name, 0, 1)) }}
                        </div>
                        <div class="small lh-sm">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold text-dark">{{ $post->pengirim->name }}</span>
                                <span class="badge rounded-pill {{ $post->pengirim->isDosen() ? 'bg-danger-subtle text-danger' : ($post->pengirim->isAdmin() ? 'bg-dark text-white' : 'bg-light text-secondary border') }}" style="font-size: 0.68rem;">
                                    {{ $post->pengirim->isDosen() ? 'Jawaban Dosen' : $post->pengirim->role_badge }}
                                </span>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.78rem;">
                                {{ $post->waktu_post->translatedFormat('d M Y, H:i') }} &bull; {{ $post->waktu_post->diffForHumans() }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        @unless($forumDiskusi->is_locked)
                            <button type="button"
                                    class="btn btn-sm btn-light border rounded-pill btn-reply-post"
                                    data-post-id="{{ $post->id }}"
                                    data-author-name="{{ $post->pengirim->name }}">
                                {{ $canManage ? 'Jawab' : 'Balas' }}
                            </button>
                        @endunless

                        @if($post->canBeDeletedBy(Auth::user()))
                            <form method="POST" action="{{ route('forum.post.destroy', [$mataKuliah, $forumDiskusi, $post]) }}" onsubmit="return confirm('Hapus pesan ini dari forum diskusi?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">
                                    {{ (int) $post->pengirim_id === (int) Auth::id() ? 'Hapus' : 'Hapus (Moderasi)' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($post->parent)
                    <div class="bg-light border-start border-3 border-danger rounded-3 px-3 py-2 mb-2 small">
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">
                            Menanggapi {{ $post->parent->pengirim->name ?? 'Pengguna' }}:
                        </div>
                        <div class="text-secondary text-truncate">{{ \Illuminate\Support\Str::limit($post->parent->isi_pesan, 140) }}</div>
                    </div>
                @endif

                <div class="text-dark mt-2" style="white-space: pre-line; line-height: 1.6;">{{ $post->isi_pesan }}</div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted small">
            {{ $canManage
                ? 'Belum ada mahasiswa yang mengisi tanggapan pada forum minggu ini.'
                : 'Belum ada tanggapan pada forum minggu ini. Silakan isi tanggapan Anda sesuai materi ' . $forumDiskusi->minggu_label . '!' }}
        </div>
    @endforelse
</div>

{{-- Form Isi Tanggapan (Mahasiswa) / Jawaban Opsional (Dosen) --}}
<div class="card border-0 shadow-sm rounded-4" id="form-balasan">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-1">
            {{ $canManage
                ? 'Jawab / Tanggapi Diskusi (Opsional)'
                : 'Isi Tanggapan Diskusi (' . $forumDiskusi->minggu_label . ')' }}
        </h6>
        <p class="text-muted small mb-3">
            {{ $canManage
                ? 'Sebagai dosen, Anda dapat menjawab atau memberi masukan terhadap tanggapan mahasiswa jika diperlukan.'
                : 'Tuliskan tanggapan, pemahaman, atau pertanyaan Anda sesuai materi ' . $forumDiskusi->minggu_label . '.' }}
        </p>

        @if($forumDiskusi->is_locked)
            <div class="alert alert-secondary rounded-3 small mb-0">
                Forum diskusi ini telah dikunci. Tanggapan baru tidak dapat dikirim.
            </div>
        @else
            <form id="formKirimPost" method="POST" action="{{ route('forum.post.store', [$mataKuliah, $forumDiskusi]) }}">
                @csrf
                <input type="hidden" name="parent_id" id="replyParentId" value="{{ old('parent_id') }}">

                <div id="replyIndicator" class="alert alert-light border rounded-3 py-2 px-3 mb-3 small d-none justify-content-between align-items-center">
                    <span>Menanggapi pesan dari <strong id="replyAuthorLabel"></strong></span>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" id="btnCancelReply">Batal</button>
                </div>

                <div class="mb-3">
                    <label for="isiPesanInput" class="form-label small fw-semibold">
                        {{ $canManage ? 'Jawaban / Tanggapan Anda' : 'Tanggapan Anda' }} <span class="text-danger">*</span>
                    </label>
                    <textarea id="isiPesanInput" name="isi_pesan" rows="4"
                              class="form-control @error('isi_pesan') is-invalid @enderror"
                              placeholder="{{ $canManage ? 'Tulis jawaban atau umpan balik Anda di sini (opsional)...' : 'Tulis tanggapan Anda sesuai materi ' . $forumDiskusi->minggu_label . '...' }}" required>{{ old('isi_pesan') }}</textarea>
                    @error('isi_pesan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">
                        {{ $canManage ? 'Kirim Jawaban' : 'Kirim Tanggapan' }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const parentIdInput = document.getElementById('replyParentId');
    const indicator = document.getElementById('replyIndicator');
    const authorLabel = document.getElementById('replyAuthorLabel');
    const btnCancelReply = document.getElementById('btnCancelReply');
    const textarea = document.getElementById('isiPesanInput');
    const form = document.getElementById('formKirimPost');
    const offlineAlert = document.getElementById('postOfflineAlert');
    const draftKey = 'lms_forum_post_draft_{{ $forumDiskusi->id }}';

    document.querySelectorAll('.btn-reply-post').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!parentIdInput || !textarea) return;
            parentIdInput.value = btn.dataset.postId;
            authorLabel.textContent = btn.dataset.authorName;
            indicator.classList.remove('d-none');
            indicator.classList.add('d-flex');
            textarea.focus();
            textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    if (btnCancelReply) {
        btnCancelReply.addEventListener('click', () => {
            parentIdInput.value = '';
            indicator.classList.add('d-none');
            indicator.classList.remove('d-flex');
        });
    }

    if (textarea) {
        const savedDraft = localStorage.getItem(draftKey);
        if (savedDraft && !textarea.value) {
            textarea.value = savedDraft;
        }
    }

    if (form && textarea) {
        form.addEventListener('submit', (e) => {
            if (!navigator.onLine) {
                e.preventDefault();
                localStorage.setItem(draftKey, textarea.value);
                offlineAlert.classList.remove('d-none');
                offlineAlert.classList.add('d-flex');
                offlineAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                localStorage.removeItem(draftKey);
            }
        });
    }
});
</script>
@endpush
