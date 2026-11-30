<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('point_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            // Kolom disiapkan sesuai RANCANGAN §7; FK ke redemptions dipasang saat tabelnya dibuat di Prompt 6.
            $table->unsignedBigInteger('redemption_id')->nullable()->index();
            $table->bigInteger('amount');
            $table->string('description', 255);
            $table->timestamps();

            $table->index(['member_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_histories');
    }
};
