<?php

declare(strict_types=1);

namespace EntityAi\Http\Middleware;

use Closure;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Exceptions\AiAccessDeniedException;
use Laravel\Ai\PendingStep;

/**
 * laravel/ai agent middleware. Authorization is entirely contract-driven.
 */
class EnforceAiAccessMiddleware
{
    public function __construct(
        protected AuthorizesAi $authorizer,
        protected ?object $actor = null,
        protected ?object $entity = null,
        protected bool $requiresStudio = false,
        protected bool $requiresCuration = false,
    ) {}

    public function handle(PendingStep $step, Closure $next): mixed
    {
        if ($step->isFirstStep()) {
            $this->assertAuthorized();
        }

        return $next($step);
    }

    public function assertAuthorized(): void
    {
        if (! $this->authorizer->canChat($this->actor)) {
            throw new AiAccessDeniedException('The actor is not allowed to use AI.');
        }

        if ($this->requiresStudio && ! $this->authorizer->canUseStudio($this->actor)) {
            throw new AiAccessDeniedException('The actor is not allowed to use studio mode.');
        }

        if ($this->requiresCuration && ! $this->authorizer->canCurate($this->actor)) {
            throw new AiAccessDeniedException('The actor is not allowed to curate AI output.');
        }

        if (! $this->authorizer->isWithinBudget($this->actor)) {
            throw new AiAccessDeniedException('The actor has exceeded its daily AI budget.');
        }

        if ($this->entity !== null && ! $this->authorizer->canViewEntity($this->actor, $this->entity)) {
            throw new AiAccessDeniedException('The actor cannot view this entity.');
        }
    }
}
