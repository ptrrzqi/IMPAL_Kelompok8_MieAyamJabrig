<?php

namespace Tests\Feature;

use App\Models\OpenCourseWare;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OcwTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dosen;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'admin.ocw',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->dosen = User::factory()->create([
            'username' => '19850101201099',
            'role' => User::ROLE_DOSEN,
        ]);

        $this->mahasiswa = User::factory()->create([
            'username' => '103012400999',
            'role' => User::ROLE_MAHASISWA,
        ]);
    }

    public function test_login_page_exposes_public_ocw_link_and_guest_sees_empty_state(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('ocw.index'), false);

        $this->get('/ocw')
            ->assertOk()
            ->assertSee('Tidak ada materi yang tersedia')
            ->assertSee(route('login'), false)
            ->assertDontSee(route('ocw.create'), false);
    }

    public function test_guest_can_browse_search_view_and_download_ocw_without_login(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ocw/files/sample.pdf', '%PDF-1.4 sample');

        $python = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'Pemrograman Python Terbuka',
            'pengantar' => 'Belajar dasar Python secara terbuka.',
        ]);
        $bab = $python->bab()->create([
            'urutan' => 1,
            'judul_bab' => 'Bab 1: Dasar Sintaks',
            'deskripsi_bab' => 'Variabel dan struktur data.',
            'file_path' => 'ocw/files/sample.pdf',
            'nama_file' => 'Bab1_Python.pdf',
        ]);

        OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'Desain Antarmuka Modern',
            'pengantar' => 'Panduan dasar UI/UX.',
        ]);

        $this->get('/ocw?q=Python')
            ->assertOk()
            ->assertSee('Pemrograman Python Terbuka')
            ->assertDontSee('Desain Antarmuka Modern');

        $this->get(route('ocw.show', $python))
            ->assertOk()
            ->assertSee('Pemrograman Python Terbuka')
            ->assertSee('Bab 1: Dasar Sintaks')
            ->assertSee(route('ocw.bab.download', [$python, $bab]), false);

        $this->get(route('ocw.bab.download', [$python, $bab]))
            ->assertOk()
            ->assertDownload('Bab1_Python.pdf');
    }

    public function test_only_admin_can_manage_ocw_materials(): void
    {
        $ocw = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'Materi Terbuka',
            'pengantar' => 'Pengantar singkat.',
        ]);

        // Guest redirected to login on admin routes
        $this->get(route('ocw.create'))->assertRedirect('/login');
        $this->post(route('ocw.store'), [])->assertRedirect('/login');
        $this->delete(route('ocw.destroy', $ocw))->assertRedirect('/login');

        // Mahasiswa and Dosen receive 403
        foreach ([$this->mahasiswa, $this->dosen] as $user) {
            $this->actingAs($user)->get(route('ocw.create'))->assertForbidden();
            $this->actingAs($user)->post(route('ocw.store'), [
                'judul_materi' => 'Coba Upload',
                'pengantar' => 'Pengantar.',
                'bab' => [
                    ['judul_bab' => 'Bab 1'],
                ],
            ])->assertForbidden();
            $this->actingAs($user)->get(route('ocw.edit', $ocw))->assertForbidden();
            $this->actingAs($user)->patch(route('ocw.update', $ocw), [
                'judul_materi' => 'Ubah',
                'pengantar' => 'Ubah.',
                'bab' => [
                    ['judul_bab' => 'Bab 1'],
                ],
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('ocw.destroy', $ocw))->assertForbidden();
        }
    }

    public function test_admin_can_create_edit_and_delete_ocw_with_banner_and_multiple_chapters(): void
    {
        Storage::fake('local');

        $pngBytes = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $banner = UploadedFile::fake()->createWithContent('banner.png', $pngBytes);
        $file1 = UploadedFile::fake()->create('bab1.pdf', 120, 'application/pdf');
        $file2 = UploadedFile::fake()->create('bab2.pdf', 180, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('ocw.store'), [
            'judul_materi' => 'Algoritma & Struktur Data Terbuka',
            'pengantar' => 'Pengantar algoritma dasar untuk umum.',
            'banner_img' => $banner,
            'bab' => [
                [
                    'judul_bab' => 'Bab 1: Kompleksitas Waktu',
                    'deskripsi_bab' => 'Notasi Big-O.',
                    'file' => $file1,
                ],
                [
                    'judul_bab' => 'Bab 2: Struktur Pohon',
                    'deskripsi_bab' => 'Binary tree dan traversal.',
                    'file' => $file2,
                ],
            ],
        ]);

        $ocw = OpenCourseWare::where('judul_materi', 'Algoritma & Struktur Data Terbuka')->firstOrFail();
        $response->assertRedirect(route('ocw.show', $ocw));
        $this->assertNotNull($ocw->banner_img);
        Storage::disk('local')->assertExists($ocw->banner_img);
        $this->assertCount(2, $ocw->bab);

        $this->get(route('ocw.banner', $ocw))->assertOk();

        // Update: keep chapter 1 (without re-uploading file), drop chapter 2, add chapter 3 with non-contiguous index
        $firstChapter = $ocw->bab[0];
        $secondChapterFile = $ocw->bab[1]->file_path;
        $file3 = UploadedFile::fake()->create('bab3.pdf', 90, 'application/pdf');

        $this->actingAs($this->admin)->patch(route('ocw.update', $ocw), [
            'judul_materi' => 'Algoritma & Struktur Data (Revisi)',
            'pengantar' => 'Pengantar revisi.',
            'bab' => [
                0 => [
                    'id' => $firstChapter->id,
                    'judul_bab' => 'Bab 1: Big-O Revisi',
                    'deskripsi_bab' => 'Catatan baru.',
                ],
                2 => [
                    'judul_bab' => 'Bab 2: Graf Dasar',
                    'deskripsi_bab' => 'BFS dan DFS.',
                    'file' => $file3,
                ],
            ],
        ])->assertRedirect(route('ocw.show', $ocw));

        $ocw->refresh()->load('bab');
        $this->assertSame('Algoritma & Struktur Data (Revisi)', $ocw->judul_materi);
        $this->assertCount(2, $ocw->bab);
        $this->assertSame('bab1.pdf', $ocw->bab[0]->nama_file);
        $this->assertSame('bab3.pdf', $ocw->bab[1]->nama_file);
        $this->assertNotNull($secondChapterFile);
        Storage::disk('local')->assertMissing($secondChapterFile);

        // Delete removes DB records and stored files
        $bannerPath = $ocw->banner_img;
        $remainingFiles = $ocw->bab->pluck('file_path')->filter()->all();

        $this->actingAs($this->admin)->delete(route('ocw.destroy', $ocw))
            ->assertRedirect(route('ocw.index'));

        $this->assertDatabaseMissing('open_course_ware', ['id' => $ocw->id]);
        Storage::disk('local')->assertMissing($bannerPath);
        foreach ($remainingFiles as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }

    public function test_downloading_chapter_belonging_to_another_ocw_returns_404(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ocw/files/a.pdf', '%PDF');

        $ocwA = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'OCW A',
            'pengantar' => 'Pengantar A.',
        ]);
        $babA = $ocwA->bab()->create([
            'urutan' => 1,
            'judul_bab' => 'Bab A1',
            'file_path' => 'ocw/files/a.pdf',
            'nama_file' => 'a.pdf',
        ]);

        $ocwB = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'OCW B',
            'pengantar' => 'Pengantar B.',
        ]);

        $this->get(route('ocw.bab.download', [$ocwB, $babA]))->assertNotFound();
    }

    public function test_ocw_content_switches_between_indonesian_and_english_with_fallback(): void
    {
        $bilingual = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'Pemrograman Python untuk Sains Data',
            'judul_materi_en' => 'Python Programming for Data Science',
            'pengantar' => 'Pengantar bahasa Indonesia.',
            'pengantar_en' => 'English introduction text.',
        ]);
        $bilingual->bab()->create([
            'urutan' => 1,
            'judul_bab' => 'Bab 1: Dasar Sintaks',
            'judul_bab_en' => 'Chapter 1: Core Syntax',
            'deskripsi_bab' => 'Deskripsi bab Indonesia.',
            'deskripsi_bab_en' => 'English chapter summary.',
        ]);

        $idOnly = OpenCourseWare::create([
            'user_id' => $this->admin->id,
            'judul_materi' => 'Materi Khusus Bahasa Indonesia',
            'pengantar' => 'Hanya tersedia dalam bahasa Indonesia.',
        ]);

        // Indonesian locale (default)
        $this->withSession(['locale' => 'id'])
            ->get(route('ocw.show', $bilingual))
            ->assertOk()
            ->assertSee('Pemrograman Python untuk Sains Data')
            ->assertSee('Bab 1: Dasar Sintaks');

        // English locale displays English fields + searches by English keyword
        $this->withSession(['locale' => 'en'])
            ->get('/ocw?q=Data Science')
            ->assertOk()
            ->assertSee('Python Programming for Data Science')
            ->assertSee('English introduction text.')
            ->assertDontSee('Materi Khusus Bahasa Indonesia');

        $this->withSession(['locale' => 'en'])
            ->get(route('ocw.show', $bilingual))
            ->assertOk()
            ->assertSee('Python Programming for Data Science')
            ->assertSee('Chapter 1: Core Syntax')
            ->assertSee('English chapter summary.');

        // Fallback to Indonesian when English columns are null
        $this->withSession(['locale' => 'en'])
            ->get(route('ocw.show', $idOnly))
            ->assertOk()
            ->assertSee('Materi Khusus Bahasa Indonesia')
            ->assertSee('Hanya tersedia dalam bahasa Indonesia.');
    }
}
