<?php

namespace Tests\Unit\Services\Llm;

use App\Services\Llm\HttpRecorder;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Sleep;
use LogicException;
use PHPUnit\Framework\TestCase;

class HttpRecorderTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/'.uniqid('recordings-', true);
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }

        parent::tearDown();
    }

    private function send(HttpRecorder $recorder, string $body, Response ...$responses): string
    {
        return (string) $recorder(new MockHandler($responses))(new Request('POST', 'https://api.test/chat', body: $body), [])->wait()->getBody();
    }

    public function test_replays_a_recorded_response_with_its_latency(): void
    {
        $recorder = new HttpRecorder($this->path, recording: true);
        $this->send($recorder, 'question', new Response(200, body: 'answer'));
        $recorder->save();

        $replay = new HttpRecorder($this->path, recording: false);

        $this->assertSame('answer', $this->send($replay, 'question'));
        $this->assertGreaterThan(0, $replay->replayedMilliseconds());
    }

    public function test_reports_a_request_that_was_never_recorded(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('--record');

        $this->send(new HttpRecorder($this->path, recording: false), 'question');
    }

    public function test_recording_reuses_known_responses_and_forgets_unused_ones(): void
    {
        $first = new HttpRecorder($this->path, recording: true);
        $this->send($first, 'kept', new Response(200, body: 'original'));
        $this->send($first, 'dropped', new Response(200, body: 'old'));
        $first->save();

        $second = new HttpRecorder($this->path, recording: true);
        $this->assertSame('original', $this->send($second, 'kept', new Response(200, body: 'new')));
        $second->save();

        $this->expectException(LogicException::class);
        $this->send(new HttpRecorder($this->path, recording: false), 'dropped');
    }

    public function test_keeps_recorded_responses_when_a_run_stops_before_saving(): void
    {
        $this->send(new HttpRecorder($this->path, recording: true), 'question', new Response(200, body: 'answer'));

        $this->assertSame('answer', $this->send(new HttpRecorder($this->path, recording: false), 'question'));
    }

    public function test_recording_reuses_a_response_from_the_same_run(): void
    {
        $recorder = new HttpRecorder($this->path, recording: true);
        $this->send($recorder, 'question', new Response(200, body: 'first'));

        $this->assertSame('first', $this->send($recorder, 'question', new Response(200, body: 'second')));
    }

    public function test_recording_waits_out_a_short_rate_limit(): void
    {
        Sleep::fake();

        $body = $this->send(
            new HttpRecorder($this->path, recording: true),
            'question',
            new Response(429, ['Retry-After' => '7']),
            new Response(200, body: 'answer'),
        );

        $this->assertSame('answer', $body);
        Sleep::assertSequence([Sleep::for(7)->seconds()]);
    }

    public function test_recording_gives_up_on_a_long_rate_limit(): void
    {
        Sleep::fake();

        $this->send(new HttpRecorder($this->path, recording: true), 'question', new Response(429, ['Retry-After' => '900']));

        Sleep::assertNeverSlept();
    }

    public function test_does_not_record_failed_responses(): void
    {
        $recorder = new HttpRecorder($this->path, recording: true);
        $this->send($recorder, 'question', new Response(500));
        $recorder->save();

        $this->expectException(LogicException::class);
        $this->send(new HttpRecorder($this->path, recording: false), 'question');
    }
}
