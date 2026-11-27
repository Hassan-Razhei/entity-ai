<?php

declare(strict_types=1);

namespace EntityAi\Support\Cost;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;
use Illuminate\Support\Facades\DB;

class AiCostService
{
    public function __construct(
        protected AiUsageRecorder $usage,
        protected AuthorizesAi $authorizer,
    ) {}

    public function calculateCostUsd(
        string $model,
        int $inputTokens,
        int $outputTokens,
        int $cacheReadTokens = 0,
        int $reasoningTokens = 0,
    ): float {
        $pricing = (array) config('entity-ai.cost.pricing_per_million_usd', []);
        $rates = $pricing[$model] ?? $pricing['default'] ?? (array) config('entity-ai.cost.default_rate', [
            'input' => 0.20,
            'output' => 0.80,
            'cache_read' => 0.05,
        ]);

        $billableInput = max(0, $inputTokens - $cacheReadTokens);
        $billableOutput = max(0, $outputTokens);

        $cost = ($billableInput / 1_000_000) * (float) ($rates['input'] ?? 0.20)
            + ($cacheReadTokens / 1_000_000) * (float) ($rates['cache_read'] ?? 0.05)
            + ($billableOutput / 1_000_000) * (float) ($rates['output'] ?? 0.80);

        unset($reasoningTokens);

        return round($cost, 6);
    }

    public function recordUsage(UsageRecord $usage): void
    {
        if ($usage->costUsd === null) {
            $usage = new UsageRecord(
                promptTokens: $usage->promptTokens,
                completionTokens: $usage->completionTokens,
                provider: $usage->provider,
                model: $usage->model,
                operation: $usage->operation,
                actor: $usage->actor,
                conversationId: $usage->conversationId,
                costUsd: $this->calculateCostUsd(
                    $usage->model ?? 'default',
                    $usage->promptTokens,
                    $usage->completionTokens,
                    (int) ($usage->metadata['cache_read_tokens'] ?? 0),
                    (int) ($usage->metadata['reasoning_tokens'] ?? 0),
                ),
                metadata: $usage->metadata,
            );
        }

        $this->usage->record($usage);
    }

    public function todayTokensFor(?object $actor): int
    {
        return $this->usage->tokensOn($actor, now()->toDateString());
    }

    public function isWithinBudget(?object $actor): bool
    {
        return $this->authorizer->isWithinBudget($actor);
    }

    /** @return array<string, mixed> */
    public function getDashboardSummary(int $days = 30): array
    {
        $table = (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs');
        $since = now()->subDays(max(1, $days));
        $todayStart = now()->startOfDay();

        $totals = fn ($start) => DB::table($table)
            ->where('created_at', '>=', $start)
            ->selectRaw('COALESCE(SUM(total_tokens), 0) as tokens, COALESCE(SUM(estimated_cost_usd), 0) as cost_usd, COUNT(*) as requests')
            ->first();

        $todayTotals = $totals($todayStart);
        $periodTotals = $totals($since);

        $grouped = fn (array $columns) => DB::table($table)
            ->where('created_at', '>=', $since)
            ->select($columns)
            ->selectRaw('SUM(total_tokens) as tokens, SUM(estimated_cost_usd) as cost_usd, COUNT(*) as requests')
            ->groupBy($columns)
            ->orderByDesc('tokens')
            ->get();

        $byModel = $grouped(['provider', 'model'])
            ->map(fn ($row) => [
                'provider' => $row->provider,
                'model' => $row->model,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
                'requests' => (int) $row->requests,
            ])->all();

        $byOperation = $grouped(['operation'])
            ->map(fn ($row) => [
                'operation' => $row->operation,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
                'requests' => (int) $row->requests,
            ])->all();

        $topActors = DB::table($table)
            ->where('created_at', '>=', $since)
            ->select('actor_type', 'actor_id')
            ->selectRaw('SUM(total_tokens) as tokens, SUM(estimated_cost_usd) as cost_usd')
            ->groupBy('actor_type', 'actor_id')
            ->orderByDesc('tokens')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'actor_type' => $row->actor_type,
                'actor_id' => $row->actor_id,
                'tokens' => (int) $row->tokens,
                'cost_usd' => round((float) $row->cost_usd, 6),
            ])->all();

        return [
            'period_days' => $days,
            'today' => [
                'tokens' => (int) ($todayTotals->tokens ?? 0),
                'cost_usd' => round((float) ($todayTotals->cost_usd ?? 0), 6),
                'requests' => (int) ($todayTotals->requests ?? 0),
            ],
            'period' => [
                'tokens' => (int) ($periodTotals->tokens ?? 0),
                'cost_usd' => round((float) ($periodTotals->cost_usd ?? 0), 6),
                'requests' => (int) ($periodTotals->requests ?? 0),
            ],
            'by_model' => $byModel,
            'by_operation' => $byOperation,
            'top_actors' => $topActors,
        ];
    }
}
