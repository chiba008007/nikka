<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('koen_upload_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('koen_participant_id')
                ->unique()
                ->constrained('koen_participants')
                ->cascadeOnDelete();

            $table->string('announcenumber');
            $table->string('file_path')->nullable();

            // PDF処理状態
            // 0: 未処理、1: 表記可、2: 表記不可
            $table->unsignedTinyInteger('status')->default(0);

            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koen_upload_results');
    }
};
