<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    private const SETTINGS = [
        'stripe'     => '0',
        'stripemode' => 'test',
        'stripetpk'  => '',
        'stripetsk'  => '',
        'stripetwh'  => '',
        'stripelpk'  => '',
        'stripelsk'  => '',
        'stripelwh'  => '',
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as $type => $value) {
            DB::table('settings')->insert([
                'type'       => $type,
                'name_ja'    => $value,
                'name_en'    => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('type', array_keys(self::SETTINGS))
            ->delete();
    }
};
