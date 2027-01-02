<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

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
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_slug_not_blank, ADD CONSTRAINT {$table}_slug_not_blank CHECK (slug <> '') NOT VALID");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_slug_not_blank");
        }
    }
};
