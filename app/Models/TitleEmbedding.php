<?php

namespace App\Models;

use Database\Factories\TitleEmbeddingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $title_id
 * @property string $embedding
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Title $title
 */
class TitleEmbedding extends Model
{
    /** @use HasFactory<TitleEmbeddingFactory> */
    use HasFactory;

    public const DIMENSIONS = 1536;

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
