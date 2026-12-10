@extends('layouts.app')

@section('title', 'Kalender')

@push('styles')
<style>
    .cal-table { table-layout: fixed; }
    .cal-cell { height: 108px; vertical-align: top; padding: 6px !important; transition: background-color .15s; }
    .cal-cell:hover { background-color: #f8fafc; }
    .cal-cell.cal-selected { background-color: #fef2f2; box-shadow: inset 0 0 0 2px #ed1e28; }
    .cal-cell.cal-other { background-color: #f8fafc; color: #94a3b8; }
    .cal-pill {
        display: block; font-size: .72rem; line-height: 1.25; padding: 2px 6px;
        border-radius: 6px; color: #fff; text-decoration: none; white-space: nowrap;
        overflow: hidden; text-overflow: ellipsis; border: 0; width: 100%; text-align: left;
    }
    .cal-pill:hover { opacity: .9; color: #fff; }
    .cal-today {
        display: inline-flex; align-items: center; justify-content: center;
        width: 24px; height: 24px; border-radius: 50%; background: #ed1e28; color: #fff; font-weight: 700;
    }
</style>
@endpush

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $namaHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    $todayStr = now()->toDateString();
    $baseFilter = array_filter(['jenis' => $jenis !== 'semua' ? $jenis : null, 'mk' => $mkId]);
@endphp

{{-- Header & Filter --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <h4 class="fw-bold mb-1">Kalender Akademik</h4>
                <p class="text-muted small mb-0">Tenggat tugas, ujian/kuis, dan agenda global dalam satu tampilan.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="btn-group" role="group" aria-label="Navigasi bulan">
                    <a href="{{ route('kalender.index', array_merge($baseFilter, ['bulan' => $prevBulan])) }}" class="btn btn-outline-secondary btn-sm">&lsaquo; Sebelumnya</a>
                    <a href="{{ route('kalender.index', array_merge($baseFilter, ['bulan' => now()->format('Y-m'), 'tanggal' => $todayStr])) }}" class="btn btn-outline-secondary btn-sm">Hari Ini</a>
                    <a href="{{ route('kalender.index', array_merge($baseFilter, ['bulan' => $nextBulan])) }}" class="btn btn-outline-secondary btn-sm">Berikutnya &rsaquo;</a>
                </div>
                @if($canCreate)
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold" onclick="openCreateEventModal('{{ $selectedDate ?? $todayStr }}')">
                        + Tambah Event
                    </button>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('kalender.index') }}" class="row g-2 align-items-center">
            <input type="hidden" name="bulan" value="{{ $bulan->format('Y-m') }}">
            @if($selectedDate)
                <input type="hidden" name="tanggal" value="{{ $selectedDate }}">
            @endif
            <div class="col-12 col-sm-auto">
                <span class="fw-bold fs-5 text-dark me-2">{{ $namaBulan[$bulan->month] }} {{ $bulan->year }}</span>
            </div>
            <div class="col-6 col-sm-auto ms-sm-auto">
                <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter jenis kegiatan">
                    <option value="semua" @selected($jenis === 'semua')>Semua Jenis</option>
                    <option value="tugas" @selected($jenis === 'tugas')>Tenggat Tugas</option>
                    @foreach(\App\Models\Kalender::JENIS as $key => $label)
                        <option value="{{ $key }}" @selected($jenis === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="mk" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter mata kuliah">
                    <option value="">Semua Mata Kuliah</option>
                    @foreach($accessibleCourses as $course)
                        <option value="{{ $course->id }}" @selected($mkId === $course->id)>{{ $course->kode_mk }} — {{ $course->nama_mk }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        {{-- Legenda warna --}}
        <div class="d-flex flex-wrap gap-3 mt-3 pt-3 border-top small text-muted">
            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#ed1e28;"></span>Tenggat Tugas</span>
            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#d97706;"></span>Ujian / Kuis</span>
            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#0f766e;"></span>Event Global</span>
            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#475569;"></span>Lainnya</span>
        </div>
    </div>
</div>

@if($totalEvents === 0)
    {{-- K005: Empty state jika bulan ini tidak ada agenda sama sekali --}}
    <div class="alert alert-light border shadow-sm rounded-4 d-flex align-items-center justify-content-between mb-4">
        <div>
            <strong>Tidak ada jadwal atau tugas terdaftar</strong>
            <span class="text-muted small ms-1">pada {{ $namaBulan[$bulan->month] }} {{ $bulan->year }} untuk filter saat ini.</span>
        </div>
        @if($jenis !== 'semua' || $mkId)
            <a href="{{ route('kalender.index', ['bulan' => $bulan->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary rounded-pill">Reset Filter</a>
        @endif
    </div>
@endif

<div class="row g-4">
    {{-- K001: Kalender Bulanan --}}
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 cal-table">
                    <thead class="table-light text-center small text-muted">
                        <tr>
                            @foreach($namaHari as $h)
                                <th class="py-2 fw-semibold">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weeks as $week)
                            <tr>
                                @foreach($week as $day)
                                    @php
                                        $dateStr  = $day->toDateString();
                                        $inMonth  = $day->month === $bulan->month;
                                        $dayItems = $inMonth ? ($eventsByDate[$dateStr] ?? []) : [];
                                        $isToday  = $dateStr === $todayStr;
                                        $isPicked = $inMonth && $dateStr === $selectedDate;
                                    @endphp
                                    <td class="cal-cell {{ ! $inMonth ? 'cal-other' : '' }} {{ $isPicked ? 'cal-selected' : '' }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            @if($inMonth)
                                                <a href="{{ route('kalender.index', array_merge($baseFilter, ['bulan' => $bulan->format('Y-m'), 'tanggal' => $dateStr])) }}"
                                                   class="text-decoration-none small {{ $isToday ? 'cal-today' : 'fw-semibold text-dark' }}">
                                                    {{ $day->day }}
                                                </a>
                                            @else
                                                <span class="small">{{ $day->day }}</span>
                                            @endif
                                            @if(count($dayItems) > 0)
                                                <span class="badge rounded-pill bg-light text-secondary border" style="font-size:.65rem;">{{ count($dayItems) }}</span>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-column gap-1">
                                            @foreach(array_slice($dayItems, 0, 2) as $ev)
                                                <button type="button"
                                                        class="cal-pill"
                                                        style="background-color: {{ $ev['warna'] }};"
                                                        title="{{ $ev['judul'] }}"
                                                        onclick="openDetailModal(this)"
                                                        data-event="{{ $ev['payload'] }}">
                                                    {{ $ev['judul'] }}
                                                </button>
                                            @endforeach
                                            @if(count($dayItems) > 2)
                                                <a href="{{ route('kalender.index', array_merge($baseFilter, ['bulan' => $bulan->format('Y-m'), 'tanggal' => $dateStr])) }}"
                                                   class="text-muted text-decoration-none" style="font-size:.7rem;">
                                                    +{{ count($dayItems) - 2 }} lainnya
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- K002 (Kalender Harian) & K005 (Tidak ada Tugas) --}}
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                @php
                    $pickedCarbon = $selectedDate ? \Carbon\Carbon::parse($selectedDate) : null;
                @endphp
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="text-muted small">Agenda Harian</div>
                        <h6 class="fw-bold mb-0">
                            @if($pickedCarbon)
                                {{ $pickedCarbon->day }} {{ $namaBulan[$pickedCarbon->month] }} {{ $pickedCarbon->year }}
                            @else
                                Pilih tanggal pada kalender
                            @endif
                        </h6>
                    </div>
                    @if($canCreate && $selectedDate)
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" onclick="openCreateEventModal('{{ $selectedDate }}')">+ Event</button>
                    @endif
                </div>

                @if($selectedDate && count($dailyEvents) > 0)
                    <div class="d-flex flex-column gap-3">
                        @foreach($dailyEvents as $ev)
                            <div class="p-3 rounded-3 border bg-light-subtle" style="border-left: 4px solid {{ $ev['warna'] }} !important;">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill" style="background-color: {{ $ev['warna'] }};">{{ $ev['jenis_label'] }}</span>
                                    <span class="text-muted" style="font-size:.75rem;">
                                        {{ $ev['source'] === 'tugas' ? 'Deadline ' . $ev['mulai']->format('H:i') : $ev['mulai']->format('H:i') . '–' . $ev['selesai']->format('H:i') }}
                                    </span>
                                </div>
                                <div class="fw-semibold text-dark mb-1">{{ $ev['judul'] }}</div>
                                <div class="small text-muted mb-2">
                                    {{ $ev['kode_mk'] ? "{$ev['kode_mk']} — {$ev['nama_mk']}" : $ev['nama_mk'] }}
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2"
                                            onclick="openDetailModal(this)"
                                            data-event="{{ $ev['payload'] }}">
                                        Detail
                                    </button>
                                    @if($ev['url'])
                                        <a href="{{ $ev['url'] }}" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">
                                            {{ $ev['source'] === 'tugas' ? 'Buka Tugas' : 'Buka MK' }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- K005: Halaman / Panel "Tidak ada Tugas" --}}
                    <div class="text-center py-5 text-muted">
                        <div class="fw-semibold text-dark mb-1">Tidak ada Tugas</div>
                        <div class="small">Tidak ada jadwal atau tugas terdaftar pada tanggal ini.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('modals')
{{-- K003: Modal Detail Event / Tugas --}}
<div class="modal fade" id="modalDetailEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span id="detailBadge" class="badge rounded-pill mb-2"></span>
                    <h5 class="modal-title fw-bold" id="detailJudul"></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="small text-muted mb-2" id="detailMk"></div>
                <div class="p-3 bg-light rounded-3 small mb-3">
                    <div><strong>Mulai / Tenggat:</strong> <span id="detailMulai"></span></div>
                    <div id="detailSelesaiRow"><strong>Selesai:</strong> <span id="detailSelesai"></span></div>
                </div>
                <p class="small text-dark mb-0" id="detailDeskripsi"></p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-between">
                <div class="d-flex gap-2" id="detailManageActions" style="display:none !important;">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="detailEditBtn">Edit</button>
                    <form method="POST" id="detailDeleteForm" onsubmit="return confirm('Hapus event ini dari kalender?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus</button>
                    </form>
                </div>
                <div class="d-flex gap-2 ms-auto">
                    <a href="#" id="detailLinkBtn" class="btn btn-sm btn-danger rounded-pill" style="display:none;">Buka Halaman</a>
                    <button type="button" class="btn btn-sm btn-light rounded-pill" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canCreate)
{{-- K004: Modal Tambah / Edit Event --}}
<div class="modal fade" id="modalFormEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('kalender.store') }}" id="formEvent" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <input type="hidden" name="_method" id="formEventMethod" value="POST">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="formEventTitle">Tambah Event Kalender</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-0 d-flex flex-column gap-3">
                <div>
                    <label class="form-label small fw-semibold" for="evJudul">Judul Event</label>
                    <input type="text" id="evJudul" name="judul_event" class="form-control" required maxlength="255" placeholder="Contoh: Kuis Minggu 5 / Pekan UTS">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="evJenis">Jenis Kegiatan</label>
                        <select id="evJenis" name="jenis_kegiatan" class="form-select" onchange="toggleGlobalCourse()">
                            @foreach(\App\Models\Kalender::JENIS as $key => $label)
                                @if($key !== 'event_global' || $user->isAdmin())
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6" id="evMkWrap">
                        <label class="form-label small fw-semibold" for="evMk">Mata Kuliah</label>
                        <select id="evMk" name="matakuliah_id" class="form-select" @if($user->isDosen()) required @endif>
                            @if($user->isAdmin())
                                <option value="">— Global (Semua Pengguna) —</option>
                            @endif
                            @foreach($manageableCourses as $course)
                                <option value="{{ $course->id }}">{{ $course->kode_mk }} — {{ $course->nama_mk }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="evMulai">Tanggal &amp; Waktu Mulai</label>
                        <input type="datetime-local" id="evMulai" name="tanggal_mulai" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="evSelesai">Tanggal &amp; Waktu Selesai</label>
                        <input type="datetime-local" id="evSelesai" name="tanggal_selesai" class="form-control" required>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold" for="evDeskripsi">Deskripsi</label>
                    <textarea id="evDeskripsi" name="deskripsi" rows="3" class="form-control" placeholder="Keterangan lokasi, tautan, atau catatan tambahan..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    let currentDetailEvent = null;

    function openDetailModal(btn) {
        const ev = JSON.parse(btn.dataset.event);
        currentDetailEvent = ev;

        const badge = document.getElementById('detailBadge');
        badge.textContent = ev.jenis_label;
        badge.style.backgroundColor = ev.warna;

        document.getElementById('detailJudul').textContent = ev.judul;
        document.getElementById('detailMk').textContent = ev.kode_mk ? `${ev.kode_mk} — ${ev.nama_mk}` : ev.nama_mk;
        document.getElementById('detailMulai').textContent = ev.mulai_label;
        document.getElementById('detailSelesai').textContent = ev.selesai_label;
        document.getElementById('detailSelesaiRow').style.display = ev.source === 'tugas' ? 'none' : 'block';
        document.getElementById('detailDeskripsi').textContent = ev.deskripsi || 'Tidak ada deskripsi tambahan.';

        const linkBtn = document.getElementById('detailLinkBtn');
        if (ev.url) {
            linkBtn.href = ev.url;
            linkBtn.textContent = ev.source === 'tugas' ? 'Buka Halaman Tugas' : 'Buka Mata Kuliah';
            linkBtn.style.display = 'inline-block';
        } else {
            linkBtn.style.display = 'none';
        }

        const manageBox = document.getElementById('detailManageActions');
        if (ev.can_manage && ev.delete_url) {
            manageBox.style.removeProperty('display');
            document.getElementById('detailDeleteForm').action = ev.delete_url;
            document.getElementById('detailEditBtn').onclick = () => openEditEventModal(ev);
        } else {
            manageBox.setAttribute('style', 'display:none !important;');
        }

        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailEvent')).show();
    }

    function toggleGlobalCourse() {
        const jenisEl = document.getElementById('evJenis');
        const mkEl = document.getElementById('evMk');
        const wrap = document.getElementById('evMkWrap');
        if (!jenisEl || !mkEl || !wrap) return;
        const isGlobal = jenisEl.value === 'event_global';
        wrap.style.display = isGlobal ? 'none' : 'block';
        if (isGlobal) mkEl.value = '';
    }

    function openCreateEventModal(dateStr) {
        const form = document.getElementById('formEvent');
        if (!form) return;
        form.action = @json(route('kalender.store'));
        document.getElementById('formEventMethod').value = 'POST';
        document.getElementById('formEventTitle').textContent = 'Tambah Event Kalender';
        document.getElementById('evJudul').value = '';
        document.getElementById('evDeskripsi').value = '';
        document.getElementById('evMulai').value = `${dateStr}T09:00`;
        document.getElementById('evSelesai').value = `${dateStr}T10:30`;
        toggleGlobalCourse();
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalFormEvent')).show();
    }

    function openEditEventModal(ev) {
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailEvent')).hide();
        const form = document.getElementById('formEvent');
        if (!form) return;
        form.action = ev.update_url;
        document.getElementById('formEventMethod').value = 'PATCH';
        document.getElementById('formEventTitle').textContent = 'Edit Event Kalender';
        document.getElementById('evJudul').value = ev.judul;
        document.getElementById('evJenis').value = ev.jenis;
        document.getElementById('evMk').value = ev.matakuliah_id || '';
        document.getElementById('evMulai').value = ev.mulai_input;
        document.getElementById('evSelesai').value = ev.selesai_input;
        document.getElementById('evDeskripsi').value = ev.deskripsi || '';
        toggleGlobalCourse();
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalFormEvent')).show();
    }
</script>
@endpush
