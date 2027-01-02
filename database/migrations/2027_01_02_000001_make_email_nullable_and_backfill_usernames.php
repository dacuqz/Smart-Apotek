<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan kolom username ada
        if (!Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 60)->nullable()->after('name');
            });
        }

        // 2. Backfill username untuk user yang belum punya username
        $users = DB::table('users')->orderBy('id')->get();
        $used = [];
        foreach ($users as $u) {
            if (!empty($u->username)) {
                $used[strtolower(trim($u->username))] = true;
            }
        }

        foreach ($users as $u) {
            $current = trim((string) ($u->username ?? ''));
            if ($current !== '') {
                continue;
            }

            $base = '';
            if (!empty($u->email) && str_contains($u->email, '@')) {
                $base = Str::slug(explode('@', $u->email)[0], '_');
            }
            if ($base === '') {
                $base = Str::slug((string) $u->name, '_');
            }
            if ($base === '') {
                $base = 'user_' . $u->id;
            }

            $candidate = strtolower(substr($base, 0, 50));
            $suffix = 1;
            while (isset($used[$candidate])) {
                $candidate = strtolower(substr($base, 0, 45)) . $suffix;
                $suffix++;
            }

            $used[$candidate] = true;
            DB::table('users')->where('id', $u->id)->update(['username' => $candidate]);
        }

        // 3. Jadikan kolom email nullable (untuk email recovery opsional)
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        // 4. Pastikan index unique pada username
        $hasUnique = DB::select("SHOW INDEX FROM users WHERE Column_name = 'username' AND Non_unique = 0");
        if (empty($hasUnique)) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('username');
            });
        }
    }

    public function down(): void
    {
        // Biarkan aman saat rollback agar data tidak hilang
    }
};
