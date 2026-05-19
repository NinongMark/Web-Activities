<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\AIUsageLog;
use Exception;

class AIServiceManager
{
    protected $currentProvider;
    
    public function __construct()
    {
        $this->currentProvider = config('ai.default_provider');
    }
    
    /**
     * Generate AI response with automatic fallback
     */
    public function generateWithFallback(string $prompt, string $feature = 'general'): array
    {
        $providers = config('ai.fallback_chain');
        $lastError = null;
        
        foreach ($providers as $provider) {
            try {
                if ($this->isProviderAvailable($provider)) {
                    $result = $this->callProvider($provider, $prompt);
                    
                    // Log successful usage
                    $this->logUsage($feature, $provider, $result['tokens'] ?? 0, true);
                    
                    return [
                        'content' => $result['content'],
                        'provider' => $provider,
                        'tokens' => $result['tokens'] ?? 0,
                    ];
                }
            } catch (Exception $e) {
                $lastError = $e->getMessage();
                Log::warning("AI Provider {$provider} failed: " . $lastError);
                
                // Log failed attempt
                $this->logUsage($feature, $provider, 0, false, $lastError);
                
                continue;
            }
        }
        
        throw new Exception("All AI providers unavailable. Last error: " . $lastError);
    }
    
    /**
     * Call specific AI provider
     */
    protected function callProvider(string $provider, string $prompt): array
    {
        return match($provider) {
            'openai' => $this->callOpenAI($prompt),
            'gemini' => $this->callGemini($prompt),
            'ollama' => $this->callOllama($prompt),
            default => throw new Exception("Unknown provider: {$provider}"),
        };
    }
    
    /**
     * Call OpenAI API
     */
    protected function callOpenAI(string $prompt): array
    {
        $apiKey = config('ai.providers.openai.api_key');
        $model = config('ai.providers.openai.model');
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => config('ai.providers.openai.max_tokens'),
            'temperature' => config('ai.providers.openai.temperature'),
        ]);
        
        if ($response->failed()) {
            throw new Exception('OpenAI API failed: ' . $response->body());
        }
        
        $data = $response->json();
        
        return [
            'content' => $data['choices'][0]['message']['content'] ?? '',
            'tokens' => $data['usage']['total_tokens'] ?? 0,
        ];
    }
    
    /**
     * Call Google Gemini API
     */
    protected function callGemini(string $prompt): array
    {
        $apiKey = config('ai.providers.gemini.api_key');
        $model = config('ai.providers.gemini.model');
        
        $response = Http::timeout(30)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
            [
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ],
            ]
        );
        
        if ($response->failed()) {
            throw new Exception('Gemini API failed: ' . $response->body());
        }
        
        $data = $response->json();
        
        return [
            'content' => $data['candidates'][0]['content']['parts'][0]['text'] ?? '',
            'tokens' => $data['usageMetadata']['totalTokenCount'] ?? 0,
        ];
    }
    
    /**
     * Call Ollama (local AI)
     */
    protected function callOllama(string $prompt): array
    {
        $baseUrl = config('ai.providers.ollama.base_url');
        $model = config('ai.providers.ollama.model');
        
        $response = Http::timeout(60)->post("{$baseUrl}/api/generate", [
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
        ]);
        
        if ($response->failed()) {
            throw new Exception('Ollama failed: ' . $response->body());
        }
        
        $data = $response->json();
        
        return [
            'content' => $data['response'] ?? '',
            'tokens' => 0, // Ollama doesn't return token count
        ];
    }
    
    /**
     * Check if provider is available
     */
    protected function isProviderAvailable(string $provider): bool
    {
        if ($provider === 'ollama') {
            return config('ai.providers.ollama.enabled', false);
        }
        
        return !empty(config("ai.providers.{$provider}.api_key"));
    }
    
    /**
     * Log AI usage
     */
    protected function logUsage(string $feature, string $provider, int $tokens, bool $success, ?string $error = null): void
    {
        AIUsageLog::create([
            'feature' => $feature,
            'provider' => $provider,
            'tokens_used' => $tokens,
            'cost_estimate' => $this->calculateCost($provider, $tokens),
            'success' => $success,
            'error_message' => $error,
            'created_at' => now(),
        ]);
    }
    
    /**
     * Calculate estimated cost
     */
    protected function calculateCost(string $provider, int $tokens): float
    {
        // OpenAI GPT-4o-mini pricing: ~$0.15 per 1M input tokens
        if ($provider === 'openai') {
            return ($tokens / 1000000) * 0.15;
        }
        
        // Gemini and Ollama are free
        return 0.00;
    }
}