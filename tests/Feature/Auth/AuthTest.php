<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /* ============================================================
     | LOGIN TEST
     |============================================================ */

    /** @test */
    public function user_bisa_login_dengan_data_valid()
    {
        $user = User::factory()->create([
            'email' => 'test@mail.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@mail.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function login_gagal_jika_password_salah()
    {
        User::factory()->create([
            'email' => 'test@mail.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@mail.com',
            'password' => 'salahpassword',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    /** @test */
    public function login_gagal_jika_email_tidak_terdaftar()
    {
        $response = $this->post('/login', [
            'email' => 'tidakada@mail.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    /** @test */
    public function login_gagal_jika_email_kosong()
    {
        $response = $this->post('/login', [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function login_gagal_jika_password_kosong()
    {
        $response = $this->post('/login', [
            'email' => 'test@mail.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /** @test */
    public function bva_password_minimal_8_karakter_valid()
    {
        $user = User::factory()->create([
            'email' => 'bva@mail.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'bva@mail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    /* ============================================================
     | LOGOUT TEST
     |============================================================ */

    /** @test */
    public function user_bisa_logout()
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->post('/logout');

        // Tidak peduli redirect ke mana
        $response->assertStatus(302);

        // Yang PENTING: user sudah logout
        $this->assertGuest();
    }

    /** @test */
    public function logout_tanpa_login_tetap_aman()
    {
        $response = $this->post('/logout');

        $response->assertRedirect('/login');
    }

    /* ============================================================
     | AUTHORIZATION TEST
     |============================================================ */

    /** @test */
    public function guest_tidak_bisa_akses_dashboard()
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    /** @test */
    public function user_login_bisa_akses_dashboard()
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(302); // redirect sesuai role
    }

    /** @test */
    public function admin_bisa_akses_dashboard_admin()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin);

        $response = $this->get('/dashboard/admin');

        $response->assertStatus(200);
    }

    /** @test */
    public function user_biasa_tidak_bisa_akses_dashboard_admin()
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user);

        $response = $this->get('/dashboard/admin');

        $response->assertStatus(403);
    }
}
