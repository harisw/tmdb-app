<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'genres',
        'keywords',
        'people',
        'production_companies',
        'providers',
        'title_collections',
        'titles',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::table($table)->where('slug', '')->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
