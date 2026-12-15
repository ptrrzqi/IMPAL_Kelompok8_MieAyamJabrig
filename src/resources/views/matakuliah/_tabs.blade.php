{{-- Navigasi tab di dalam halaman Mata Kuliah: Materi & Tugas | Forum Diskusi --}}
<div class="bg-white rounded-4 shadow-sm p-2 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <ul class="nav nav-pills gap-2">
        <li class="nav-item">
            <a href="{{ route('matakuliah.show', $mataKuliah) }}"
               class="nav-link rounded-pill fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2 {{ request()->routeIs('matakuliah.show') ? 'active bg-danger text-white' : 'text-secondary' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
                <span>Materi &amp; Tugas</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('forum.index', $mataKuliah) }}"
               class="nav-link rounded-pill fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2 {{ request()->routeIs('forum.*') ? 'active bg-danger text-white' : 'text-secondary' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
                <span>Forum Diskusi</span>
                <span class="badge rounded-pill {{ request()->routeIs('forum.*') ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }}">
                    {{ $totalTopik }}
                </span>
            </a>
        </li>
        <li class="nav-item">
            @php
                $zoomBadgeCount = $totalZoom ?? $mataKuliah->zoomMeetings()->count();
            @endphp
            <a href="{{ route('zoom.index', $mataKuliah) }}"
               class="nav-link rounded-pill fw-semibold px-3 py-2 d-inline-flex align-items-center gap-2 {{ request()->routeIs('zoom.*') ? 'active bg-danger text-white' : 'text-secondary' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="23 7 16 12 23 17 23 7"/>
                    <rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>
                </svg>
                <span>{{ __('lms.zoom.tab_title') }}</span>
                <span class="badge rounded-pill {{ request()->routeIs('zoom.*') ? 'bg-white text-danger' : 'bg-primary-subtle text-primary' }}">
                    {{ $zoomBadgeCount }}
                </span>
            </a>
        </li>
    </ul>

    @isset($tabAction)
        <div>{{ $tabAction }}</div>
    @endisset
</div>
