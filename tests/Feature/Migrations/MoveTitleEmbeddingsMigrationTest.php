<?php

namespace Tests\Feature\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MoveTitleEmbeddingsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(string $name): object
    {
        return require File::glob(database_path("migrations/*_{$name}.php"))[0];
    }

    public function test_titles_carry_no_vector_index(): void
    {
        $definitions = DB::table('pg_indexes')->where('tablename', 'titles')->pluck('indexdef');

        $this->assertNotEmpty($definitions);
        $this->assertEmpty($definitions->filter(fn (string $definition) => str_contains($definition, 'hnsw')));
    }
}
