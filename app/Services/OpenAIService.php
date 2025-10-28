<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class OpenAIService
{
    protected string $model;
    protected float $temperature;
    protected int $maxTokens;

    public function __construct()
    {
        $this->model = config('scraper.ai_model', 'gpt-4o-mini');
        $this->temperature = config('scraper.ai_temperature', 0.1);
        $this->maxTokens = config('scraper.ai_max_tokens', 2000);
    }

    /**
     * Send a chat completion request to OpenAI
     *
     * @param array $messages Array of message objects with 'role' and 'content'
     * @param array $options Additional options to override defaults
     * @return array|null Response data or null on failure
     */
    public function chat(array $messages, array $options = []): ?array
    {
        try {
            $params = array_merge([
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => $this->temperature,
            ], $options);

            $response = OpenAI::chat()->create($params);

            return [
                'content' => $response->choices[0]->message->content,
                'finish_reason' => $response->choices[0]->finishReason,
                'usage' => [
                    'prompt_tokens' => $response->usage->promptTokens,
                    'completion_tokens' => $response->usage->completionTokens,
                    'total_tokens' => $response->usage->totalTokens,
                ],
            ];

        } catch (\Exception $e) {
            Log::error('OpenAI chat request failed', [
                'error' => $e->getMessage(),
                'model' => $this->model,
            ]);
            return null;
        }
    }

    /**
     * Send a chat request with JSON response format
     *
     * @param array $messages Array of message objects
     * @param array $options Additional options
     * @return array|null Decoded JSON response or null on failure
     */
    public function chatJson(array $messages, array $options = []): ?array
    {
        $options['response_format'] = ['type' => 'json_object'];

        $response = $this->chat($messages, $options);

        if (!$response) {
            return null;
        }

        $data = json_decode($response['content'], true);

        if (!$data) {
            Log::error('OpenAI returned invalid JSON', [
                'content' => $response['content'],
            ]);
            return null;
        }

        return $data;
    }

    /**
     * Extract structured data from HTML using OpenAI
     *
     * @param string $html HTML content to analyze
     * @param string $prompt Instructions for extraction
     * @param string $systemPrompt System role description
     * @return array|null Extracted data or null on failure
     */
    public function extractFromHtml(string $html, string $prompt, string $systemPrompt = null): ?array
    {
        $systemPrompt = $systemPrompt ?? 'You are an expert at extracting information from HTML. You must return valid JSON only.';

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $prompt],
        ];

        return $this->chatJson($messages);
    }

    /**
     * Analyze text and return structured insights
     *
     * @param string $text Text to analyze
     * @param string $prompt Analysis instructions
     * @param string $systemPrompt System role description
     * @return array|null Analysis results or null on failure
     */
    public function analyzeText(string $text, string $prompt, string $systemPrompt = null): ?array
    {
        $systemPrompt = $systemPrompt ?? 'You are an expert analyst. Return your analysis as valid JSON.';

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $prompt],
        ];

        return $this->chatJson($messages);
    }

    /**
     * Get a cached response if available, otherwise make the request
     *
     * @param string $cacheKey Cache key for this request
     * @param callable $callback Function that returns messages array
     * @param int $ttl Cache TTL in seconds (default 1 hour)
     * @return array|null Response or null on failure
     */
    public function cachedChat(string $cacheKey, callable $callback, int $ttl = 3600): ?array
    {
        return Cache::remember($cacheKey, $ttl, function () use ($callback) {
            $messages = $callback();
            return $this->chat($messages);
        });
    }

    /**
     * Get current model name
     */
    public function getModel(): string
    {
        return $this->model;
    }

    /**
     * Set model for next requests
     */
    public function setModel(string $model): self
    {
        $this->model = $model;
        return $this;
    }

    /**
     * Set temperature for next requests
     */
    public function setTemperature(float $temperature): self
    {
        $this->temperature = $temperature;
        return $this;
    }

    /**
     * Build a user message for chat
     */
    public function userMessage(string $content): array
    {
        return ['role' => 'user', 'content' => $content];
    }

    /**
     * Build a system message for chat
     */
    public function systemMessage(string $content): array
    {
        return ['role' => 'system', 'content' => $content];
    }

    /**
     * Build an assistant message for chat
     */
    public function assistantMessage(string $content): array
    {
        return ['role' => 'assistant', 'content' => $content];
    }
}
