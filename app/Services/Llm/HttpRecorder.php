<?php

namespace App\Services\Llm;

use App\Services\Telemetry\Stopwatch;
use Closure;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use LogicException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Guzzle middleware that replays saved responses, so evaluations are free and repeatable.
 *
 * @phpstan-type Recording array{body: string, milliseconds: float}
 */
class HttpRecorder
{
    private const MAX_WAIT_SECONDS = 60;

    /** @var array<string, Recording> */
    private array $recordings;

    /** @var array<string, Recording> */
    private array $used = [];

    private float $replayedMilliseconds = 0;

    public function __construct(
        private readonly string $path,
        private readonly bool $recording,
    ) {
        $this->recordings = is_file($path)
            ? json_decode((string) gzdecode((string) file_get_contents($path)), true, flags: JSON_THROW_ON_ERROR)
            : [];
    }

    public function __invoke(callable $handler): Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $key = sha1($request->getUri().$request->getBody());

            return isset($this->recordings[$key])
                ? $this->replay($key)
                : $this->record($key, $handler, $request, $options);
        };
    }

    public function replayedMilliseconds(): float
    {
        return $this->replayedMilliseconds;
    }

    public function save(): void
    {
        $this->write($this->used);
    }

    private function replay(string $key): PromiseInterface
    {
        $recording = $this->used[$key] = $this->recordings[$key];
        $this->replayedMilliseconds += $recording['milliseconds'];

        return Create::promiseFor(new PsrResponse(headers: ['Content-Type' => 'application/json'], body: $recording['body']));
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function record(string $key, callable $handler, RequestInterface $request, array $options): PromiseInterface
    {
        if (! $this->recording) {
            throw new LogicException("No recorded response for {$request->getUri()}. A prompt, model or document changed, so run search:benchmark --record and commit the result.");
        }

        $stopwatch = Stopwatch::start();

        return $handler($request, $options)->then(function (ResponseInterface $psrResponse) use ($key, $handler, $request, $options, $stopwatch) {
            $response = new Response($psrResponse);
            $wait = (int) ceil((float) $response->header('Retry-After'));

            if ($response->tooManyRequests() && $wait > 0 && $wait <= self::MAX_WAIT_SECONDS) {
                Sleep::for($wait)->seconds();

                return $this->record($key, $handler, $request, $options);
            }

            if ($response->ok()) {
                $this->recordings[$key] = $this->used[$key] = ['body' => $response->body(), 'milliseconds' => $stopwatch->milliseconds()];
                $this->write($this->recordings);
                $psrResponse->getBody()->rewind();
            }

            return $psrResponse;
        });
    }

    /**
     * @param  array<string, Recording>  $recordings
     */
    private function write(array $recordings): void
    {
        ksort($recordings);
        file_put_contents($this->path, gzencode(json_encode($recordings, JSON_THROW_ON_ERROR)));
    }
}
