<?php

namespace Tests\Feature;

use App\Models\Kalender;
use App\Models\MataKuliah;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-03 Kalender (K001–K005).
 */
class KalenderTest extends TestCase
{
    use RefreshDatabase;

    private User $mhs;
    private User $mhs2;
    private User $mhsBaru;
    private User $dosen1;
    private User $dosen2;
    private User $admin;
    private MataKuliah $impal;
    private MataKuliah $web;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        ]);
        $this->seed(DatabaseSeeder::class);

        $this->mhs     = User::where('username', '103012400346')->first();
        $this->mhs2    = User::where('username', '103012400417')->first(); // hanya CSG3H3 & CSG3J3
        $this->mhsBaru = User::where('username', '103012400022')->first(); // belum terdaftar MK
        $this->dosen1  = User::where('username', '19850101201012')->first();
        $this->dosen2  = User::where('username', '19900215201503')->first();
        $this->admin   = User::where('username', 'admin.lms')->first();
        $this->impal   = MataKuliah::where('kode_mk', 'CSG3H3')->first();
        $this->web     = MataKuliah::where('kode_mk', 'CSG3I3')->first();
    }

    public function test_mahasiswa_sees_enrolled_course_events_tasks_and_global_events(): void
    {
        $this->actingAs($this->mhs2)->get('/kalender')
            ->assertOk()
            ->assertSee('Demo &amp; Pengujian Aplikasi', false)
            ->assertSee('Evaluasi Perkuliahan')
            ->assertSee('Tugas 2: Arsitektur Boundary-Control-Entity')
            ->assertDontSee('Tugas 2: Routing'); // CSG3I3 tidak diikuti mhs2
    }

    public function test_empty_state_shown_when_no_events_for_filter(): void
    {
        $this->actingAs($this->mhsBaru)->get('/kalender?jenis=tugas')
            ->assertOk()
            ->assertSee('Tidak ada jadwal atau tugas terdaftar')
            ->assertSee('Tidak ada Tugas');
    }

    public function test_admin_can_create_update_and_delete_global_event(): void
    {
        $this->actingAs($this->admin)->post('/kalender', [
            'judul_event'     => 'Libur Nasional',
            'jenis_kegiatan'  => 'event_global',
            'matakuliah_id'   => null,
            'tanggal_mulai'   => now()->addDays(2)->format('Y-m-d\T08:00'),
            'tanggal_selesai' => now()->addDays(2)->format('Y-m-d\T17:00'),
            'deskripsi'       => 'Hari libur bersama.',
        ])->assertSessionHas('success');

        $event = Kalender::where('judul_event', 'Libur Nasional')->firstOrFail();
        $this->assertNull($event->matakuliah_id);

        $this->actingAs($this->admin)->patch("/kalender/{$event->id}", [
            'judul_event'     => 'Libur Nasional (Update)',
            'jenis_kegiatan'  => 'event_global',
            'matakuliah_id'   => null,
            'tanggal_mulai'   => now()->addDays(2)->format('Y-m-d\T08:00'),
            'tanggal_selesai' => now()->addDays(2)->format('Y-m-d\T18:00'),
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('kalender', ['id' => $event->id, 'judul_event' => 'Libur Nasional (Update)']);

        $this->actingAs($this->admin)->delete("/kalender/{$event->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('kalender', ['id' => $event->id]);
    }

    public function test_dosen_can_manage_own_course_event_but_not_global_or_other_course(): void
    {
        // Boleh untuk MK sendiri
        $this->actingAs($this->dosen1)->post('/kalender', [
            'judul_event'     => 'Asistensi IMPAL',
            'jenis_kegiatan'  => 'lainnya',
            'matakuliah_id'   => $this->impal->id,
            'tanggal_mulai'   => now()->addDays(3)->format('Y-m-d\T13:00'),
            'tanggal_selesai' => now()->addDays(3)->format('Y-m-d\T15:00'),
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('kalender', ['judul_event' => 'Asistensi IMPAL']);

        // Tidak boleh membuat event global
        $this->actingAs($this->dosen1)->post('/kalender', [
            'judul_event'     => 'Global Ilegal',
            'jenis_kegiatan'  => 'event_global',
            'tanggal_mulai'   => now()->addDays(3)->format('Y-m-d\T09:00'),
            'tanggal_selesai' => now()->addDays(3)->format('Y-m-d\T10:00'),
        ])->assertForbidden();

        // Tidak boleh mengubah event MK dosen lain
        $eventImpal = Kalender::where('judul_event', 'Asistensi IMPAL')->firstOrFail();
        $this->actingAs($this->dosen2)->delete("/kalender/{$eventImpal->id}")->assertForbidden();
    }

    public function test_mahasiswa_cannot_create_or_delete_event(): void
    {
        $this->actingAs($this->mhs)->post('/kalender', [
            'judul_event'     => 'Event Mahasiswa',
            'jenis_kegiatan'  => 'ujian',
            'matakuliah_id'   => $this->impal->id,
            'tanggal_mulai'   => now()->addDays(1)->format('Y-m-d\T09:00'),
            'tanggal_selesai' => now()->addDays(1)->format('Y-m-d\T10:00'),
        ])->assertForbidden();

        $event = Kalender::firstOrFail();
        $this->actingAs($this->mhs)->delete("/kalender/{$event->id}")->assertForbidden();
    }

    public function test_validation_rejects_end_before_start(): void
    {
        $this->actingAs($this->admin)->post('/kalender', [
            'judul_event'     => 'Waktu Terbalik',
            'jenis_kegiatan'  => 'event_global',
            'tanggal_mulai'   => now()->addDays(3)->format('Y-m-d\T15:00'),
            'tanggal_selesai' => now()->addDays(3)->format('Y-m-d\T10:00'),
        ])->assertSessionHasErrors('tanggal_selesai');
    }
}
