<?php

namespace Tests\Feature\Migrations;

use App\Models\Keyword;
use App\Models\ProductionCompany;
use App\Models\Title;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BlankSlugMigrationsTest extends TestCase
{
    use RefreshDatabase;

    private function migration(string $name): object
    {
        return require File::glob(database_path("migrations/*_{$name}.php"))[0];
    }

    public function test_every_table_with_a_slug_has_an_unvalidated_check(): void
    {
        $tables = DB::table('information_schema.columns')
            ->join('information_schema.tables', fn ($join) => $join
                ->on('tables.table_schema', 'columns.table_schema')
                ->on('tables.table_name', 'columns.table_name'))
            ->whereRaw('columns.table_schema = current_schema()')
            ->where('tables.table_type', 'BASE TABLE')
            ->where('columns.column_name', 'slug')
            ->pluck('columns.table_name');

        $checks = DB::table('pg_constraint')
            ->where('contype', 'c')
            ->whereLike('conname', '%_slug_not_blank')
            ->pluck('convalidated', 'conname');

        $this->assertNotEmpty($tables);
        $this->assertEqualsCanonicalizing(
            $tables->map(fn (string $table) => "{$table}_slug_not_blank")->all(),
            $checks->keys()->all(),
        );
        $this->assertNotContains(true, $checks->all());
    }

    public function test_the_database_refuses_a_blank_slug(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('keywords_slug_not_blank');

        Keyword::factory()->create(['slug' => '']);
    }

    public function test_the_checks_are_added_before_the_cleanup_runs(): void
    {
        $this->assertSame(
            ['add_slug_not_blank_checks', 'delete_rows_with_blank_slugs'],
            DB::table('migrations')
                ->whereLike('migration', '%_blank%')
                ->orderBy('id')
                ->pluck('migration')
                ->map(fn (string $migration) => substr($migration, 18))
                ->all(),
        );
    }

    public function test_existing_blank_rows_survive_the_check_and_are_then_deleted_with_their_links(): void
    {
        $checks = $this->migration('add_slug_not_blank_checks');
        $checks->down();

        $title = Title::factory()->create();
        $heist = Keyword::factory()->create(['slug' => 'heist']);
        $title->keywords()->attach([$heist->id, Keyword::factory()->create(['slug' => ''])->id]);
        $title->companies()->attach(ProductionCompany::factory()->create(['slug' => '']));

        $checks->up();
        $this->assertDatabaseHas('keywords', ['slug' => '']);

        $this->migration('delete_rows_with_blank_slugs')->up();

        $this->assertSame(['heist'], Keyword::pluck('slug')->all());
        $this->assertSame([$heist->id], $title->keywords()->pluck('keywords.id')->all());
        $this->assertDatabaseCount('production_companies', 0);
        $this->assertDatabaseCount('title_production_company', 0);
        $this->assertModelExists($title);
    }
}
