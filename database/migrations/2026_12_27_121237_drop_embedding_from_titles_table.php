<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE INDEX title_embeddings_hnsw_idx ON title_embeddings
        USING hnsw (embedding halfvec_cosine_ops)');
        DB::statement('ALTER TABLE titles DROP COLUMN embedding');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE titles ADD COLUMN embedding vector(1536)');
        DB::statement('UPDATE titles SET embedding = title_embeddings.embedding::vector(1536)
        FROM title_embeddings WHERE title_embeddings.title_id = titles.id');
        DB::statement('CREATE INDEX titles_embedding_hnsw_idx ON titles
        USING hnsw (embedding vector_cosine_ops)
        WITH (m = 16, ef_construction = 64)');
        DB::statement('DROP INDEX title_embeddings_hnsw_idx');
    }
};
