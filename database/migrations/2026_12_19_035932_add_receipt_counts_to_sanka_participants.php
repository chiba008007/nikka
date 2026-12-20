<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->unsignedInteger('participation_receipt_count')->default(0);
            $table->unsignedInteger('banquet_receipt_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('sanka_participants', function (Blueprint $table) {
            $table->dropColumn([
                'participation_receipt_count',
                'banquet_receipt_count',
            ]);
        });
    }
};
