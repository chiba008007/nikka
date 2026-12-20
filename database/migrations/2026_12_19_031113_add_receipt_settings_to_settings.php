<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    private const TYPES = [
        'receiptname',
        'receiptiss',
        'receiptseal',
    ];

    public function up(): void
    {
        foreach (self::TYPES as $type) {
            DB::table('settings')->insertOrIgnore([
                'type' => $type,
                'name_ja' => '',
                'name_en' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('type', self::TYPES)
            ->delete();
    }
};
