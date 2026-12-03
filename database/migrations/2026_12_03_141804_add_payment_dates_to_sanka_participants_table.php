<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->date('participation_paid_at')
                ->nullable()
                ->comment('参加費支払日');

            $table->date('banquet_paid_at')
                ->nullable()
                ->comment('懇親会費支払日');
        });
    }

    public function down()
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->dropColumn([
                'participation_paid_at',
                'banquet_paid_at',
            ]);
        });
    }
};
