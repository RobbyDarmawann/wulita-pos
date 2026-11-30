<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Riwayat transaksi member difilter per member_id dan diurutkan created_at terbaru (5B-7).
            $table->index(['member_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Lepas FK sementara karena InnoDB mengikat constraint member_id ke indeks komposit ini.
            $table->dropForeign(['member_id']);
            $table->dropIndex(['member_id', 'created_at']);
            $table->foreign('member_id')->references('id')->on('members')->nullOnDelete();
        });
    }
};
