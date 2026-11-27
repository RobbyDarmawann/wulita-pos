<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
            // Bawaan "kasir" = hak paling sempit bila peran lupa diisi (K15).
            $table->string('role', 20)->default('kasir')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        // Baris lama (bila ada) diberi username unik dulu agar indeks unique tidak gagal.
        DB::table('users')->whereNull('username')->orderBy('id')->each(function (object $user) {
            DB::table('users')->where('id', $user->id)->update(['username' => 'staf' . $user->id]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'is_active']);
        });
    }
};
