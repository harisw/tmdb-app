<?php

namespace App\Services\Search;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\Search\AnswerPick;
use App\Data\DTOs\Search\TitleAnswer;
use App\Data\DTOs\SearchFiltersData;
use App\Models\Title;
use App\Models\TitleProvider;
use App\Services\Catalog\TitleRelations;
use App\Services\Llm\LlmGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class TitleAnswerService
{
    private const CANDIDATE_LIMIT = 10;

    private const TIMEOUT_SECONDS = 15;

    private const INSTRUCTIONS = <<<'PROMPT'
        You recommend films and series from a catalogue. The user's message holds a question and numbered candidates.

        Pick up to five candidates that answer the question, best first. Every pick must meet every condition in the question, such as length, year, genre, type, original language, studio or streaming service. Pick nothing when no candidate fits.

        Name the language the question is written in, then give each pick a one-sentence reason in that same language. Use only facts stated in that candidate's entry, never your own knowledge of the title.
        PROMPT;

    private const RESPONSE_FORMAT = [
        'type' => 'json_schema',
        'json_schema' => [
            'name' => 'recommendations',
            'strict' => true,
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'language' => ['type' => 'string'],
                    'picks' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'candidate' => ['type' => 'integer'],
                                'reason' => ['type' => 'string'],
                            ],
                            'required' => ['candidate', 'reason'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['language', 'picks'],
                'additionalProperties' => false,
            ],
        ],
    ];

    public function __construct(
        private readonly TitleSearchService $search,
        private readonly SearchDocumentBuilder $documents,
        private readonly LlmGateway $gateway,
    ) {}

    public function answer(SearchFiltersData $filters, ViewerContext $viewer): TitleAnswer
    {
        $candidates = $this->search->top($filters, self::CANDIDATE_LIMIT, [
            ...TitleRelations::detail($viewer),
            ...SearchDocumentBuilder::relations(),
            'language',
            'companies' => fn ($query) => $query->orderBy('production_companies.id'),
        ]);

        return new TitleAnswer($candidates, $candidates->isEmpty() ? collect() : $this->pick((string) $filters->q, $candidates, $viewer));
    }

    /**
     * @param  Collection<int, Title>  $candidates
     * @return Collection<int, AnswerPick>
     */
    private function pick(string $question, Collection $candidates, ViewerContext $viewer): Collection
    {
        $entries = $candidates->mapWithKeys(fn (Title $title, int $index) => [$index + 1 => $this->entry($title, $viewer)]);

        return collect($this->generate($question, $entries))
            ->unique('candidate')
            ->filter(fn (array $pick) => $entries->has($pick['candidate']))
            ->map(fn (array $pick) => new AnswerPick(
                title: $candidates[$pick['candidate'] - 1],
                evidence: $entries[$pick['candidate']],
                reason: $pick['reason'],
            ))
            ->values();
    }

    /**
     * @param  Collection<int, string>  $entries
     * @return list<array{candidate: int, reason: string}>
     */
    private function generate(string $question, Collection $entries): array
    {
        $input = $entries
            ->map(fn (string $entry, int $number) => "Candidate {$number}\n{$entry}")
            ->prepend("Question: {$question}")
            ->join("\n\n");

        $output = Cache::remember(
            'search-answer:'.sha1(self::INSTRUCTIONS.$input),
            now()->addWeek(),
            fn () => $this->gateway->generate(
                'answer-search',
                self::INSTRUCTIONS,
                $input,
                ['response_format' => self::RESPONSE_FORMAT, 'max_completion_tokens' => 800],
                self::TIMEOUT_SECONDS,
            ),
        );

        return json_decode($output, true)['picks'];
    }

    private function entry(Title $title, ViewerContext $viewer): string
    {
        $services = $viewer->countryId ? $this->streamingServices($title) : '';

        return collect([
            $this->documents->build($title),
            "Type: {$title->type->value}",
            $title->release_date ? "Released: {$title->release_date->year}" : null,
            $title->runtime ? "Runtime: {$title->runtime} minutes" : null,
            "Original language: {$title->language->name}",
            $title->companies->isNotEmpty() ? 'Studios: '.$title->companies->pluck('name')->join(', ') : null,
            $services ? "Streams on: {$services}" : null,
        ])->filter()->join("\n");
    }

    private function streamingServices(Title $title): string
    {
        return $title->titleProviders
            ->filter(fn (TitleProvider $offer) => $offer->type->isIncluded())
            ->pluck('provider.name')
            ->join(', ');
    }
}
