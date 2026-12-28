<?php

namespace Tests\Feature\Service\Search;

use App\Data\DTOs\Search\AnswerPick;
use App\Models\Title;
use App\Services\Search\FaithfulnessJudge;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FaithfulnessJudgeTest extends TestCase
{
    /**
     * @param  list<bool>  $verdicts
     */
    private function judge(array $verdicts): ?float
    {
        config(['services.llm.providers' => ['openai'], 'services.openai.key' => 'key']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'claims' => array_map(fn (bool $supported) => ['claim' => 'A claim.', 'supported' => $supported], $verdicts),
        ])]]]])]);

        return app(FaithfulnessJudge::class)->score(collect([
            new AnswerPick(new Title, evidence: 'Runtime: 91 minutes', reason: 'It runs for 91 minutes.'),
        ]));
    }

    public function test_scores_the_share_of_supported_claims(): void
    {
        $this->assertSame(0.75, $this->judge([true, true, false, true]));
    }

    public function test_judges_with_its_own_model(): void
    {
        config(['services.openai.llm_model' => 'gpt-answers']);

        $this->judge([true]);

        Http::assertSent(fn (Request $request) => $request['model'] === 'gpt-5.4-mini');
    }

    public function test_has_no_score_when_the_reasons_make_no_claims(): void
    {
        $this->assertNull($this->judge([]));
    }
}
