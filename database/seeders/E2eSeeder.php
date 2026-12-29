<?php

namespace Database\Seeders;

use App\Domain\Enums\FeatureFlag;
use App\Domain\Enums\StreamType;
use App\Models\Country;
use App\Models\CountryProvider;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleEmbedding;
use App\Models\TitleProvider;
use App\Models\TitleSimilarity;
use App\Services\Llm\OpenAIEmbeddingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * @phpstan-type TitleEntry array{slug: string, name: string, type: string, genres: list<string>, keywords: list<string>, releaseDate: string, popularity: int}
 * @phpstan-type ProviderEntry array{slug: string, name: string, titles: list<string>}
 * @phpstan-type Catalogue array{genres: list<array{slug: string, name: string}>, keywords: list<array{slug: string, name: string}>, titles: list<TitleEntry>, fillerTitles: array{name: string, type: string, genre: string, count: int}, fillerKeywords: array{name: string, count: int}, providers: list<ProviderEntry>, fillerProviders: array{name: string, count: int}, providerCountry: string, similarities: array<string, list<string>>}
 */
class E2eSeeder extends Seeder
{
    private const TITLE_DIMENSION_OFFSET = 64;

    /** @var Collection<string, Genre> */
    private Collection $genres;

    private int $languageId;

    public function run(): void
    {
        if (! app()->environment('e2e')) {
            throw new RuntimeException('E2eSeeder only runs with APP_ENV=e2e.');
        }

        $this->call([LanguageSeeder::class, CountrySeeder::class]);

        /** @var Catalogue $catalogue */
        $catalogue = json_decode((string) file_get_contents(base_path('tests/e2e/fixtures/catalogue.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->genres = collect($catalogue['genres'])
            ->mapWithKeys(fn (array $genre) => [$genre['slug'] => Genre::updateOrCreate(['slug' => $genre['slug']], ['name' => $genre['name']])]);
        $this->languageId = Language::findByCode('en')->id;

        $keywords = collect($catalogue['keywords'])
            ->mapWithKeys(fn (array $keyword) => [$keyword['slug'] => Keyword::updateOrCreate(['slug' => $keyword['slug']], ['name' => $keyword['name']])]);

        $titles = collect($catalogue['titles'])->mapWithKeys(function (array $entry, int $position) use ($keywords) {
            $title = $this->title($entry, $position);
            $title->keywords()->sync($keywords->only($entry['keywords'])->pluck('id'));

            return [$entry['slug'] => $title];
        });

        $fillers = $this->seedFillerTitles($catalogue['fillerTitles'], $titles->count());
        $this->seedFillerKeywords($catalogue['fillerKeywords'], $fillers);
        $this->seedProviders($catalogue, $titles, $fillers);
        $this->seedSimilarities($catalogue['similarities'], $titles);

        FeatureFlag::SearchAnswers->setActive(true);
        $this->call(CountsSeeder::class);
        Artisan::call('titles:refresh-searchable');
    }

    /**
     * @param  TitleEntry  $entry
     */
    private function title(array $entry, int $position = 0): Title
    {
        $title = Title::updateOrCreate(['slug' => $entry['slug']], [
            'name' => $entry['name'],
            'type' => $entry['type'],
            'release_date' => $entry['releaseDate'],
            'popularity' => $entry['popularity'],
            'rating' => 7.5,
            'status' => 'Released',
            'runtime' => 110,
            'overview' => "{$entry['name']} is part of the end-to-end test catalogue.",
            'language_id' => $this->languageId,
        ]);
        $title->embedding()->updateOrCreate([], ['embedding' => $this->embedding($entry['genres'], $position)]);
        $title->genres()->sync($this->genres->only($entry['genres'])->pluck('id'));

        return $title;
    }

    /**
     * @param  list<string>  $genreSlugs
     */
    private function embedding(array $genreSlugs, int $position): string
    {
        $genreDimensions = $this->genres->keys()->flip();
        $vector = array_fill(0, TitleEmbedding::DIMENSIONS, 0.0);

        foreach ($genreSlugs as $slug) {
            $vector[$genreDimensions[$slug]] = 1.0;
        }
        $vector[self::TITLE_DIMENSION_OFFSET + $position] = 0.25;

        return OpenAIEmbeddingService::vectorArrayToLiteral($vector);
    }

    /**
     * @param  array{name: string, type: string, genre: string, count: int}  $spec
     * @return Collection<int, Title>
     */
    private function seedFillerTitles(array $spec, int $positionOffset): Collection
    {
        return collect(range(1, $spec['count']))->map(function (int $n) use ($spec, $positionOffset) {
            $name = sprintf('%s %02d', $spec['name'], $n);

            return $this->title([
                'slug' => Str::slug($name),
                'name' => $name,
                'type' => $spec['type'],
                'genres' => [$spec['genre']],
                'keywords' => [],
                'releaseDate' => now()->setDate(2000, 1, 1)->addDays($n)->toDateString(),
                'popularity' => $n,
            ], $positionOffset + $n);
        });
    }

    /**
     * @param  array{name: string, count: int}  $spec
     * @param  Collection<int, Title>  $fillers
     */
    private function seedFillerKeywords(array $spec, Collection $fillers): void
    {
        $keywordIdsByFiller = collect(range(1, $spec['count']))
            ->map(function (int $n) use ($spec) {
                $name = sprintf('%s %02d', $spec['name'], $n);

                return Keyword::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
            })
            ->groupBy(fn (int $id, int $index) => $index % $fillers->count(), preserveKeys: false);

        $fillers->each(fn (Title $title, int $index) => $title->keywords()->sync($keywordIdsByFiller->get($index, collect())));
    }

    /**
     * @param  Catalogue  $catalogue
     * @param  Collection<string, Title>  $titles
     * @param  Collection<int, Title>  $fillers
     */
    private function seedProviders(array $catalogue, Collection $titles, Collection $fillers): void
    {
        $countryId = Country::where('iso2', $catalogue['providerCountry'])->value('id');

        $fillerProviders = collect(range(1, $catalogue['fillerProviders']['count']))->map(function (int $n) use ($catalogue, $fillers) {
            $name = sprintf('%s %02d', $catalogue['fillerProviders']['name'], $n);

            return ['slug' => Str::slug($name), 'name' => $name, 'titles' => [$fillers[($n - 1) % $fillers->count()]]];
        });

        $named = collect($catalogue['providers'])->map(fn (array $entry) => [
            ...$entry,
            'titles' => $titles->only($entry['titles'])->values()->all(),
        ]);

        foreach ($named->concat($fillerProviders) as $entry) {
            $provider = Provider::updateOrCreate(['slug' => $entry['slug']], ['name' => $entry['name']]);
            $countryProvider = CountryProvider::updateOrCreate(['country_id' => $countryId, 'provider_id' => $provider->id]);

            foreach ($entry['titles'] as $title) {
                TitleProvider::updateOrCreate([
                    'title_id' => $title->id,
                    'country_provider_id' => $countryProvider->id,
                    'type' => StreamType::FLATRATE,
                ], [
                    'country_id' => $countryId,
                    'provider_id' => $provider->id,
                ]);
            }
        }
    }

    /**
     * @param  array<string, list<string>>  $similarities
     * @param  Collection<string, Title>  $titles
     */
    private function seedSimilarities(array $similarities, Collection $titles): void
    {
        foreach ($similarities as $from => $neighbours) {
            TitleSimilarity::upsert(
                collect($neighbours)->values()->map(fn (string $to, int $rank) => [
                    'title_id' => $titles[$from]->id,
                    'similar_title_id' => $titles[$to]->id,
                    'score' => round(0.9 - $rank * 0.1, 2),
                    'reasons' => '[]',
                ])->all(),
                ['title_id', 'similar_title_id'],
                ['score', 'reasons'],
            );
        }
    }
}
