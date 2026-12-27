<?php

namespace Tests\Feature\Migrations;

use App\Models\Title;
use App\Models\TitleEmbedding;
use App\Services\Llm\OpenAIEmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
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

    public function test_moves_embeddings_out_of_titles_and_back(): void
    {
        $embedded = Title::factory()->embedded([3 => 1.0])->create();
        Title::factory()->create();
        $literal = $embedded->embedding->embedding;

        $this->migration('drop_embedding_from_titles_table')->down();
        $this->migration('create_title_embeddings_table')->down();

        $this->assertFalse(Schema::hasTable('title_embeddings'));
        $this->assertSame([$embedded->id], DB::table('titles')->whereNotNull('embedding')->pluck('id')->all());

        $this->migration('create_title_embeddings_table')->up();
        $this->migration('drop_embedding_from_titles_table')->up();

        $this->assertFalse(Schema::hasColumn('titles', 'embedding'));
        $this->assertSame([$embedded->id => $literal], TitleEmbedding::pluck('embedding', 'title_id')->all());
        $this->assertSame(OpenAIEmbeddingService::vectorArrayToLiteral(array_replace(array_fill(0, TitleEmbedding::DIMENSIONS, 0), [3 => 1])), $literal);
    }

    public function test_leaves_the_age_of_moved_embeddings_unknown(): void
    {
        Title::factory()->embedded()->create();
        $this->migration('drop_embedding_from_titles_table')->down();
        $this->migration('create_title_embeddings_table')->down();

        $this->migration('create_title_embeddings_table')->up();

        $this->assertNull(TitleEmbedding::sole()->updated_at);
    }
}
