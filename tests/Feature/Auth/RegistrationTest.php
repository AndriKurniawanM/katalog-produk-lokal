<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Registrasi publik sengaja tidak disediakan (SRS FR-17: akun operator
     * dibuat oleh Super Admin), sehingga rute /register masih 404.
     * Test dipertahankan untuk dokumentasi dan siap diaktifkan kembali
     * bila pendaftaran publik dibutuhkan.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->markTestSkipped('Registrasi publik tidak tersedia (akun operator dibuat Super Admin).');
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
