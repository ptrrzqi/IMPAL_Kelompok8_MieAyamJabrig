@extends('layouts.app')

@section('title', __('lms.dashboard.page_title'))

@section('content')
<div class="row g-4">
    <!-- Welcome Hero Banner -->
    <div class="col-12">
        <div class="p-4 p-md-5 rounded-4 text-white shadow-sm position-relative overflow-hidden"
             style="background: linear-gradient(135deg, #ed1e28 0%, #b8141d 55%, #74080d 100%);">
            <!-- Decorative SVG Circles -->
            <svg class="position-absolute end-0 top-0 h-100 opacity-25 d-none d-md-block" style="pointer-events: none;" viewBox="0 0 400 400">
                <circle cx="300" cy="200" r="180" stroke="white" stroke-width="2" fill="none" />
                <circle cx="300" cy="200" r="120" stroke="white" stroke-width="1.5" fill="none" />
                <circle cx="300" cy="200" r="60" stroke="white" stroke-width="1" fill="none" />
            </svg>

            <div class="position-relative" style="z-index: 1; max-width: 700px;">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill text-white mb-3" style="background-color: rgba(255,255,255,0.2); font-size: 0.75rem; letter-spacing: 0.5px; font-weight: 600;">
                    <span class="rounded-circle bg-white" style="width: 6px; height: 6px;"></span>
                    {{ __('lms.dashboard.auth_badge', ['role' => strtoupper($user->role_badge)]) }}
                </div>
                <h1 class="display-6 fw-bold mb-2">{{ __('lms.dashboard.welcome', ['name' => $user->name]) }}</h1>
                <p class="lead mb-0 text-white text-opacity-90" style="font-size: 1rem;">
                    {{ __('lms.dashboard.welcome_desc') }}
                </p>
            </div>
        </div>
    </div>

    <!-- User Profile & Academic Identity Info -->
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: #1e293b;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ed1e28" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    {{ __('lms.dashboard.account_info') }}
                </h5>

                <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                    <div class="rounded-4 text-white d-flex align-items-center justify-content-center fw-bold fs-4 shadow-sm"
                         style="width: 60px; height: 60px; background: linear-gradient(135deg, #ed1e28, #9b0f15);">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="fw-bold text-dark">{{ $user->name }}</div>
                        <span class="badge rounded-pill fw-semibold mt-1" style="background-color: #fee2e2; color: #ed1e28;">
                            {{ $user->role_badge }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2.5 small">
                    <div class="d-flex justify-content-between py-1 border-bottom border-light">
                        <span class="text-muted">{{ $user->identifier_label }}</span>
                        <span class="fw-semibold text-dark">{{ $user->username }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom border-light">
                        <span class="text-muted">{{ __('lms.dashboard.email_label') }}</span>
                        <span class="fw-semibold text-dark text-truncate" style="max-width: 180px;" title="{{ $user->email }}">{{ $user->email }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom border-light">
                        <span class="text-muted">{{ __('lms.dashboard.prodi_label') }}</span>
                        <span class="fw-semibold text-dark">{{ $user->prodi ?? 'LMS Portal' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom border-light">
                        <span class="text-muted">{{ __('lms.dashboard.status_label') }}</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">{{ __('lms.dashboard.status_active') }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">{{ __('lms.dashboard.login_time') }}</span>
                        <span class="fw-medium text-dark">{{ now()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Quick Logout Action -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100 rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        {{ __('lms.dashboard.logout_full') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('dashboard._courses')

    <!-- Pengingat Deadline Tugas (di bawah bagian Mata Kuliah) -->
    <div class="col-12">
        <section class="bg-white border border-secondary-subtle rounded-4 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                <h6 class="fw-bold mb-0 text-dark">{{ __('lms.dashboard.upcoming_deadlines') }}</h6>
                <a href="{{ route('kalender.index') }}" class="small fw-semibold text-danger text-decoration-none">
                    {{ __('lms.dashboard.view_calendar') }}
                </a>
            </div>

            @if($tugasTerdekat->isNotEmpty())
                <div class="p-4">
                    <div class="row g-3">
                        @foreach($tugasTerdekat->groupBy('matakuliah_id') as $daftarTugas)
                            @php $mk = $daftarTugas->first()->mataKuliah; @endphp
                            <div class="col-12 col-md-6">
                                <div class="border border-secondary-subtle rounded-3 h-100 overflow-hidden bg-white">
                                    <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center gap-2">
                                        <a href="{{ route('matakuliah.show', $mk) }}" class="fw-semibold small text-dark text-decoration-none text-truncate">
                                            {{ $mk->kode_mk }} {{ $mk->nama_mk }}
                                        </a>
                                        <span class="small text-secondary text-nowrap">{{ $daftarTugas->count() }} {{ __('lms.course.assignments') }}</span>
                                    </div>
                                    <div class="list-group list-group-flush">
                                        @foreach($daftarTugas as $t)
                                            <a href="{{ route('tugas.show', $t) }}" class="list-group-item list-group-item-action px-3 py-2.5 d-flex justify-content-between align-items-center gap-2">
                                                <span class="small fw-medium text-dark text-truncate">{{ $t->judul_tugas }}</span>
                                                <time class="small text-danger text-nowrap" datetime="{{ $t->deadline->toIso8601String() }}">
                                                    {{ $t->deadline->setTimezone('Asia/Jakarta')->translatedFormat('d M, H:i') }} WIB
                                                </time>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="px-4 py-4 text-center text-secondary small">
                    {{ __('lms.dashboard.no_upcoming_deadlines') }}
                </div>
            @endif
        </section>
    </div>

    <!-- N002: Ringkasan Notifikasi & Pengingat Terbaru (FR-02) -->
    <div class="col-12" id="ringkasan-notifikasi">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ed1e28" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <h5 class="fw-bold mb-0" style="color: #1e293b;">{{ __('lms.notification.dashboard_title') }}</h5>
                        @if(($unreadNotifikasi ?? 0) > 0)
                            <span class="badge rounded-pill" style="background-color: #fee2e2; color: #ed1e28;">
                                {{ __('lms.notification.unread_badge', ['count' => $unreadNotifikasi]) }}
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($user->isAdmin())
                            <a href="{{ route('admin.notifikasi.log') }}" class="btn btn-sm btn-outline-secondary rounded-pill fw-semibold">
                                {{ __('lms.notification.admin_log_btn') }}
                            </a>
                        @endif
                        <a href="{{ route('notifikasi.index') }}" class="btn btn-sm btn-outline-danger rounded-pill fw-semibold">
                            {{ __('lms.notification.view_all') }}
                        </a>
                    </div>
                </div>

                @forelse($notifikasiTerbaru as $notif)
                    <a href="{{ route('notifikasi.show', $notif) }}"
                       class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 p-3 rounded-3 text-decoration-none border mb-2 {{ $notif->sudah_dibaca ? 'bg-white border-light-subtle' : 'border-danger-subtle' }}"
                       @unless($notif->sudah_dibaca) style="background-color: #fff5f5;" @endunless>
                        <div class="d-flex align-items-start gap-2.5">
                            <span class="rounded-circle flex-shrink-0 mt-1.5"
                                  style="width: 8px; height: 8px; background-color: {{ $notif->sudah_dibaca ? '#cbd5e1' : '#ed1e28' }};"></span>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="badge rounded-pill {{ $notif->kategori_badge_class }}" style="font-size: 0.7rem;">
                                        {{ $notif->kategori_label }}
                                    </span>
                                    @if($notif->mataKuliah)
                                        <span class="text-muted small">{{ $notif->mataKuliah->nama_mk }}</span>
                                    @endif
                                    @unless($notif->sudah_dibaca)
                                        <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;">{{ __('lms.notification.new_badge') }}</span>
                                    @endunless
                                </div>
                                <div class="fw-semibold text-dark">{{ $notif->judul }}</div>
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($notif->isi_pesan, 130) }}</div>
                            </div>
                        </div>
                        <div class="text-md-end flex-shrink-0 small text-muted">
                            {{ $notif->waktu_dikirim->diffForHumans() }}
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-4 small">
                        {{ __('lms.notification.empty_dashboard') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
