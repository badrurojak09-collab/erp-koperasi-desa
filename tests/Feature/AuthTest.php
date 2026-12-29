<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Aplikasi')
            ->assertSee('Email atau Nama Pengguna');
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dasbor')->assertRedirect(route('login'));
        $this->get('/anggota')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect('/dasbor');
    }

    public function test_pengguna_bisa_masuk_dengan_email(): void
    {
        $user = $this->pengguna('super_admin');

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'Koperasi123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'aksi' => 'login']);
    }

    public function test_pengguna_bisa_masuk_dengan_nama_pengguna(): void
    {
        $user = $this->pengguna('kasir');

        $this->post('/login', [
            'login' => $user->username,
            'password' => 'Koperasi123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $user = $this->pengguna('kasir');

        $this->from('/login')->post('/login', [
            'login' => $user->email,
            'password' => 'SandiSalah123!',
        ])->assertRedirect('/login')->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $user = $this->pengguna('kasir', ['is_active' => false]);

        $this->from('/login')->post('/login', [
            'login' => $user->email,
            'password' => 'Koperasi123!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_pengguna_bisa_keluar(): void
    {
        $user = $this->pengguna('pengurus');

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_halaman_ganti_sandi_dapat_dibuka(): void
    {
        $user = $this->pengguna('pengurus');

        $this->actingAs($user)
            ->get('/ganti-sandi')
            ->assertOk()
            ->assertSee('Ganti Kata Sandi');
    }

    public function test_pengguna_bisa_mengganti_kata_sandi(): void
    {
        $user = $this->pengguna('pengurus');

        $this->actingAs($user)
            ->put('/ganti-sandi', [
                'current_password' => 'Koperasi123!',
                'password' => 'SandiBaru456!',
                'password_confirmation' => 'SandiBaru456!',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('SandiBaru456!', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'aksi' => 'ganti_sandi']);
    }

    public function test_ganti_sandi_gagal_jika_sandi_saat_ini_salah(): void
    {
        $user = $this->pengguna('pengurus');

        $this->actingAs($user)
            ->put('/ganti-sandi', [
                'current_password' => 'SalahSekali!',
                'password' => 'SandiBaru456!',
                'password_confirmation' => 'SandiBaru456!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Koperasi123!', $user->fresh()->password));
    }

    public function test_ganti_sandi_butuh_konfirmasi_dan_minimal_8_karakter(): void
    {
        $user = $this->pengguna('pengurus');

        $this->actingAs($user)
            ->put('/ganti-sandi', [
                'current_password' => 'Koperasi123!',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['password']);
    }
}
