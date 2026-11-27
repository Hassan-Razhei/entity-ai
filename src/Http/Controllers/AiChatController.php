<?php

declare(strict_types=1);

namespace EntityAi\Http\Controllers;

use EntityAi\Contracts\AgentRegistry;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Contracts\StreamResponder;
use EntityAi\Conversations\ConversationContext;
use EntityAi\Conversations\ConversationService;
use EntityAi\Support\Failover\AiFailoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Contracts\RemembersConversations;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generic chat endpoint. Entity types, actors, permissions and agents are all
 * supplied by bindings; no application class is referenced here.
 */
class AiChatController extends Controller
{
    public function __construct(
        protected AuthorizesAi $authorizer,
        protected ResolvesAiEntity $entities,
        protected ConversationService $conversations,
        protected AgentRegistry $agents,
        protected AiFailoverService $failover,
        protected StreamResponder $streamResponder,
    ) {}

    public function stream(Request $request): Response
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:'.(int) config('entity-ai.stream.max_prompt_chars', 8000)],
            'conversation_id' => ['nullable', 'string', 'size:'.(int) config('entity-ai.stream.conversation_id_length', 36)],
            'entity_type' => ['nullable', 'string', 'max:100'],
            'entity_identifier' => ['nullable', 'string', 'max:255'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
            'context_key' => ['nullable', 'string', 'max:255'],
            'node_slug' => ['nullable', 'string', 'max:255'],
            'studio_mode' => ['nullable', 'boolean'],
            'agent_mode' => ['nullable', 'string', 'max:50'],
        ]);

        $actor = $request->user();
        $studioModeName = (string) config('entity-ai.agents.studio_mode', 'studio');
        $studioMode = (bool) ($validated['studio_mode'] ?? false);
        // The legacy `studio_mode` flag selects the studio agent directly;
        // hosts that only send `agent_mode` keep the configured studio name.
        $mode = $studioMode
            ? $studioModeName
            : (string) ($validated['agent_mode'] ?? config('entity-ai.agents.default_mode', 'research'));
        $studioMode = $studioMode || $mode === $studioModeName;

        $this->authorize($actor, $studioMode, $mode === 'curate');

        $entityType = $validated['entity_type'] ?? null;
        $identifier = $validated['entity_identifier'] ?? $validated['entity_slug'] ?? null;

        if ($entityType !== null && ! $this->entities->supports($entityType)) {
            abort(422, 'Unsupported entity type.');
        }

        $entity = $this->entities->resolve($entityType, $identifier);
        $context = $this->context($actor, $entity, $entityType, $identifier, $mode, $validated);

        if ($entity !== null && ! $this->authorizer->canViewEntity($actor, $entity)) {
            abort(403);
        }

        $conversationId = $validated['conversation_id'] ?? null;
        if ($conversationId !== null && $actor !== null && $this->conversations->continueOrStart($conversationId, $context) === null) {
            abort(403);
        }

        $agent = $this->agents->forMode($mode);
        $this->injectContext($agent, $actor, $entity, $studioMode, $mode === 'curate');

        if ($agent instanceof RemembersConversations && $actor !== null) {
            $agent->continueOrStart($conversationId, as: $actor);
        }

        $streamable = $agent->stream($validated['prompt'], provider: $this->failover->resolveTextProviders());

        $streamable->then(function (StreamedAgentResponse $response) use ($context, $conversationId): void {
            if ($conversationId === null && $response->conversationId !== null) {
                $this->conversations->attachContext($response->conversationId, $context);
            }
        });

        return $this->streamResponder->respond($streamable);
    }

    public function resumeApprovals(Request $request): Response
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string', 'size:'.(int) config('entity-ai.stream.conversation_id_length', 36)],
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.approved' => ['required', 'boolean'],
            'decisions.*.reason' => ['nullable', 'string', 'max:500'],
            'agent_mode' => ['nullable', 'string', 'max:50'],
            'entity_type' => ['nullable', 'string', 'max:100'],
            'entity_identifier' => ['nullable', 'string', 'max:255'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
        ]);

        $actor = $request->user();
        $conversationId = $validated['conversation_id'];
        $context = new ConversationContext(id: $conversationId, actor: $actor);

        if ($actor === null || $this->conversations->findOwned($context, $conversationId) === null) {
            abort(403);
        }

        $studioModeName = (string) config('entity-ai.agents.studio_mode', 'studio');
        $mode = (string) ($validated['agent_mode'] ?? $studioModeName);
        $studioMode = $mode === $studioModeName;

        $this->authorize($actor, $studioMode, $mode === 'curate');

        $conversation = $this->conversations->findOwned($context, $conversationId);
        $entityType = $validated['entity_type'] ?? $conversation['entity_type'] ?? null;
        $identifier = $validated['entity_identifier'] ?? $validated['entity_slug'] ?? ($conversation['entity_id'] ?? null);
        $entity = $this->entities->resolve($entityType, $identifier);

        if ($entity !== null && ! $this->authorizer->canViewEntity($actor, $entity)) {
            abort(403);
        }

        $decisionObjects = [];
        foreach ($validated['decisions'] as $toolCallId => $item) {
            $decision = $item['approved']
                ? Decision::approve()
                : Decision::reject($item['reason'] ?? 'Rejected by the actor.');

            $decisionObjects[(string) $toolCallId] = $decision;

            $this->auditToolDecision($toolCallId, $decision, $actor, $conversationId);
        }

        $agent = $this->agents->forMode($mode);
        $this->injectContext($agent, $actor, $entity, $studioMode, $mode === 'curate');

        if ($agent instanceof RemembersConversations) {
            $agent->continue($conversationId, as: $actor);
        }

        $streamable = $agent->stream(Decisions::from($decisionObjects), provider: $this->failover->resolveTextProviders());

        return $this->streamResponder->respond($streamable);
    }

    public function conversations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['nullable', 'string', 'max:100'],
            'entity_identifier' => ['nullable', 'string', 'max:255'],
            'entity_slug' => ['nullable', 'string', 'max:255'],
        ]);

        $actor = $request->user();
        $entity = $this->entities->resolve(
            $validated['entity_type'] ?? null,
            $validated['entity_identifier'] ?? $validated['entity_slug'] ?? null,
        );

        if ($entity !== null && ! $this->authorizer->canViewEntity($actor, $entity)) {
            abort(403);
        }

        $context = $this->context(
            $actor,
            $entity,
            $validated['entity_type'] ?? null,
            $validated['entity_identifier'] ?? $validated['entity_slug'] ?? null,
        );

        return response()->json([
            'conversations' => $this->conversations->listFor($context),
        ]);
    }

    public function messages(Request $request, string $conversationId): JsonResponse
    {
        $messages = $this->conversations->messagesFor(
            new ConversationContext(id: $conversationId, actor: $request->user()),
            $conversationId,
        );

        if ($messages === null) {
            abort(403);
        }

        return response()->json([
            'conversation_id' => $conversationId,
            'messages' => $messages,
        ]);
    }

    /** @param  array<string, mixed>  $payload */
    protected function context(
        ?object $actor,
        ?object $entity,
        ?string $entityType,
        ?string $identifier,
        ?string $mode = null,
        array $payload = [],
    ): ConversationContext {
        return new ConversationContext(
            actor: $actor,
            entity: $entity,
            entityType: $entity !== null ? $this->entities->type($entity) : $entityType,
            entityId: $entity !== null ? $this->entities->identifier($entity) : $identifier,
            mode: $mode,
            metadata: array_filter([
                'context_key' => $payload['context_key'] ?? $payload['node_slug'] ?? null,
            ], fn ($value) => $value !== null),
        );
    }

    protected function authorize(?object $actor, bool $studio, bool $curate): void
    {
        if (! $this->authorizer->canChat($actor)) {
            abort(403);
        }

        if ($studio && ! $this->authorizer->canUseStudio($actor)) {
            abort(403);
        }

        if ($curate && ! $this->authorizer->canCurate($actor)) {
            abort(403);
        }

        if (! $this->authorizer->isWithinBudget($actor)) {
            abort(403);
        }
    }

    protected function injectContext(object $agent, ?object $actor, ?object $entity, bool $studio, bool $curate): void
    {
        foreach (['withActor' => $actor, 'withEntity' => $entity] as $method => $value) {
            if ($value !== null && method_exists($agent, $method)) {
                $agent->{$method}($value);
            }
        }

        if ($studio && method_exists($agent, 'requiringStudio')) {
            $agent->requiringStudio(true);
        }

        if ($curate && method_exists($agent, 'requiringCuration')) {
            $agent->requiringCuration(true);
        }
    }

    protected function auditToolDecision(string $toolCallId, Decision $decision, ?object $actor, string $conversationId): void
    {
        /** @var \EntityAi\Contracts\AiAuditRecorder $audit */
        $audit = app(\EntityAi\Contracts\AiAuditRecorder::class);

        $audit->recordApprovalDecision(
            $toolCallId,
            $decision->action,
            $actor,
            ['conversation_id' => $conversationId, 'result' => $decision->result, 'arguments' => $decision->arguments],
        );
    }
}
