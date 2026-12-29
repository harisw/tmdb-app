<?php

namespace App\Http\Middleware;

use App\Services\Telemetry\LatencyTrace;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogSearchLatency
{
    public function __construct(private readonly LatencyTrace $trace) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->trace->record('boot', $this->millisecondsSinceStart($request));

        $response = $next($request);

        $steps = $this->trace->steps();
        $total = $this->millisecondsSinceStart($request);

        Log::info('Search latency', [
            'route' => $request->route()->getName(),
            'status' => $response->getStatusCode(),
            'total_ms' => round($total, 1),
            'steps_ms' => $steps,
            'other_ms' => round($total - array_sum($steps), 1),
        ]);

        return $response;
    }

    private function millisecondsSinceStart(Request $request): float
    {
        return (microtime(true) - $request->server('REQUEST_TIME_FLOAT')) * 1000;
    }
}
