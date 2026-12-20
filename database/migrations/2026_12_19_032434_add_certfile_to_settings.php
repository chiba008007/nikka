<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        DB::table('settings')->insert([
            'type' => 'certfile',
            'name_ja' => '',
            'name_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('type', 'certfile')
            ->delete();
    }
};
