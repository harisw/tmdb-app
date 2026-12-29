<?php

namespace Tests\Feature\Http\Controllers;

use App\Domain\Enums\FeatureFlag;
use App\Domain\Enums\StreamType;
use App\Models\Country;
use App\Models\Genre;
use App\Models\Language;
use App\Models\ProductionCompany;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
use App\Models\TitleSearchEmbedding;
use App\Models\User;
use Database\Factories\TitleSearchEmbeddingFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SearchAnswerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        FeatureFlag::SearchAnswers->setActive(true);
        config(['services.llm.providers' => ['openai'], 'services.openai.key' => 'key']);
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  list<array{candidate: int, reason: string}>  $picks
     */
    private function llmPicks(array $picks): void
    {
        Http::fake(fn (Request $request) => str_ends_with($request->url(), '/chat/completions')
            ? Http::response(['choices' => [['message' => ['content' => json_encode(['picks' => $picks])]]]])
            : Http::response(['data' => [['index' => 0, 'embedding' => TitleSearchEmbeddingFactory::unitVector(3)]]]));
    }

    private function searchableTitle(array $overrides = []): Title
    {
        $title = Title::factory()->create($overrides);
        TitleSearchEmbedding::factory()->for($title)->pointingAt(3)->create();

        return $title;
    }

    private function offer(Title $title, Country $country, string $service, StreamType $type): void
    {
        TitleProvider::factory()->for($title)->for($country)->for(Provider::factory()->create(['name' => $service]))->create(['type' => $type]);
    }

    public function test_returns_the_picked_titles_with_their_reasons(): void
    {
        $title = $this->searchableTitle(['name' => 'Gravity', 'overview' => 'Astronauts are stranded in orbit.', 'runtime' => 91, 'release_date' => '2013-10-03', 'language_id' => Language::factory()->create(['name' => 'English'])]);
        $title->companies()->attach(ProductionCompany::factory()->create(['name' => 'Heyday Films']));
        $title->companies()->attach(ProductionCompany::factory()->create(['name' => 'Esperanto Filmoj']));
        $this->llmPicks([['candidate' => 1, 'reason' => 'It runs for 91 minutes.']]);

        $this->getJson('/search/answer?q=space film under two hours')
            ->assertOk()
            ->assertJsonCount(1, 'picks')
            ->assertJsonPath('picks.0.title.id', $title->id)
            ->assertJsonPath('picks.0.reason', 'It runs for 91 minutes.');

        Http::assertSent(fn (Request $request) => str_contains(
            $request['messages'][1]['content'] ?? '',
            "Question: space film under two hours\n\nCandidate 1\nGravity\nAstronauts are stranded in orbit.\nType: movie\nReleased: 2013\nRuntime: 91 minutes\nOriginal language: English\nStudios: Heyday Films, Esperanto Filmoj",
        ));
    }

    public function test_tells_the_llm_where_a_title_streams_in_the_viewers_country(): void
    {
        $title = $this->searchableTitle();
        $here = Country::factory()->create();
        $this->offer($title, $here, 'Netflix', StreamType::FLATRATE);
        $this->offer($title, $here, 'Rental Store', StreamType::RENT);
        $this->offer($title, Country::factory()->create(), 'Elsewhere', StreamType::FLATRATE);
        $this->actingAs(User::factory()->for($here)->create());
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything on Netflix')->assertOk();

        Http::assertSent(fn (Request $request) => str_ends_with($request['messages'][1]['content'] ?? '', "\nStreams on: Netflix"));
    }

    public function test_does_not_name_streaming_services_when_the_country_is_unknown(): void
    {
        $this->offer($this->searchableTitle(), Country::factory()->create(), 'Netflix', StreamType::FLATRATE);
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything')->assertOk();

        Http::assertSent(fn (Request $request) => isset($request['messages']) && ! str_contains($request['messages'][1]['content'], 'Streams on'));
    }

    public function test_drops_picks_that_are_not_candidates_and_repeats(): void
    {
        $title = $this->searchableTitle();
        $this->llmPicks([
            ['candidate' => 7, 'reason' => 'Invented.'],
            ['candidate' => 1, 'reason' => 'Fits.'],
            ['candidate' => 1, 'reason' => 'Again.'],
        ]);

        $this->getJson('/search/answer?q=anything')
            ->assertJsonCount(1, 'picks')
            ->assertJsonPath('picks.0.title.id', $title->id)
            ->assertJsonPath('picks.0.reason', 'Fits.');
    }

    public function test_only_offers_candidates_that_match_the_filters(): void
    {
        $this->searchableTitle(['name' => 'Unfiltered']);
        $comedy = $this->searchableTitle(['name' => 'Filtered']);
        $comedy->genres()->attach(Genre::factory()->create(['slug' => 'comedy']));
        $this->llmPicks([['candidate' => 1, 'reason' => 'Fits.'], ['candidate' => 2, 'reason' => 'Fits.']]);

        $this->getJson('/search/answer?q=anything&gen[]=comedy')
            ->assertJsonCount(1, 'picks')
            ->assertJsonPath('picks.0.title.id', $comedy->id);
    }

    public function test_does_not_call_the_llm_without_candidates(): void
    {
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything')->assertOk()->assertExactJson(['picks' => []]);

        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/chat/completions'));
    }

    public function test_asks_the_llm_once_for_a_repeated_question(): void
    {
        $this->searchableTitle();
        $this->llmPicks([['candidate' => 1, 'reason' => 'Fits.']]);

        $this->getJson('/search/answer?q=anything');
        $this->getJson('/search/answer?q=anything')->assertJsonCount(1, 'picks');

        $this->assertCount(1, Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/chat/completions')));
    }

    public function test_responds_with_service_unavailable_when_every_provider_fails(): void
    {
        $this->searchableTitle();
        Http::fake(fn (Request $request) => str_ends_with($request->url(), '/chat/completions')
            ? Http::response(status: 500)
            : Http::response(['data' => [['index' => 0, 'embedding' => TitleSearchEmbeddingFactory::unitVector(3)]]]));

        $this->getJson('/search/answer?q=anything')->assertServiceUnavailable();
    }

    public function test_requires_a_question(): void
    {
        $this->getJson('/search/answer?gen[]=comedy')->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_is_not_found_while_the_flag_is_off(): void
    {
        FeatureFlag::SearchAnswers->setActive(false);

        $this->getJson('/search/answer?q=anything')->assertNotFound();
        $this->get('/search-all')->assertInertia(fn ($page) => $page->where('canAsk', false));
    }

    public function test_guests_can_ask(): void
    {
        auth()->logout();
        $title = $this->searchableTitle();
        $this->llmPicks([['candidate' => 1, 'reason' => 'Fits.']]);

        $this->getJson('/search/answer?q=anything')->assertOk()->assertJsonPath('picks.0.title.id', $title->id);
        $this->get('/search-all')->assertInertia(fn ($page) => $page->where('canAsk', true));
    }

    public function test_limits_the_questions_from_one_address(): void
    {
        config(['search.question_limits.per_ip_in_five_minutes' => 1]);
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything')->assertOk();
        $this->getJson('/search/answer?q=anything')->assertTooManyRequests();
        $this->getJson('/search?q=anything')->assertOk();

        $this->travel(5)->minutes();
        $this->getJson('/search/answer?q=anything')->assertOk();
    }

    public function test_tells_visitors_behind_cloudflare_apart(): void
    {
        auth()->logout();
        config(['search.question_limits.per_ip_in_five_minutes' => 1]);
        $this->llmPicks([]);
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.7']);

        $this->getJson('/search/answer?q=anything', ['X-Forwarded-For' => '203.0.113.1'])->assertOk();
        $this->getJson('/search/answer?q=anything', ['X-Forwarded-For' => '203.0.113.2'])->assertOk();
        $this->getJson('/search/answer?q=anything', ['X-Forwarded-For' => '198.51.100.1, 203.0.113.2'])->assertTooManyRequests();
    }

    public function test_ignores_a_forwarded_address_that_did_not_come_through_cloudflare(): void
    {
        auth()->logout();
        config(['search.question_limits.per_ip_in_five_minutes' => 1]);
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything', ['X-Forwarded-For' => '203.0.113.1'])->assertOk();
        $this->getJson('/search/answer?q=anything', ['X-Forwarded-For' => '203.0.113.2'])->assertTooManyRequests();
    }

    public function test_limits_the_questions_from_everyone_in_a_day(): void
    {
        config(['search.question_limits.per_day' => 1]);
        $this->llmPicks([]);

        $this->getJson('/search/answer?q=anything')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->getJson('/search/answer?q=anything')->assertTooManyRequests();
    }

    public function test_logs_how_long_each_step_took_without_the_question(): void
    {
        $this->searchableTitle();
        $this->llmPicks([['candidate' => 1, 'reason' => 'Fits.']]);
        Log::spy();

        $this->getJson('/search/answer?q=space film')->assertOk();

        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'Search latency'
            && $context['route'] === 'search-answer'
            && $context['status'] === Response::HTTP_OK
            && array_keys($context['steps_ms']) === ['boot', 'full_text', 'trigram', 'embedding', 'vector_search', 'load_titles', 'answer-search:openai']
            && abs($context['total_ms'] - array_sum($context['steps_ms']) - $context['other_ms']) < 0.2
            && ! str_contains(json_encode($context), 'space film'))->once();
    }

    public function test_the_home_page_offers_answers_while_the_flag_is_on(): void
    {
        auth()->logout();
        $this->get('/')->assertInertia(fn ($page) => $page->where('canAsk', true));

        FeatureFlag::SearchAnswers->setActive(false);
        $this->get('/')->assertInertia(fn ($page) => $page->where('canAsk', false));
    }

    public function test_the_find_more_page_offers_answers_and_keeps_its_filters(): void
    {
        $this->get('/search-all?gen[]=comedy')->assertInertia(fn ($page) => $page
            ->where('canAsk', true)
            ->where('filters', ['q' => null, 'lang' => [], 'gen' => ['comedy'], 'tag' => []]));
    }
}
