<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Title;
use App\Models\TitleSimilarity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use RuntimeException;

class E2eSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('e2e')) {
            throw new RuntimeException('E2eSeeder only runs with APP_ENV=e2e.');
        }

        $this->call([LanguageSeeder::class, CountrySeeder::class]);

        /** @var array{genres: list<array{slug: string, name: string}>, keywords: list<array{slug: string, name: string}>, titles: list<array{slug: string, name: string, type: string, genres: list<string>, keywords: list<string>, releaseDate: string, popularity: int}>, fillerTitles: array{name: string, type: string, genre: string, count: int}, fillerKeywords: array{name: string, count: int}, similarities: array<string, list<string>>} $catalogue */
        $catalogue = json_decode((string) file_get_contents(base_path('tests/e2e/fixtures/catalogue.json')), true, flags: JSON_THROW_ON_ERROR);

        $genres = collect($catalogue['genres'])
            ->mapWithKeys(fn (array $genre) => [$genre['slug'] => Genre::updateOrCreate(['slug' => $genre['slug']], ['name' => $genre['name']])]);

        $keywords = collect($catalogue['keywords'])
            ->mapWithKeys(fn (array $keyword) => [$keyword['slug'] => Keyword::updateOrCreate(['slug' => $keyword['slug']], ['name' => $keyword['name']])]);

        $languageId = Language::findByCode('en')->id;

        $titles = collect($catalogue['titles'])->mapWithKeys(function (array $entry) use ($genres, $keywords, $languageId) {
            $title = $this->title($entry, $languageId);
            $title->genres()->sync($genres->only($entry['genres'])->pluck('id'));
            $title->keywords()->sync($keywords->only($entry['keywords'])->pluck('id'));

            return [$entry['slug'] => $title];
        });

        $this->seedFillers($catalogue['fillerTitles'], $catalogue['fillerKeywords'], $genres, $languageId);
        $this->seedSimilarities($catalogue['similarities'], $titles);

        $this->call(CountsSeeder::class);
        Artisan::call('titles:refresh-searchable');
    }

    /**
     * @param  array{slug: string, name: string, type: string, releaseDate: string, popularity: int}  $entry
     */
    private function title(array $entry, int $languageId): Title
    {
        return Title::updateOrCreate(['slug' => $entry['slug']], [
            'name' => $entry['name'],
            'type' => $entry['type'],
            'release_date' => $entry['releaseDate'],
            'popularity' => $entry['popularity'],
            'rating' => 7.5,
            'status' => 'Released',
            'runtime' => 110,
            'overview' => "{$entry['name']} is part of the end-to-end test catalogue.",
            'language_id' => $languageId,
        ]);
    }

    /**
     * @param  array{name: string, type: string, genre: string, count: int}  $titleSpec
     * @param  array{name: string, count: int}  $keywordSpec
     * @param  Collection<string, Genre>  $genres
     */
    private function seedFillers(array $titleSpec, array $keywordSpec, Collection $genres, int $languageId): void
    {
        $fillers = collect(range(1, $titleSpec['count']))->map(function (int $n) use ($titleSpec, $genres, $languageId) {
            $name = sprintf('%s %02d', $titleSpec['name'], $n);
            $title = $this->title([
                'slug' => Str::slug($name),
                'name' => $name,
                'type' => $titleSpec['type'],
                'releaseDate' => now()->setDate(2000, 1, 1)->addDays($n)->toDateString(),
                'popularity' => $n,
            ], $languageId);
            $title->genres()->sync([$genres[$titleSpec['genre']]->id]);

            return $title;
        });

        $motifIdsByFiller = collect(range(1, $keywordSpec['count']))
            ->map(function (int $n) use ($keywordSpec) {
                $name = sprintf('%s %02d', $keywordSpec['name'], $n);

                return Keyword::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id;
            })
            ->groupBy(fn (int $id, int $index) => $index % $fillers->count(), preserveKeys: false);

        $fillers->each(fn (Title $title, int $index) => $title->keywords()->sync($motifIdsByFiller->get($index, collect())));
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
