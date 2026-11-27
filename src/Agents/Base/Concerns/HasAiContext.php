<?php

declare(strict_types=1);

namespace EntityAi\Agents\Base\Concerns;

use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Conversations\ConversationContext;
use EntityAi\Http\Middleware\EnforceAiAccessMiddleware;

/**
 * Helper for host agents: carries the resolved actor/entity without binding
 * the package to any application model or role enum.
 */
trait HasAiContext
{
    protected ?object $actor = null;

    protected ?object $entity = null;

    protected bool $requiresStudio = false;

    protected bool $requiresCuration = false;

    public function withActor(?object $actor): static
    {
        $this->actor = $actor;

        return $this;
    }

    public function withEntity(?object $entity): static
    {
        $this->entity = $entity;

        return $this;
    }

    public function requiringStudio(bool $requires = true): static
    {
        $this->requiresStudio = $requires;

        return $this;
    }

    public function requiringCuration(bool $requires = true): static
    {
        $this->requiresCuration = $requires;

        return $this;
    }

    protected function conversationContext(?string $id = null, array $metadata = []): ConversationContext
    {
        return new ConversationContext(
            id: $id,
            actor: $this->actor,
            entity: $this->entity,
            metadata: $metadata,
        );
    }

    protected function accessMiddleware(): EnforceAiAccessMiddleware
    {
        return new EnforceAiAccessMiddleware(
            app(AuthorizesAi::class),
            $this->actor,
            $this->entity,
            $this->requiresStudio,
            $this->requiresCuration,
        );
    }
}
