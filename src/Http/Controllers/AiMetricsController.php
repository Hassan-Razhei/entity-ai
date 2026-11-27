<?php

declare(strict_types=1);

namespace EntityAi\Http\Controllers;

use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Failover\AiFailoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AiMetricsController extends Controller
{
    public function __construct(
        protected AuthorizesAi $authorizer,
        protected AiCostService $cost,
        protected AiFailoverService $failover,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->authorizer->canViewMetrics($request->user())) {
            abort(403);
        }

        $days = (int) $request->integer('days', (int) config('entity-ai.metrics.period_days', 30));

        return response()->json([
            'ai_metrics' => $this->cost->getDashboardSummary(max(1, min($days, 365))),
            'provider_health' => $this->failover->getProviderHealth(),
        ]);
    }
}
