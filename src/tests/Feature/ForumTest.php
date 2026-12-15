<?php

namespace Tests\Feature;

use App\Models\ForumDiskusi;
use App\Models\ForumPost;
use App\Models\MataKuliah;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-07 Forum Diskusi di dalam Mata Kuliah (P010 - P013).
 * Aturan peran: hanya dosen pengampu (atau admin) yang membuat forum per minggu materi;
 * mahasiswa mengisi tanggapan sesuai materi minggu tersebut, dan dosen dapat menjawab opsional.
 */
class ForumTest extends TestCase
{
    use RefreshDatabase;

    private User $mhs1;

    private User $mhs2;

    private User $mhsBaru;

    private User $dosen1;

    private User $dosen2;

    private User $admin;

    private MataKuliah $impal;

    private MataKuliah $basisData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware([
            PreventRequestForgery::class,
            ValidateCsrfToken::class,
        ]);
        $this->seed(DatabaseSeeder::class);

        $this->mhs1 = User::where('username', '103012400346')->first();
        $this->mhs2 = User::where('username', '103012400417')->first();
        $this->mhsBaru = User::where('username', '103012400022')->first();
        $this->dosen1 = User::where('username', '19850101201012')->first();
        $this->dosen2 = User::where('username', '19900215201503')->first();
        $this->admin = User::where('username', 'admin.lms')->first();
        $this->impal = MataKuliah::where('kode_mk', 'CSG3H3')->first();
        $this->basisData = MataKuliah::where('kode_mk', 'CSG3J3')->first();
    }

    public function test_course_page_integrates_forum_diskusi_inside_course(): void
    {
        $this->actingAs($this->mhs1)
            ->get(route('matakuliah.show', $this->impal))
            ->assertOk()
            ->assertSee('Forum Diskusi')
            ->assertSee(route('forum.index', $this->impal))
            ->assertSee('Diskusi Minggu 2: Pemetaan Boundary-Control-Entity di Laravel')
            ->assertDontSee('+ Tambah Forum');

        $this->actingAs($this->dosen1)
            ->get(route('matakuliah.show', $this->impal))
            ->assertOk()
            ->assertSee('+ Tambah Forum');
    }

    public function test_enrolled_student_dosen_and_admin_can_view_course_forum(): void
    {
        $this->actingAs($this->mhs1)
            ->get(route('forum.index', $this->impal))
            ->assertOk()
            ->assertSee('Diskusi Minggu 1: Review SKPL &amp; Ruang Lingkup Sistem', false)
            ->assertDontSee('Buat Forum Diskusi');

        foreach ([$this->dosen1, $this->admin] as $manager) {
            $this->actingAs($manager)
                ->get(route('forum.index', $this->impal))
                ->assertOk()
                ->assertSee('Buat Forum Diskusi');
        }
    }

    public function test_student_and_other_dosen_cannot_create_forum_topic(): void
    {
        $this->actingAs($this->mhs1)
            ->post(route('forum.store', $this->impal), [
                'minggu_ke' => 3,
                'topik' => 'Topik Buatan Mahasiswa',
                'deskripsi' => 'Seharusnya ditolak.',
            ])
            ->assertForbidden();

        $this->actingAs($this->dosen2)
            ->post(route('forum.store', $this->impal), [
                'minggu_ke' => 3,
                'topik' => 'Topik Dosen Lain',
                'deskripsi' => 'Seharusnya ditolak.',
            ])
            ->assertForbidden();
    }

    public function test_unenrolled_student_and_other_dosen_cannot_access_course_forum(): void
    {
        $topic = $this->impal->forumDiskusi()->first();

        $this->actingAs($this->mhsBaru)
            ->get(route('forum.index', $this->impal))
            ->assertSee('Tidak Terdaftar');

        $this->actingAs($this->mhsBaru)
            ->get(route('forum.show', [$this->impal, $topic]))
            ->assertForbidden();

        $this->actingAs($this->mhsBaru)
            ->post(route('forum.post.store', [$this->impal, $topic]), [
                'isi_pesan' => 'Coba ikut mengisi',
            ])
            ->assertForbidden();

        $this->actingAs($this->dosen2)
            ->get(route('forum.show', [$this->impal, $topic]))
            ->assertForbidden();
    }

    public function test_forum_topic_is_strictly_scoped_to_its_mata_kuliah(): void
    {
        $topicBasisData = $this->basisData->forumDiskusi()->first();

        $this->actingAs($this->mhs1)
            ->get(route('forum.show', [$this->impal, $topicBasisData]))
            ->assertNotFound();
    }

    public function test_forum_search_and_minggu_filter(): void
    {
        $this->actingAs($this->mhs1)
            ->get(route('forum.index', ['mataKuliah' => $this->impal, 'q' => 'Boundary']))
            ->assertOk()
            ->assertSee('Diskusi Minggu 2: Pemetaan Boundary-Control-Entity di Laravel')
            ->assertDontSee('Diskusi Minggu 1: Review SKPL');

        $this->actingAs($this->mhs1)
            ->get(route('forum.index', ['mataKuliah' => $this->impal, 'minggu' => '1']))
            ->assertOk()
            ->assertSee('Diskusi Minggu 1: Review SKPL &amp; Ruang Lingkup Sistem', false)
            ->assertDontSee('Diskusi Minggu 2: Pemetaan Boundary-Control-Entity di Laravel');
    }

    public function test_dosen_creates_weekly_forum_student_responds_and_dosen_can_optionally_answer(): void
    {
        // Dosen pengampu membuat forum untuk minggu ke-3
        $response = $this->actingAs($this->dosen1)->post(route('forum.store', $this->impal), [
            'minggu_ke' => 3,
            'topik' => 'Diskusi Minggu 3: Implementasi Modul Login',
            'deskripsi' => 'Jelaskan mekanisme rate limiting pada LoginController sesuai Materi 3.',
        ]);

        $forum = ForumDiskusi::where('topik', 'Diskusi Minggu 3: Implementasi Modul Login')->first();
        $this->assertNotNull($forum);
        $this->assertSame($this->impal->id, $forum->matakuliah_id);
        $this->assertSame(3, $forum->minggu_ke);
        $response->assertRedirect(route('forum.show', [$this->impal, $forum]));

        // Halaman forum menampilkan materi acuan minggu ke-3
        $this->actingAs($this->mhs1)
            ->get(route('forum.show', [$this->impal, $forum]))
            ->assertOk()
            ->assertSee('Materi Acuan (Minggu 3)')
            ->assertSee('Materi 3: Implementasi Modul Login');

        // Mahasiswa mengisi tanggapan sesuai materi minggu ke-3
        $this->actingAs($this->mhs1)->post(route('forum.post.store', [$this->impal, $forum]), [
            'isi_pesan' => 'Rate limiting membatasi percobaan login gagal sebanyak 5 kali per menit.',
        ])->assertSessionHas('success');

        $mhsPost = ForumPost::where('forum_id', $forum->id)->first();
        $this->assertNotNull($mhsPost);

        // Dosen menjawab tanggapan mahasiswa (opsional)
        $this->actingAs($this->dosen1)->post(route('forum.post.store', [$this->impal, $forum]), [
            'parent_id' => $mhsPost->id,
            'isi_pesan' => 'Benar, dan setelah login berhasil counter rate limiter di-reset.',
        ])->assertSessionHas('success');

        $this->actingAs($this->mhs1)
            ->get(route('forum.show', [$this->impal, $forum]))
            ->assertOk()
            ->assertSee('Rate limiting membatasi percobaan login gagal')
            ->assertSee('Benar, dan setelah login berhasil counter rate limiter di-reset.');
    }

    public function test_empty_topic_minggu_or_message_shows_validation_errors(): void
    {
        $topic = $this->impal->forumDiskusi()->first();

        $this->actingAs($this->dosen1)
            ->post(route('forum.store', $this->impal), [
                'minggu_ke' => '',
                'topik' => '   ',
                'deskripsi' => '',
            ])
            ->assertSessionHasErrors(['minggu_ke', 'topik', 'deskripsi']);

        $this->actingAs($this->mhs1)
            ->post(route('forum.post.store', [$this->impal, $topic]), [
                'isi_pesan' => '   ',
            ])
            ->assertSessionHasErrors('isi_pesan');
    }

    public function test_locked_topic_rejects_new_replies(): void
    {
        $topic = $this->impal->forumDiskusi()->first();

        // Mahasiswa tidak boleh mengunci forum
        $this->actingAs($this->mhs1)
            ->patch(route('forum.lock', [$this->impal, $topic]))
            ->assertForbidden();

        // Dosen pengampu mengunci forum
        $this->actingAs($this->dosen1)
            ->patch(route('forum.lock', [$this->impal, $topic]))
            ->assertSessionHas('success');
        $this->assertTrue($topic->fresh()->is_locked);

        // Tanggapan baru ditolak saat forum dikunci
        $this->actingAs($this->mhs1)
            ->post(route('forum.post.store', [$this->impal, $topic]), [
                'isi_pesan' => 'Mencoba kirim saat dikunci',
            ])
            ->assertSessionHasErrors('isi_pesan');
    }

    public function test_moderation_and_delete_permissions(): void
    {
        $topic = $this->impal->forumDiskusi()->where('minggu_ke', 2)->first();
        $postMhs2 = $topic->posts()->where('pengirim_id', $this->mhs2->id)->first();

        // Mahasiswa tidak dapat menghapus topik forum atau pesan mahasiswa lain
        $this->actingAs($this->mhs1)
            ->delete(route('forum.destroy', [$this->impal, $topic]))
            ->assertForbidden();

        $this->actingAs($this->mhs1)
            ->delete(route('forum.post.destroy', [$this->impal, $topic, $postMhs2]))
            ->assertForbidden();

        // Administrator dapat memoderasi (menghapus pesan yang tidak pantas)
        $this->actingAs($this->admin)
            ->delete(route('forum.post.destroy', [$this->impal, $topic, $postMhs2]))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('forum_post', ['id' => $postMhs2->id]);

        // Dosen pengampu dapat pin/unpin dan menghapus topik forum
        $this->actingAs($this->dosen1)
            ->patch(route('forum.pin', [$this->impal, $topic]))
            ->assertSessionHas('success');
        $this->assertTrue($topic->fresh()->is_pinned);

        $this->actingAs($this->dosen1)
            ->delete(route('forum.destroy', [$this->impal, $topic]))
            ->assertRedirect(route('forum.index', $this->impal));
        $this->assertDatabaseMissing('forum_diskusi', ['id' => $topic->id]);
    }
}
