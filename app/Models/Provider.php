<?php

namespace App\Models;

use App\Models\Concerns\HasTitleCount;
use Database\Factories\ProviderFactory;
use GeneaLabs\LaravelModelCaching\CachedModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $img_logo
 * @property int $priority
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Country> $countries
 * @property-read int|null $countries_count
 * @property-read Collection<int, CountryProvider> $countryProviders
 * @property-read int|null $country_providers_count
 * @property-read Collection<int, ProviderAlias> $aliases
 *
 * @method static \Database\Factories\ProviderFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereImgLogo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereUpdatedAt($value)
 *
 * @property int $count
 * @property-read Collection<int, Title> $titles
 * @property-read int|null $titles_count
 * @property-read mixed $url
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Provider whereCount($value)
 *
 * @mixin \Eloquent
 */
class Provider extends CachedModel
{
    /** @use HasFactory<ProviderFactory> */
    use HasFactory;

    use HasTitleCount;

    protected $fillable = [
        'slug',
        'name',
        'img_logo',
        'priority',
    ];

    protected $appends = ['url'];

    protected $casts = [
        'slug' => 'string',
        'name' => 'string',
        'img_logo' => 'string',
        'priority' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) => route('titles-by-provider', $attributes['slug'], absolute: false)
        );
    }

    /**
     * @return BelongsToMany<Title, $this>
     */
    public function titles(): BelongsToMany
    {
        return $this->belongsToMany(Title::class, 'title_providers');
    }

    /**
     * @return HasMany<CountryProvider, $this>
     */
    public function countryProviders(): HasMany
    {
        return $this->hasMany(CountryProvider::class);
    }

    /**
     * @return BelongsToMany<Country, $this>
     */
    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'country_providers')
            ->withPivot('priority');
    }

    /**
     * @return HasMany<ProviderAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(ProviderAlias::class);
    }
}
