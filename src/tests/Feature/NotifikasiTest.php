<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use App\Services\NotifikasiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * FR-02 Notifikasi (N001 - N005): Mahasiswa, Dosen, Pengingat Deadline, dan Log Admin.
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $mhs1;

    private User $mhs2;

    private User $mhsBaru;

    private User $dosen1;

    private User $admin;

    private MataKuliah $impal;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutMiddleware([
            PreventRequestForgery::class,
            ValidateCsrfToken::class,
        ]);
        $this->seed(DatabaseSeeder::class);

        $this->mhs1 = User::where('username', '103012400346')->firstOrFail();
        $this->mhs2 = User::where('username', '103012400417')->firstOrFail();
        $this->mhsBaru = User::where('username', '103012400022')->firstOrFail();
        $this->dosen1 = User::where('username', '19850101201012')->firstOrFail();
        $this->admin = User::where('username', 'admin.lms')->firstOrFail();
        $this->impal = MataKuliah::where('kode_mk', 'CSG3H3')->firstOrFail();
    }

    public function test_tambah_tugas_mengirim_notifikasi_ke_mahasiswa_terdaftar_dan_konfirmasi_dosen(): void
    {
        $this->actingAs($this->dosen1)->post(route('tugas.store', $this->impal), [
            'minggu_ke' => 6,
            'judul_tugas' => 'Tugas 6: Pengujian Sistem',
            'deskripsi' => 'Buat skenario pengujian.',
            'waktu_buka' => now()->toDateTimeString(),
            'deadline' => now()->addDays(7)->toDateTimeString(),
        ])->assertSessionHas('success');

        $tugas = Tugas::where('judul_tugas', 'Tugas 6: Pengujian Sistem')->firstOrFail();

        // Mahasiswa terdaftar pada IMPAL menerima notifikasi
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs1->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
            'status_kirim' => Notifikasi::STATUS_BERHASIL,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs2->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
            'status_kirim' => Notifikasi::STATUS_BERHASIL,
        ]);

        // Mahasiswa yang tidak terdaftar tidak menerima notifikasi
        $this->assertDatabaseMissing('notifikasi', [
            'user_id' => $this->mhsBaru->id,
            'tugas_id' => $tugas->id,
        ]);

        // Dosen pembuat menerima konfirmasi
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->dosen1->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
            'status_kirim' => Notifikasi::STATUS_BERHASIL,
        ]);
    }

    public function test_pengumpulan_tugas_hanya_mengirim_konfirmasi_ke_mahasiswa_tanpa_spam_dosen(): void
    {
        $tugas = $this->impal->tugas()->where('minggu_ke', 2)->firstOrFail();
        $jumlahNotifDosenSebelum = Notifikasi::where('user_id', $this->dosen1->id)->count();

        $this->actingAs($this->mhs1)->post(route('pengumpulan.store', $tugas), [
            'file' => UploadedFile::fake()->create('jawaban_m2.pdf', 120, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs1->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_PENGUMPULAN,
            'status_kirim' => Notifikasi::STATUS_BERHASIL,
        ]);

        // Inbox dosen tidak bertambah saat mahasiswa submit
        $this->assertSame($jumlahNotifDosenSebelum, Notifikasi::where('user_id', $this->dosen1->id)->count());
    }

    public function test_penilaian_dan_materi_baru_mengirim_notifikasi(): void
    {
        $tugas = $this->impal->tugas()->where('minggu_ke', 2)->firstOrFail();
        $this->actingAs($this->mhs1)->post(route('pengumpulan.store', $tugas), [
            'file' => UploadedFile::fake()->create('jawaban.pdf', 80, 'application/pdf'),
        ]);
        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('mahasiswa_id', $this->mhs1->id)
            ->firstOrFail();

        $this->actingAs($this->dosen1)->patch(route('pengumpulan.nilai', $pengumpulan), [
            'nilai' => 95,
            'feedback' => 'Sangat rapi dan lengkap.',
        ])->assertSessionHas('success');

        $notifNilai = Notifikasi::where('user_id', $this->mhs1->id)
            ->where('tugas_id', $tugas->id)
            ->where('kategori', Notifikasi::KATEGORI_PENILAIAN)
            ->first();

        $this->assertNotNull($notifNilai);
        $this->assertStringContainsString('95', $notifNilai->isi_pesan);
        $this->assertStringContainsString('Sangat rapi dan lengkap.', $notifNilai->isi_pesan);

        // Upload materi baru memicu notifikasi kategori materi ke mahasiswa terdaftar
        $this->actingAs($this->dosen1)->post(route('materi.store', $this->impal), [
            'minggu_ke' => 6,
            'judul_materi' => 'Materi 6: CI/CD Pipeline',
            'file' => UploadedFile::fake()->create('cicd.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs1->id,
            'matakuliah_id' => $this->impal->id,
            'kategori' => Notifikasi::KATEGORI_MATERI,
            'judul' => 'Materi Baru: Materi 6: CI/CD Pipeline',
        ]);
    }

    public function test_pengingat_deadline_h3_dan_h1_tidak_terduplikasi_dan_skip_yang_sudah_dikumpulkan(): void
    {
        // Buat tugas dengan deadline H-1 (12 jam lagi)
        $tugasH1 = $this->impal->tugas()->create([
            'minggu_ke' => 7,
            'judul_tugas' => 'Tugas H1 Mendesak',
            'deskripsi' => 'Kumpulkan segera.',
            'waktu_buka' => now()->subDay(),
            'deadline' => now()->addHours(12),
        ]);

        // mhs1 sudah mengumpulkan tugasH1, mhs2 belum
        PengumpulanTugas::create([
            'tugas_id' => $tugasH1->id,
            'mahasiswa_id' => $this->mhs1->id,
            'file_tugas' => 'pengumpulan/dummy.pdf',
            'nama_file' => 'dummy.pdf',
            'waktu_kumpul' => now(),
        ]);

        // Buka dashboard berkali-kali oleh mhs1, mhs2, dan dosen1
        $this->actingAs($this->mhs1)->get('/dashboard')->assertOk();
        $this->actingAs($this->mhs2)->get('/dashboard')->assertOk();
        $this->actingAs($this->mhs2)->get('/dashboard')->assertOk();
        $this->actingAs($this->mhs2)->get(route('notifikasi.index'))->assertOk();
        $this->actingAs($this->dosen1)->get('/dashboard')->assertOk();
        $this->actingAs($this->dosen1)->get('/dashboard')->assertOk();

        // mhs1 TIDAK mendapat pengingat H-1 karena sudah mengumpulkan
        $this->assertDatabaseMissing('notifikasi', [
            'unique_key' => "deadline:{$tugasH1->id}:{$this->mhs1->id}:h1",
        ]);

        // mhs2 mendapat TEPAT 1 pengingat H-1 (tidak duplikat meski refresh 3x)
        $this->assertSame(1, Notifikasi::where('unique_key', "deadline:{$tugasH1->id}:{$this->mhs2->id}:h1")->count());

        // dosen1 mendapat TEPAT 1 pengingat ringkas H-1 berisi progres pengumpulan (1 dari 2)
        $notifDosen = Notifikasi::where('unique_key', "deadline:dosen:{$tugasH1->id}:{$this->dosen1->id}:h1")->get();
        $this->assertCount(1, $notifDosen);
        $this->assertStringContainsString('1 dari 2 mahasiswa sudah mengumpulkan', $notifDosen->first()->isi_pesan);

        // Jalankan Artisan command tidak membuat duplikat baru
        $this->artisan('notifikasi:cek-deadline')->assertSuccessful();
        $this->assertSame(1, Notifikasi::where('unique_key', "deadline:{$tugasH1->id}:{$this->mhs2->id}:h1")->count());
    }

    public function test_badge_unread_berkurang_saat_dibuka_ditandai_dibaca_dan_tandai_semua(): void
    {
        // Trigger halaman notifikasi pertama kali agar pengingat deadline sudah terhitung
        $this->actingAs($this->mhs1)->get(route('notifikasi.index'))->assertOk();

        $unreadAwal = Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->count();
        $this->assertGreaterThanOrEqual(2, $unreadAwal);

        // Badge di navbar sesuai jumlah unread
        $this->actingAs($this->mhs1)->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('data-unread-count="'.$unreadAwal.'"', false);

        // Buka detail notifikasi (N004) otomatis mengubah sudah_dibaca = true
        $notifPertama = Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->firstOrFail();
        $this->actingAs($this->mhs1)->get(route('notifikasi.show', $notifPertama))
            ->assertOk()
            ->assertSee($notifPertama->judul);

        $this->assertTrue($notifPertama->refresh()->sudah_dibaca);
        $this->assertSame($unreadAwal - 1, Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->count());

        // Tandai dibaca satuan via PATCH
        $notifKedua = Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->firstOrFail();
        $this->actingAs($this->mhs1)->patch(route('notifikasi.read', $notifKedua))
            ->assertSessionHas('success');
        $this->assertTrue($notifKedua->refresh()->sudah_dibaca);
        $this->assertSame($unreadAwal - 2, Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->count());

        // Tandai semua dibaca
        $this->actingAs($this->mhs1)->patch(route('notifikasi.read-all'))
            ->assertSessionHas('success');

        $this->assertSame(0, Notifikasi::untukPengguna($this->mhs1->id)->belumDibaca()->count());
        $this->actingAs($this->mhs1)->get(route('notifikasi.index'))
            ->assertOk()
            ->assertDontSee('id="navbar-unread-badge"', false);
    }

    public function test_filter_daftar_notifikasi_n003(): void
    {
        $this->actingAs($this->mhs1)
            ->get(route('notifikasi.index', ['status' => 'belum_dibaca', 'kategori' => Notifikasi::KATEGORI_MATERI]))
            ->assertOk()
            ->assertSee('Materi Baru: Materi 2: Arsitektur Boundary-Control-Entity')
            ->assertDontSee('Tugas Dinilai (88/100)');
    }

    public function test_kontrol_akses_notifikasi_pengguna_lain_dan_notifikasi_gagal(): void
    {
        $notifMhs2 = Notifikasi::untukPengguna($this->mhs2->id)->firstOrFail();

        // mhs1 tidak boleh membuka atau menandai notifikasi milik mhs2
        $this->actingAs($this->mhs1)->get(route('notifikasi.show', $notifMhs2))->assertForbidden();
        $this->actingAs($this->mhs1)->patch(route('notifikasi.read', $notifMhs2))->assertForbidden();

        // Notifikasi gagal tidak boleh muncul di inbox pengguna maupun dibuka
        $notifGagal = Notifikasi::gagal()->where('user_id', $this->mhs1->id)->firstOrFail();
        $this->actingAs($this->mhs1)->get(route('notifikasi.show', $notifGagal))->assertForbidden();
        $this->actingAs($this->mhs1)->get(route('notifikasi.index'))
            ->assertOk()
            ->assertDontSee($notifGagal->keterangan_log);
    }

    public function test_admin_log_notifikasi_n005_filter_simulasi_gagal_dan_retry(): void
    {
        // Non-admin dilarang mengakses halaman & aksi log admin
        $this->actingAs($this->mhs1)->get(route('admin.notifikasi.log'))->assertForbidden();
        $this->actingAs($this->dosen1)->get(route('admin.notifikasi.log'))->assertForbidden();

        $notifGagal = Notifikasi::gagal()->firstOrFail();
        $this->actingAs($this->mhs1)->post(route('admin.notifikasi.retry', $notifGagal))->assertForbidden();
        $this->actingAs($this->dosen1)->post(route('admin.notifikasi.simulasi-gagal'), [
            'user_id' => $this->mhs1->id,
        ])->assertForbidden();

        // Admin dapat membuka log dan memfilter status gagal
        $this->actingAs($this->admin)->get(route('admin.notifikasi.log', ['status_kirim' => 'gagal']))
            ->assertOk()
            ->assertSee('Log Pengiriman Notifikasi')
            ->assertSee('Kirim Ulang');

        // Simulasi gagal kirim mencatat status gagal + flash notifikasi_gagal
        $this->actingAs($this->admin)->post(route('admin.notifikasi.simulasi-gagal'), [
            'user_id' => $this->mhs2->id,
            'matakuliah_id' => $this->impal->id,
            'alasan' => 'Simulasi timeout server uji coba.',
        ])->assertSessionHas('notifikasi_gagal');

        $logSimulasi = Notifikasi::where('user_id', $this->mhs2->id)
            ->where('status_kirim', Notifikasi::STATUS_GAGAL)
            ->where('keterangan_log', 'Simulasi timeout server uji coba.')
            ->firstOrFail();

        // Retry mengubah status menjadi berhasil dan notifikasi masuk ke inbox mhs2
        $this->actingAs($this->admin)->post(route('admin.notifikasi.retry', $logSimulasi))
            ->assertSessionHas('success');

        $this->assertSame(Notifikasi::STATUS_BERHASIL, $logSimulasi->refresh()->status_kirim);
        $this->actingAs($this->mhs2)->get(route('notifikasi.show', $logSimulasi))->assertOk();
    }

    public function test_dashboard_n002_menampilkan_ringkasan_notifikasi_terbaru(): void
    {
        $this->actingAs($this->mhs1)->get('/dashboard')
            ->assertOk()
            ->assertSee('Notifikasi &amp; Pengingat Terbaru', false)
            ->assertSee('Lihat Semua Notifikasi');
    }

    public function test_pengiriman_notifikasi_aman_tidak_menggagalkan_penyimpanan_tugas(): void
    {
        $this->mock(NotifikasiService::class, function ($mock): void {
            $mock->shouldReceive('notifikasiTugasBaru')
                ->once()
                ->andReturnUsing(function (Tugas $tugas, User $pembuat): void {
                    // Simulasi gagal kirim di dalam layanan notifikasi
                    Notifikasi::create([
                        'user_id' => $this->mhs1->id,
                        'matakuliah_id' => $tugas->matakuliah_id,
                        'tugas_id' => $tugas->id,
                        'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                        'judul' => "Tugas Baru: {$tugas->judul_tugas}",
                        'isi_pesan' => 'Gagal kirim karena gangguan server.',
                        'sudah_dibaca' => false,
                        'status_kirim' => Notifikasi::STATUS_GAGAL,
                        'keterangan_log' => 'Simulasi exception gateway notifikasi.',
                        'waktu_dikirim' => now(),
                    ]);
                });
        });

        $this->actingAs($this->dosen1)->post(route('tugas.store', $this->impal), [
            'minggu_ke' => 8,
            'judul_tugas' => 'Tugas 8: Tetap Tersimpan Walau Notif Gagal',
            'deskripsi' => 'Uji ketahanan error handling.',
            'waktu_buka' => now()->toDateTimeString(),
            'deadline' => now()->addDays(5)->toDateTimeString(),
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('tugas', [
            'judul_tugas' => 'Tugas 8: Tetap Tersimpan Walau Notif Gagal',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->mhs1->id,
            'status_kirim' => Notifikasi::STATUS_GAGAL,
        ]);
    }

    public function test_halaman_notifikasi_mendukung_bahasa_inggris_dan_indonesia(): void
    {
        $this->actingAs($this->mhs1)
            ->withSession(['locale' => 'en'])
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('All Categories')
            ->assertSee('Mark All as Read');

        $this->actingAs($this->admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.notifikasi.log'))
            ->assertOk()
            ->assertSee('Notification Delivery Logs')
            ->assertSee('Delivered Successfully')
            ->assertSee('Retry');
    }
}
