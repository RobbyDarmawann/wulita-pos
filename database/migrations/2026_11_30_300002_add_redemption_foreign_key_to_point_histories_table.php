<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('point_histories', function (Blueprint $table) {
            $table->foreign('redemption_id')
                ->references('id')
                ->on('redemptions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('point_histories', function (Blueprint $table) {
            $table->dropForeign(['redemption_id']);
        });
    }
};
