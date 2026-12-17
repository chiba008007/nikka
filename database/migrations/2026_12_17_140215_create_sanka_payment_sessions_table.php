<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('sanka_payment_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // 参加登録入力情報（暗号化して保存）
            $table->longText('registration_data')->nullable();
            // 決済環境
            $table->string('stripe_mode', 10);

            // 参加費
            $table->unsignedInteger('registration_fee_amount');
            $table->string('participation_stripe_session_id')
                ->nullable()->unique();
            $table->string('participation_stripe_payment_id')
                ->nullable()->unique();

            // 懇親会費
            $table->unsignedInteger('banquet_fee_amount');
            $table->string('banquet_stripe_session_id')
                ->nullable()->unique();
            $table->string('banquet_stripe_payment_id')
                ->nullable()->unique();

            // 決済・登録完了状態
            $table->timestamp('participation_paid_at')->nullable();
            $table->timestamp('banquet_paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanka_payment_sessions');
    }
};
