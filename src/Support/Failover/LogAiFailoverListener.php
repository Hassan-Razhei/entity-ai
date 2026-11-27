<?php

declare(strict_types=1);

namespace EntityAi\Support\Failover;

use Illuminate\Support\Facades\Log;
use Laravel\Ai\Events\AgentFailedOver;
use Laravel\Ai\Events\ProviderFailedOver;

class LogAiFailoverListener
{
    public function __construct(protected AiFailoverService $failover) {}

    public function handle(ProviderFailedOver|AgentFailedOver $event): void
    {
        $provider = $event->provider->name();
        $reason = $event->exception->getMessage();

        $this->failover->markDegraded($provider, $reason);

        Log::warning("Entity AI provider [{$provider}] failed over: {$reason}");
    }
}
