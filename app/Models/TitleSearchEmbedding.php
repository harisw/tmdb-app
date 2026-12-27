<?php

namespace App\Models;

use Database\Factories\TitleSearchEmbeddingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $title_id
 * @property string $embedding
 * @property int $document_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Title $title
 */
class TitleSearchEmbedding extends Model
{
    /** @use HasFactory<TitleSearchEmbeddingFactory> */
    use HasFactory;

    public const DIMENSIONS = 512;

    protected $primaryKey = 'title_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $hidden = ['embedding'];

    /**
     * @return BelongsTo<Title, $this>
     */
    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class);
    }
}
