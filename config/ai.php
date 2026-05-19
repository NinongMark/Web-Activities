<?php

return [
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'openai'),
    
    'fallback_enabled' => env('AI_FALLBACK_ENABLED', true),
    
    'providers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => 'gpt-4o-mini',
            'max_tokens' => 500,
            'temperature' => 0.7,
        ],
        
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => 'gemini-2.0-flash-exp',
            'max_tokens' => 500,
        ],
        
        'ollama' => [
            'enabled' => env('OLLAMA_ENABLED', true),
            'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
            'model' => env('OLLAMA_MODEL', 'llama3.2'),
        ],
    ],
    
    'fallback_chain' => ['openai', 'gemini', 'ollama'],
    
    'rate_limits' => [
        'openai' => 200000, // tokens per day
        'gemini' => 1500,   // requests per day
    ],
    
    'features' => [
        'review_analysis' => 'openai',
        'sentiment' => 'openai',
    ],
];