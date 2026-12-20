<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        DB::table('page_top')->insert([
            [
                'num' => 66,
                'type' => 't-display66',
                'note' => '参加費領収書',
                'status' => 1,
            ],
            [
                'num' => 67,
                'type' => 't-display67',
                'note' => '懇親会費領収書',
                'status' => 1,
            ],
            [
                'num' => 68,
                'type' => 't-display68',
                'note' => '参加証',
                'status' => 1,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('page_top')
            ->whereIn('num', [66, 67, 68])
            ->delete();
    }
};
