<?php

namespace Tests\Feature;

use App\Mail\EmailUji;
use App\Mail\ResetPasswordKoperasi;
use App\Models\ActivityLog;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function dataSmtp(array $ubah = []): array
    {
        return array_merge([
            'smtp_host' => 'smtp.koperasi.test',
            'smtp_port' => '587',
            'smtp_username' => 'email@koperasi.test',
            'smtp_password' => 'SandiSmtp123!',
            'smtp_enkripsi' => 'tls',
            'smtp_pengirim_alamat' => 'no-reply@koperasi.test',
            'smtp_pengirim_nama' => 'Koperasi Desa Sukamaju',
        ], $ubah);
    }

    public function test_lupa_sandi_menampilkan_pesan_jelas_bila_smtp_belum_diatur(): void
    {
        Mail::fake();
        $user = $this->pengguna('kasir');

        $this->get('/login')->assertOk()->assertSee('Lupa kata sandi?');

        $this->get('/lupa-sandi')
            ->assertOk()
            ->assertSee('Lupa Kata Sandi')
            ->assertSee('Email/SMTP belum diatur');

        $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => $user->email])
            ->assertRedirect('/lupa-sandi')
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_super_admin_mengatur_smtp_dan_mengirim_email_uji(): void
    {
        Mail::fake();
        $admin = $this->pengguna('super_admin');

        // Peran selain super_admin ditolak.
        $bendahara = $this->pengguna('bendahara');
        $this->actingAs($bendahara)->get('/pengaturan/email')->assertForbidden();
        $this->actingAs($bendahara)->put('/pengaturan/email', $this->dataSmtp())->assertForbidden();

        $this->actingAs($admin)->get('/pengaturan/email')->assertOk()
            ->assertSee('Pengaturan Email / SMTP')
            ->assertSee('Kirim Email Uji Coba');

        // Sebelum diatur, kirim uji ditolak dengan pesan jelas.
        $this->actingAs($admin)->from('/pengaturan/email')->post('/pengaturan/email/tes', ['email' => 'tujuan@koperasi.test'])
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)->put('/pengaturan/email', $this->dataSmtp())
            ->assertRedirect(route('settings.email.index'))
            ->assertSessionHas('status');

        $this->assertSame('smtp.koperasi.test', Pengaturan::get('smtp_host'));
        $this->assertSame('587', (string) Pengaturan::get('smtp_port'));
        $this->assertSame('tls', Pengaturan::get('smtp_enkripsi'));
        $this->assertSame('no-reply@koperasi.test', Pengaturan::get('smtp_pengirim_alamat'));
        $this->assertSame('SandiSmtp123!', Pengaturan::get('smtp_password'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_email', 'modul' => 'pengaturan']);

        // Kata sandi kosong mempertahankan sandi lama.
        $this->actingAs($admin)->put('/pengaturan/email', $this->dataSmtp([
            'smtp_password' => '', 'smtp_pengirim_nama' => 'Koperasi Uji',
        ]))->assertRedirect(route('settings.email.index'));
        $this->assertSame('SandiSmtp123!', Pengaturan::get('smtp_password'));
        $this->assertSame('Koperasi Uji', Pengaturan::get('smtp_pengirim_nama'));

        // Kirim email uji.
        $this->actingAs($admin)->from('/pengaturan/email')->post('/pengaturan/email/tes', ['email' => 'tujuan@koperasi.test'])
            ->assertRedirect('/pengaturan/email')
            ->assertSessionHas('status');
        Mail::assertSent(EmailUji::class, fn (EmailUji $mail) => $mail->hasTo('tujuan@koperasi.test'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tes_email', 'modul' => 'pengaturan']);

        // Validasi isian SMTP.
        $this->actingAs($admin)->from('/pengaturan/email')->put('/pengaturan/email', $this->dataSmtp([
            'smtp_port' => '99999', 'smtp_enkripsi' => 'acak', 'smtp_pengirim_alamat' => 'bukan-email',
        ]))->assertSessionHasErrors(['smtp_port', 'smtp_enkripsi', 'smtp_pengirim_alamat']);
    }

    public function test_alur_lupa_sandi_kirim_email_dan_reset_kata_sandi(): void
    {
        Mail::fake();
        $admin = $this->pengguna('super_admin');
        $user = $this->pengguna('kasir', ['email' => 'kasir.reset@koperasi.test']);

        $this->actingAs($admin)->put('/pengaturan/email', $this->dataSmtp())->assertRedirect();
        auth()->logout();

        // Halaman lupa sandi tidak lagi menampilkan peringatan SMTP belum diatur.
        $this->get('/lupa-sandi')->assertOk()
            ->assertDontSee('Email/SMTP belum diatur');

        $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => $user->email])
            ->assertRedirect('/lupa-sandi')
            ->assertSessionHas('status');

        Mail::assertSent(ResetPasswordKoperasi::class, fn (ResetPasswordKoperasi $mail) => $mail->hasTo($user->email));

        // Email tidak terdaftar / akun nonaktif ditolak.
        $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => 'tidakada@koperasi.test'])
            ->assertSessionHasErrors('email');
        $nonaktif = $this->pengguna('pengurus', ['email' => 'nonaktif@koperasi.test', 'is_active' => false]);
        $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => $nonaktif->email])
            ->assertSessionHasErrors('email');

        // Buka halaman reset dan simpan kata sandi baru.
        $token = Password::broker()->createToken($user);
        $this->get('/reset-sandi/'.$token.'?email='.urlencode($user->email))
            ->assertOk()
            ->assertSee('Reset Kata Sandi')
            ->assertSee($user->email);

        // Token salah ditolak.
        $this->from('/reset-sandi/'.$token)->post('/reset-sandi', [
            'token' => 'token-salah',
            'email' => $user->email,
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertSessionHasErrors('email');

        $this->post('/reset-sandi', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('SandiBaru123!', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'reset_sandi', 'modul' => 'auth', 'user_id' => $user->id]);
    }

    public function test_super_admin_reset_kata_sandi_manual_dan_sandi_acak(): void
    {
        $admin = $this->pengguna('super_admin');
        $target = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');

        // Selain super_admin ditolak.
        $this->actingAs($bendahara)->post('/pengguna/'.$target->id.'/reset-sandi', [
            'password' => 'SandiReset123!', 'password_confirmation' => 'SandiReset123!',
        ])->assertForbidden();

        // Halaman ubah pengguna menampilkan kartu reset manual.
        $this->actingAs($admin)->get('/pengguna/'.$target->id.'/ubah')
            ->assertOk()
            ->assertSee('Reset Kata Sandi Manual');

        // Reset dengan sandi yang ditentukan.
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/reset-sandi', [
            'password' => 'SandiReset123!',
            'password_confirmation' => 'SandiReset123!',
        ])->assertRedirect(route('users.index'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('SandiReset123!', $target->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'reset_sandi_pengguna', 'modul' => 'pengguna', 'subject_id' => $target->id]);

        // Reset tanpa sandi: sandi acak dibuat dan ditampilkan sekali di pesan status.
        $respon = $this->actingAs($admin)->post('/pengguna/'.$target->id.'/reset-sandi', []);
        $respon->assertRedirect(route('users.index'));
        $pesan = (string) session('status');
        $this->assertStringContainsString('berhasil direset menjadi:', $pesan);
        $sandiAcak = Str::between($pesan, 'menjadi: ', ' —');
        $this->assertTrue(Hash::check($sandiAcak, $target->fresh()->password));

        // Validasi konfirmasi sandi.
        $this->actingAs($admin)->from('/pengguna/'.$target->id.'/ubah')->post('/pengguna/'.$target->id.'/reset-sandi', [
            'password' => 'SandiReset123!', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
        $this->assertSame(2, ActivityLog::where('aksi', 'reset_sandi_pengguna')->count());
    }
}
