<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('sanka_password_reset_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('participant_id')->primary();
            $table->string('token', 64)->unique();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanka_password_reset_tokens');
    }
};
