<?php

namespace Tests\Feature\Migrations;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreateProviderAliasesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_11_02_072604_create_provider_aliases_table.php');
    }

    public function test_aliases_are_unique_per_source_and_external_id(): void
    {
        $providerId = DB::table('providers')->insertGetId(['slug' => 'netflix', 'name' => 'Netflix']);
        $alias = ['provider_id' => $providerId, 'source' => 'tmdb', 'external_id' => '8', 'name' => 'Netflix'];
        DB::table('provider_aliases')->insert($alias);

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('provider_aliases')->insert($alias);
    }
}
