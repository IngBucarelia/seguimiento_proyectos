<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Servicio de IA compatible con OpenAI
    |--------------------------------------------------------------------------
    |
    | La API key solo se utiliza en el servidor. Nunca debe exponerse al
    | navegador ni incluirse en vistas, JavaScript o respuestas Livewire.
    |
    */

    'base_url' => rtrim((string) env('AI_BASE_URL', 'https://ai.miksoftwarecol.com'), '/'),

    'api_key' => (string) env('AI_API_KEY', ''),

    'default_model' => (string) env('AI_DEFAULT_MODEL', ''),

    'timeout' => (int) env('AI_TIMEOUT', 90),

    'models_timeout' => (int) env('AI_MODELS_TIMEOUT', 30),

    'temperature' => (float) env('AI_TEMPERATURE', 0.2),

    'max_tokens' => (int) env('AI_MAX_TOKENS', 8192),

    'models_cache_minutes' => (int) env('AI_MODELS_CACHE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Contexto documental
    |--------------------------------------------------------------------------
    |
    | Los archivos se procesan en memoria desde el almacenamiento temporal
    | privado de Livewire y se eliminan después de extraer su texto. No se
    | guardan en el disco público.
    |
    */

    'uploads' => [
        'allowed_extensions' => ['pdf', 'md', 'txt', 'json'],
        'max_files' => 5,
        'max_file_kb' => 10240,
        'max_chars_per_file' => 60000,
        'max_chars_total' => 120000,
        'pdf_decode_memory_limit' => 64 * 1024 * 1024,
    ],

];
