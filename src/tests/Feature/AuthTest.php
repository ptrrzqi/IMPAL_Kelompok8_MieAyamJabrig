<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            PreventRequestForgery::class,
            ValidateCsrfToken::class,
        ]);
        // Ensure standard demo users are seeded
        $this->seed(UserSeeder::class);
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('LMS Portal');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Dosen');
        $response->assertSee('Admin');
    }

    public function test_mahasiswa_can_authenticate_with_nim_and_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'username' => '103012400346',
            'password' => 'password123',
            'remember' => true,
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertTrue(Auth::check());
        $this->assertEquals('103012400346', Auth::user()->username);
        $this->assertTrue(Auth::user()->isMahasiswa());
    }

    public function test_dosen_can_authenticate_with_nip_and_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'username' => '19850101201012',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertTrue(Auth::check());
        $this->assertEquals('19850101201012', Auth::user()->username);
        $this->assertTrue(Auth::user()->isDosen());
    }

    public function test_admin_can_authenticate_with_username_and_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin.lms',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertTrue(Auth::check());
        $this->assertEquals('admin.lms', Auth::user()->username);
        $this->assertTrue(Auth::user()->isAdmin());
    }

    public function test_user_can_authenticate_with_email(): void
    {
        $response = $this->post('/login', [
            'username' => 'mahasiswa@student.lms.local',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertTrue(Auth::check());
        $this->assertEquals('103012400346', Auth::user()->username);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => '103012400346',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertFalse(Auth::check());
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::where('username', '103012400346')->first();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Budi Mahasiswa Pratama');
        $response->assertSee('Mahasiswa');
        $response->assertSee('103012400346');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::where('username', '103012400346')->first();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');
        $this->assertFalse(Auth::check());
    }

    public function test_login_page_shows_pure_indonesian_by_default(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Portal pembelajaran aman')
            ->assertSee('BELAJAR TANPA BATAS')
            ->assertSee('Halo, selamat datang di LMS')
            ->assertDontSee('Secure learning portal')
            ->assertDontSee('LEARN WITHOUT BOUNDARIES');
    }

    public function test_locale_can_be_switched_to_english_on_login_and_persists_to_dashboard(): void
    {
        $this->from('/login')->get('/locale/en')
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'en')
            ->assertCookie('lms_locale', 'en');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Secure learning portal')
            ->assertSee('LEARN WITHOUT BOUNDARIES')
            ->assertSee('Sign in to LMS');

        $user = User::where('username', '103012400346')->first();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome, Budi Mahasiswa Pratama!')
            ->assertSee('Course Overview')
            ->assertSee('View More')
            ->assertSee('Sign Out');

        $this->actingAs($user)->get('/matakuliah')
            ->assertOk()
            ->assertSee('Course List');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->get('/locale/fr')->assertStatus(400);
    }

    public function test_demo_accounts_can_be_hidden_via_demo_mode_config(): void
    {
        config(['app.demo_mode' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('PILIH AKUN DEMO:')
            ->assertDontSee('btnRoleMahasiswa');
    }
}
