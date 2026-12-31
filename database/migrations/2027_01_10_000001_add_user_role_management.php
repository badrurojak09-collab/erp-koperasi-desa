<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('no_hp', 30)->nullable()->after('email');
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('slug', 50)->unique();
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_builtin')->default(false);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('izin', 100);
            $table->unique(['role_id', 'izin']);
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        $now = now();
        $izinValid = array_keys(config('akses.izin', []));

        foreach (config('akses.roles', []) as $slug => $info) {
            $roleId = DB::table('roles')->insertGetId([
                'nama' => $info['label'] ?? ucfirst((string) $slug),
                'slug' => $slug,
                'keterangan' => $info['deskripsi'] ?? null,
                'is_builtin' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($slug === 'super_admin') {
                continue;
            }

            $baris = [];
            foreach ((array) ($info['izin'] ?? []) as $izin) {
                if ($izin !== '*' && in_array($izin, $izinValid, true)) {
                    $baris[] = ['role_id' => $roleId, 'izin' => $izin];
                }
            }
            if ($baris !== []) {
                DB::table('role_permissions')->insert($baris);
            }
        }

        // Pengguna lama tetap mendapatkan peran sesuai kolom role.
        $roles = DB::table('roles')->pluck('id', 'slug');
        foreach (DB::table('users')->select('id', 'role')->get() as $user) {
            if (isset($roles[$user->role])) {
                DB::table('role_user')->insertOrIgnore([
                    'role_id' => $roles[$user->role],
                    'user_id' => $user->id,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'must_change_password']);
        });
    }
};
