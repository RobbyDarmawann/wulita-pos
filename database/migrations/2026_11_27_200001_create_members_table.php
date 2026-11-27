<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->string('level', 20)->default('bronze');
            $table->unsignedBigInteger('points_balance')->default(0);
            $table->unsignedInteger('total_transactions')->default(0);
            $table->string('member_code', 16)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
