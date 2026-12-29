<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_bisa_menambah_pengguna(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->post('/pengguna', [
                'name' => 'Kasir Baru',
                'username' => 'kasirbaru',
                'email' => 'kasirbaru@koperasi.test',
                'role' => 'kasir',
                'is_active' => '1',
                'password' => 'Rahasia123!',
                'password_confirmation' => 'Rahasia123!',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('status');

        $baru = User::where('username', 'kasirbaru')->firstOrFail();
        $this->assertSame('kasir', $baru->role);
        $this->assertTrue($baru->is_active);
        $this->assertTrue(Hash::check('Rahasia123!', $baru->password));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_pengguna', 'subject_id' => $baru->id]);
    }

    public function test_validasi_pengguna_baru(): void
    {
        $admin = $this->pengguna('super_admin');
        $ada = $this->pengguna('kasir');

        $this->actingAs($admin)
            ->from('/pengguna/tambah')
            ->post('/pengguna', [
                'name' => '',
                'username' => $ada->username,
                'email' => $ada->email,
                'role' => 'raja',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['name', 'username', 'email', 'role', 'password']);
    }

    public function test_super_admin_bisa_mengubah_pengguna_lain(): void
    {
        $admin = $this->pengguna('super_admin');
        $target = $this->pengguna('ketua');

        $this->actingAs($admin)
            ->put('/pengguna/'.$target->id, [
                'name' => 'Nama Diperbarui',
                'username' => $target->username,
                'email' => $target->email,
                'role' => 'pengurus',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertSame('Nama Diperbarui', $target->name);
        $this->assertSame('pengurus', $target->role);
        $this->assertFalse($target->is_active);
        $this->assertTrue(Hash::check('Koperasi123!', $target->password), 'Sandi lama tetap dipakai bila kolom sandi kosong.');
    }

    public function test_super_admin_bisa_mengganti_sandi_pengguna_lain(): void
    {
        $admin = $this->pengguna('super_admin');
        $target = $this->pengguna('kasir');

        $this->actingAs($admin)
            ->put('/pengguna/'.$target->id, [
                'name' => $target->name,
                'username' => $target->username,
                'email' => $target->email,
                'role' => 'kasir',
                'is_active' => '1',
                'password' => 'SandiBaru789!',
                'password_confirmation' => 'SandiBaru789!',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('SandiBaru789!', $target->fresh()->password));
    }

    public function test_super_admin_tidak_bisa_menghapus_atau_menonaktifkan_diri_sendiri(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)
            ->delete('/pengguna/'.$admin->id)
            ->assertSessionHasErrors('umum');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->actingAs($admin)
            ->from('/pengguna/'.$admin->id.'/ubah')
            ->put('/pengguna/'.$admin->id, [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'pengurus',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('role');

        $admin->refresh();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue($admin->is_active);
    }

    public function test_super_admin_terakhir_tidak_dapat_dihapus_atau_diturunkan(): void
    {
        $admin = $this->pengguna('super_admin');
        $lain = $this->pengguna('super_admin');

        // Hapus super admin lain boleh selama masih ada yang aktif
        $this->actingAs($admin)
            ->delete('/pengguna/'.$lain->id)
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $lain->id]);

        // Nonaktifkan super admin lain, lalu super admin yang tersisa tidak bisa diturunkan oleh dirinya sendiri
        $this->actingAs($admin)
            ->from('/pengguna/'.$admin->id.'/ubah')
            ->put('/pengguna/'.$admin->id, [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'ketua',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('super_admin', $admin->fresh()->role);
    }

    public function test_pengguna_bisa_dihapus_dan_dinonaktifkan(): void
    {
        $admin = $this->pengguna('super_admin');
        $target = $this->pengguna('pengurus');

        $this->actingAs($admin)
            ->put('/pengguna/'.$target->id, [
                'name' => $target->name,
                'username' => $target->username,
                'email' => $target->email,
                'role' => 'pengurus',
                'is_active' => '0',
            ])
            ->assertRedirect(route('users.index'));
        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($admin)
            ->delete('/pengguna/'.$target->id)
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}
