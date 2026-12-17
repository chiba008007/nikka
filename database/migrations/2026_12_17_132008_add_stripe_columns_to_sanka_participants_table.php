<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->string('participation_stripe_session_id')
                ->nullable()->unique();
            $table->string('participation_stripe_payment_id')
                ->nullable()->unique();
            $table->string('banquet_stripe_session_id')
                ->nullable()->unique();
            $table->string('banquet_stripe_payment_id')
                ->nullable()->unique();
            $table->string('stripe_mode', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->dropColumn([
                'participation_stripe_session_id',
                'participation_stripe_payment_id',
                'banquet_stripe_session_id',
                'banquet_stripe_payment_id',
                'stripe_mode',
            ]);
        });
    }
};
