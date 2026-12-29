<?php

namespace App\Services\Search;

use App\Data\DTOs\Search\AnswerPick;
use App\Services\Llm\LlmGateway;
use Illuminate\Support\Collection;

class FaithfulnessJudge
{
    private const MODEL = 'gpt-5.4-mini';

    private const TIMEOUT_SECONDS = 60;

    private const INSTRUCTIONS = <<<'PROMPT'
        You check whether recommendations stick to their source. The user's message holds catalogue entries, each followed by the reason given for recommending it.

        Split every reason into its separate factual claims about the title. Skip opinions and statements about how well the title suits the reader.
        Mark a claim as supported only when that title's own entry states it or directly implies it. A claim that is true but missing from the entry is not supported.
        PROMPT;

    private const RESPONSE_FORMAT = [
        'type' => 'json_schema',
        'json_schema' => [
            'name' => 'verdicts',
            'strict' => true,
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'claims' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'claim' => ['type' => 'string'],
                                'supported' => ['type' => 'boolean'],
                            ],
                            'required' => ['claim', 'supported'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['claims'],
                'additionalProperties' => false,
            ],
        ],
    ];

    public function __construct(private readonly LlmGateway $gateway) {}

    /**
     * @param  Collection<int, AnswerPick>  $picks
     */
    public function score(Collection $picks): ?float
    {
        if ($picks->isEmpty()) {
            return null;
        }

        $output = $this->gateway->generate(
            'judge-faithfulness',
            self::INSTRUCTIONS,
            $picks->map(fn (AnswerPick $pick) => "Entry:\n{$pick->evidence}\nReason: {$pick->reason}")->join("\n\n"),
            ['model' => self::MODEL, 'reasoning_effort' => 'low', 'response_format' => self::RESPONSE_FORMAT, 'max_completion_tokens' => 4000],
            self::TIMEOUT_SECONDS,
        );

        return collect(array_column(json_decode($output, true)['claims'], 'supported'))
            ->avg(fn (bool $supported) => (float) $supported);
    }
}
