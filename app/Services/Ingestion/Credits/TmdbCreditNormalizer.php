<?php

namespace App\Services\Ingestion\Credits;

/**
 * Flattens TMDB's two credit response shapes into the array shape
 * TmdbCreditData::from() expects (a nested `person` key plus flat credit
 * fields — see TmdbCreditData).
 *
 * - /movie/{id}/credits and /tv/{id}/season/{s}/episode/{e}/credits:
 *   cast[].character is a single string, crew[].job is a single string.
 *
 * - /tv/{id}/aggregate_credits:
 *   cast[].roles[] can hold multiple characters per person (recasts,
 *   multiple characters), and crew[].jobs[] can hold multiple jobs per
 *   person, each carrying its own episode_count. One TMDB crew entry can
 *   become several rows here — one per job.
 */
class TmdbCreditNormalizer
{
    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public static function fromCredits(array $payload): array
    {
        $rows = collect();

        foreach ($payload['cast'] ?? [] as $person) {
            $rows->push(self::row(
                $person,
                job: 'cast',
                rawJob: 'Actor',
                character: $person['character'] ?? null,
                order: $person['order'] ?? null,
                episodeCount: null,
                creditId: $person['credit_id'] ?? null,
            ));
        }

        foreach ($payload['crew'] ?? [] as $person) {
            $rows->push(self::row(
                $person,
                job: $person['job'],
                rawJob: $person['job'],
                character: null,
                order: null,
                episodeCount: null,
                creditId: $person['credit_id'] ?? null,
            ));
        }

        return $rows->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public static function fromAggregateCredits(array $payload): array
    {
        $rows = collect();

        foreach ($payload['cast'] ?? [] as $person) {
            /** @var list<array<string, mixed>> $personRoles */
            $personRoles = $person['roles'] ?? [];
            $roles = collect($personRoles);

            $rows->push(self::row(
                $person,
                job: 'cast',
                rawJob: 'Actor',
                character: $roles->pluck('character')->filter()->implode(' / ') ?: null,
                order: $person['order'] ?? null,
                episodeCount: $person['total_episode_count'] ?? null,
                creditId: $roles->first()['credit_id'] ?? null,
            ));
        }

        foreach ($payload['crew'] ?? [] as $person) {
            foreach ($person['jobs'] ?? [] as $jobEntry) {
                $rows->push(self::row(
                    $person,
                    job: $jobEntry['job'],
                    rawJob: $jobEntry['job'],
                    character: null,
                    order: null,
                    episodeCount: $jobEntry['episode_count'] ?? $person['total_episode_count'] ?? null,
                    creditId: $jobEntry['credit_id'] ?? null,
                ));
            }
        }

        return $rows->all();
    }

    /**
     * One TMDB `person` node (cast or crew) + one resolved job -> one row
     * shaped for TmdbCreditData::from(). The person node is passed through
     * as-is: TmdbPersonData's input contract is raw TMDB (`id`, `adult`,
     * integer `gender`), so re-keying it here would only break hydration.
     * The nested array is auto-hydrated into TmdbPersonData by Spatie Data.
     *
     * @param  array<string, mixed>  $person
     * @return array<string, mixed>
     */
    private static function row(
        array $person,
        string $job,
        string $rawJob,
        ?string $character,
        ?int $order,
        ?int $episodeCount,
        ?string $creditId,
    ): array {
        return [
            'person' => $person,
            'job' => $job,
            'raw_job' => $rawJob,
            'character' => $character,
            'episode_count' => $episodeCount,
            'order' => $order,
            'credit_id' => $creditId,
        ];
    }
}
