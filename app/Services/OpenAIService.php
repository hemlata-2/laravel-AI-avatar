<?php

namespace App\Services;
use App\Models\Conversation;
use App\Models\AiMessage;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    /**
     * Create a new class instance.
     */
    private string $model = 'gpt-4-turbo-preview';
    private float $temperature = 0.7;
    private int $maxTokens = 1000;

    public function __construct(
        ?string $model = null,
        ?float $temperature = null,
        ?int $maxTokens = null
    ) {
        if ($model) $this->model = $model;
        if ($temperature !== null) $this->temperature = $temperature;
        if ($maxTokens) $this->maxTokens = $maxTokens;
    }

     /**
     * Generate AI response for a conversation
     *
     * @param Conversation $conversation
     * @param string $userMessage
     * @return array{response: string, usage: array}
     * @throws \Exception
     */
    public function generateResponse(Conversation $conversation, string $userMessage): array
    {
        // Check cache first (identical questions within 24 hours)
        $cacheKey = $this->getCacheKey($conversation->id, $userMessage);
        $cached = Cache::get($cacheKey);

        if ($cached) {
            Log::info('AI response served from cache', ['conversation_id' => $conversation->id]);
            return [
                'response' => $cached['response'],
                'usage' => ['cached' => true, 'prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0],
            ];
        }

        // Store user message
        $userAiMessage = AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $userMessage,
            'token_count' => AiMessage::estimateTokens($userMessage),
        ]);

        // Build message array for OpenAI (include conversation history)
        $messages = $this->buildMessagesArray($conversation);

        try {
            // Call OpenAI API
            $result = OpenAI::chat()->create([
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => $this->temperature,
                'max_tokens' => $this->maxTokens,
            ]);

            $response = $result->choices[0]->message->content;
            $usage = [
                'prompt_tokens' => $result->usage->promptTokens,
                'completion_tokens' => $result->usage->completionTokens,
                'total_tokens' => $result->usage->totalTokens,
            ];

            // Store AI response
            AiMessage::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $response,
                'token_count' => $usage['completion_tokens'],
            ]);

            // Cache response for 24 hours
            Cache::put($cacheKey, ['response' => $response], now()->addDay());

            return [
                'response' => $response,
                'usage' => $usage,
            ];

        } catch (\Exception $e) {
            Log::error('OpenAI API error', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Build messages array for OpenAI API from conversation history
     */
    private function buildMessagesArray(Conversation $conversation): array
    {
        // System message first
        $messages = [
            ['role' => 'system', 'content' => 'You are a helpful Laravel development assistant. Provide clear, practical advice with code examples.'],
        ];

        // Append conversation history (last 10 messages to stay under token limits)
        $historyMessages = $conversation->messages()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn($msg) => [
                'role' => $msg->role,
                'content' => $msg->content,
            ])
            ->toArray();

        return array_merge($messages, $historyMessages);
    }

    /**
     * Generate cache key for identical user messages
     */
    private function getCacheKey(int $conversationId, string $userMessage): string
    {
        return 'ai_response:' . md5($conversationId . ':' . $userMessage);
    }
}
