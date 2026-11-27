import { ref } from 'vue';

/**
 * Framework-agnostic SSE client for Entity AI. The host may change endpoints
 * and field names; the wire protocol stays compatible with the PHP responder.
 */
function getXsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function useAiStream(options = {}) {
    const {
        streamEndpoint = '/api/ai/stream',
        resumeEndpoint = '/api/ai/approvals/resume',
        defaultAgentMode = 'research',
        resumeAgentMode = 'studio',
    } = options;

    const isStreaming = ref(false);
    const streamingText = ref('');
    const conversationId = ref(null);
    const activeTools = ref([]);
    const pendingApprovals = ref([]);
    const usage = ref(null);
    const error = ref(null);

    let abortController = null;

    function resetTurnState() {
        streamingText.value = '';
        activeTools.value = [];
        pendingApprovals.value = [];
        error.value = null;
    }

    function stop() {
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        isStreaming.value = false;
    }

    async function consumeSse(endpoint, payload) {
        stop();
        resetTurnState();
        isStreaming.value = true;
        abortController = new AbortController();

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                signal: abortController.signal,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'text/event-stream',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': getXsrfToken(),
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const text = await response.text();
                throw new Error(text || `HTTP ${response.status}`);
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder('utf-8', { stream: true });
            let buffer = '';

            while (true) {
                const { done, value } = await reader.read();
                if (done) {
                    break;
                }

                buffer += decoder.decode(value, { stream: true });
                const frames = buffer.split('\n\n');
                buffer = frames.pop() ?? '';

                for (const frame of frames) {
                    for (const line of frame.split('\n')) {
                        if (!line.startsWith('data: ')) {
                            continue;
                        }

                        const raw = line.slice(6).trim();
                        if (!raw || raw === '[DONE]') {
                            continue;
                        }

                        try {
                            handleEvent(JSON.parse(raw));
                        } catch {
                            // Ignore malformed frames.
                        }
                    }
                }
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                error.value = err.message || 'Streaming failed.';
            }
        } finally {
            isStreaming.value = false;
            abortController = null;
        }

        return {
            text: streamingText.value,
            conversationId: conversationId.value,
            pendingApprovals: pendingApprovals.value,
            usage: usage.value,
            error: error.value,
        };
    }

    function sendMessage({
        prompt,
        entityType = null,
        entityIdentifier = null,
        entitySlug = null,
        contextKey = null,
        nodeSlug = null,
        studioMode = false,
        agentMode = defaultAgentMode,
        endpoint = streamEndpoint,
    }) {
        return consumeSse(endpoint, {
            prompt,
            conversation_id: conversationId.value,
            entity_type: entityType,
            entity_identifier: entityIdentifier ?? entitySlug,
            context_key: contextKey ?? nodeSlug,
            studio_mode: studioMode,
            agent_mode: agentMode,
        });
    }

    function resumeApprovals(decisions, {
        entityType = null,
        entityIdentifier = null,
        entitySlug = null,
        agentMode = resumeAgentMode,
        endpoint = resumeEndpoint,
    } = {}) {
        return consumeSse(endpoint, {
            conversation_id: conversationId.value,
            decisions,
            entity_type: entityType,
            entity_identifier: entityIdentifier ?? entitySlug,
            agent_mode: agentMode,
        });
    }

    function handleEvent(event) {
        switch (event.type) {
            case 'text_delta':
                streamingText.value += event.delta ?? '';
                break;
            case 'tool_call':
                activeTools.value.push({ id: event.tool_id, name: event.tool_name, status: 'running' });
                break;
            case 'tool_result':
                activeTools.value = activeTools.value.map((tool) => tool.id === event.tool_id
                    ? {
                        ...tool,
                        status: event.denied ? 'denied' : event.successful === false ? 'failed' : 'completed',
                    }
                    : tool);
                break;
            case 'tool_approval_request':
                pendingApprovals.value = event.approvals ?? [];
                break;
            case 'stream_end':
                usage.value = event.usage ?? null;
                break;
            case 'conversation_meta':
                if (event.conversation_id) {
                    conversationId.value = event.conversation_id;
                }
                break;
            case 'error':
                error.value = event.message ?? 'AI provider error.';
                break;
        }
    }

    return {
        isStreaming,
        streamingText,
        conversationId,
        activeTools,
        pendingApprovals,
        usage,
        error,
        sendMessage,
        resumeApprovals,
        stop,
    };
}
