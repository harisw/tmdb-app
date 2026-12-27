<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('title_embeddings', function (Blueprint $table) {
            $table->foreignId('title_id')->primary()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE title_embeddings ADD COLUMN embedding halfvec(1536) NOT NULL');
        DB::statement('INSERT INTO title_embeddings (title_id, embedding, created_at, updated_at)
        SELECT id, embedding::halfvec(1536), now(), now() FROM titles WHERE embedding IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('title_embeddings');
    }
};
