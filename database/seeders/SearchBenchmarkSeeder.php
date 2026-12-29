<?php

namespace Database\Seeders;

use App\Domain\Enums\Gender;
use App\Domain\Enums\StreamType;
use App\Jobs\GenerateSearchEmbeddingsChunkJob;
use App\Models\Country;
use App\Models\CountryProvider;
use App\Models\Language;
use App\Models\Title;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * @phpstan-type Entry array{slug: string, name: string, type: string, language: string, release_date: string|null, runtime: int|null, popularity: float, overview: string, genres: list<string>, keywords: list<string>, companies: list<string>, services: list<string>, people: list<array{name: string, job: string}>}
 */
class SearchBenchmarkSeeder extends Seeder
{
    public const COUNTRY = 'US';

    private const EMBEDDING_CHUNK = 100;

    public function run(): void
    {
        $database = DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_eval')) {
            throw new RuntimeException("Refusing to run on \"{$database}\". This seeder truncates tables, so point DB_DATABASE at a database whose name ends in _eval.");
        }

        DB::statement('TRUNCATE titles, genres, keywords, production_companies, people, languages, countries, providers RESTART IDENTITY CASCADE');
        $this->call([LanguageSeeder::class, CountrySeeder::class]);

        /** @var list<Entry> $entries */
        $entries = File::json(database_path('eval/catalogue.json'), JSON_THROW_ON_ERROR);

        DB::transaction(fn () => $this->insertCatalogue(collect($entries)));

        Title::query()->orderBy('id')->pluck('id')->chunk(self::EMBEDDING_CHUNK)->each(
            fn (Collection $ids) => GenerateSearchEmbeddingsChunkJob::dispatchSync($ids->values()->all()),
        );
        Artisan::call('titles:refresh-searchable');
    }

    /**
     * @param  Collection<int, Entry>  $entries
     */
    private function insertCatalogue(Collection $entries): void
    {
        $genres = $this->insertNamed('genres', $entries->pluck('genres')->flatten());
        $keywords = $this->insertNamed('keywords', $entries->pluck('keywords')->flatten());
        $companies = $this->insertNamed('production_companies', $entries->pluck('companies')->flatten());
        $people = $this->insertNamed('people', $entries->pluck('people.*.name')->flatten(), ['gender' => Gender::NOT_SPECIFIED->value]);
        $services = $this->insertNamed('providers', $entries->pluck('services')->flatten());
        $offers = $this->offersFor($services);
        $languages = Language::pluck('id', 'code');

        foreach ($entries as $entry) {
            $title = Title::create([
                ...collect($entry)->only(['slug', 'name', 'type', 'release_date', 'runtime', 'popularity', 'overview']),
                'language_id' => $languages[$entry['language']],
                'rating' => 7,
                'status' => 'Released',
            ]);
            $title->genres()->attach($genres->only($entry['genres'])->values());
            $title->keywords()->attach($keywords->only($entry['keywords'])->values());
            $title->companies()->attach($companies->only($entry['companies'])->values());

            $title->titleProviders()->createMany($offers->only($entry['services'])->values());

            foreach ($entry['people'] as $order => $person) {
                $title->people()->attach($people[$person['name']], ['job' => $person['job'], 'order' => $order]);
            }
        }
    }

    /**
     * @param  Collection<string, int>  $services
     * @return Collection<string, array{country_provider_id: int, country_id: int, provider_id: int, type: StreamType}>
     */
    private function offersFor(Collection $services): Collection
    {
        $country = Country::firstWhere('iso2', self::COUNTRY);

        return $services->map(fn (int $providerId) => [
            'country_provider_id' => CountryProvider::create(['country_id' => $country->id, 'provider_id' => $providerId])->id,
            'country_id' => $country->id,
            'provider_id' => $providerId,
            'type' => StreamType::FLATRATE,
        ]);
    }

    /**
     * @param  Collection<int, string>  $names
     * @param  array<string, mixed>  $attributes
     * @return Collection<string, int>
     */
    private function insertNamed(string $table, Collection $names, array $attributes = []): Collection
    {
        $names->unique()->values()
            ->map(fn (string $name, int $index) => ['name' => $name, 'slug' => "{$table}-{$index}", ...$attributes])
            ->chunk(1000)
            ->each(fn (Collection $rows) => DB::table($table)->insert($rows->all()));

        return DB::table($table)->pluck('id', 'name');
    }
}
