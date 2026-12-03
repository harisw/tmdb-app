<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<string, string>
     */
    private const INDEXES = [
        'titles_popularity_id_index' => '(popularity DESC, id)',
        'titles_type_popularity_id_index' => '(type, popularity DESC, id)',
        'titles_release_date_id_index' => '(release_date DESC, id) WHERE release_date IS NOT NULL',
        'titles_type_release_date_id_index' => '(type, release_date DESC, id) WHERE release_date IS NOT NULL',
        'titles_created_at_id_index' => '(created_at DESC, id)',
        'titles_type_created_at_id_index' => '(type, created_at DESC, id)',
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $definition) {
            DB::statement("CREATE INDEX CONCURRENTLY IF NOT EXISTS {$name} ON titles {$definition}");
        }

        DB::statement('ALTER TABLE titles SET (autovacuum_vacuum_scale_factor = 0.02, autovacuum_vacuum_insert_scale_factor = 0.02, autovacuum_analyze_scale_factor = 0.02)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE titles RESET (autovacuum_vacuum_scale_factor, autovacuum_vacuum_insert_scale_factor, autovacuum_analyze_scale_factor)');

        foreach (array_keys(self::INDEXES) as $name) {
            DB::statement("DROP INDEX CONCURRENTLY IF EXISTS {$name}");
        }
    }
};
