<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CountsSeeder extends Seeder
{
    public function run(): void
    {
        $this->refresh('genres', 'genre_title', 'genre_id');
        $this->refresh('languages', 'titles', 'language_id', 'id');
        $this->refresh('keywords', 'keyword_title', 'keyword_id');
        $this->refresh('production_companies', 'title_production_company', 'production_company_id');
        $this->refresh('providers', 'title_providers', 'provider_id', 'DISTINCT title_id');
    }

    private function refresh(string $table, string $source, string $foreignKey, string $counted = '*'): void
    {
        $changed = DB::update(<<<SQL
            UPDATE {$table}
            SET count = COALESCE(totals.total, 0)
            FROM {$table} AS target
            LEFT JOIN (
                SELECT {$foreignKey} AS id, COUNT({$counted}) AS total
                FROM {$source}
                WHERE {$foreignKey} IS NOT NULL
                GROUP BY {$foreignKey}
            ) AS totals ON totals.id = target.id
            WHERE {$table}.id = target.id
              AND {$table}.count IS DISTINCT FROM COALESCE(totals.total, 0)
            SQL);

        $this->command?->info("{$table}: {$changed} counts changed");
    }
}
