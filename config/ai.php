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

    'provider' => 'openrouter',

    'base_url' => 'https://openrouter.ai/api/v1',

    'api_key' => '',

    'default_model' => 'openrouter/free',

    'timeout' => 90,

    'models_timeout' => 30,

    'temperature' => 0.2,

    'max_tokens' => 32768,

    'models_cache_minutes' => 10,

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
        'max_chars_per_file' => 180000,
        'max_chars_total' => 240000,
        'pdf_decode_memory_limit' => 64 * 1024 * 1024,
    ],

];
