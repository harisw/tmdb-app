<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS title_providers_title_id_country_id_provider_id_priority_index ON title_providers (title_id, country_id, provider_id, priority)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS title_providers_title_id_country_id_provider_id_priority_index');
    }
};
