<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiClientService
{
    public const DEFAULT_BASE_URL = 'https://openrouter.ai/api/v1';

    public const DEFAULT_MODEL = 'openrouter/free';

    public function baseUrl(): string
    {
        $base = rtrim(trim((string) config('ai.base_url', self::DEFAULT_BASE_URL)), '/');

        if ($base === '') {
            return self::DEFAULT_BASE_URL;
        }

        return $base;
    }

    public function apiKey(): string
    {
        return trim((string) config('ai.api_key', ''));
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function defaultModel(): string
    {
        $model = trim((string) config('ai.default_model', self::DEFAULT_MODEL));

        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    public function timeout(): int
    {
        return max(10, (int) config('ai.timeout', 90));
    }

    /**
     * Returns the model identifiers available in the configured AI service.
     *
     * @return array<int, string>
     *
     * @throws AiException
     */
    public function listModels(bool $forceRefresh = false): array
    {
        if (! $this->isConfigured()) {
            throw new AiException('OpenRouter no está configurado. Agrega la clave API desde Configuración del Sistema.');
        }

        $cacheKey = 'ai.models.'.md5($this->baseUrl().'|'.$this->apiKey());
        $ttl = max(1, (int) config('ai.models_cache_minutes', 10));

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);

            if (is_array($cached) && $cached !== []) {
                return $this->normalizeModels(array_map('strval', $cached));
            }
        }

        $modelsTimeout = max(10, (int) config('ai.models_timeout', 30));
        $modelsEndpoint = $this->endpoint('models');

        try {
            $response = $this->openRouterClient()
                ->connectTimeout(min(10, $modelsTimeout))
                ->timeout($modelsTimeout)
                ->get($modelsEndpoint);
        } catch (ConnectionException $exception) {
            throw new AiException($this->connectionErrorMessage($exception));
        } catch (Throwable) {
            throw new AiException('No se pudo consultar el listado de modelos de IA. Inténtalo nuevamente.');
        }

        if ($response->failed()) {
            throw new AiException($this->friendlyHttpError($response->status()));
        }

        $payload = $response->json();
        $list = is_array($payload)
            ? ($payload['data'] ?? $payload['models'] ?? $payload)
            : [];

        $models = [self::DEFAULT_MODEL];

        if (is_array($list)) {
            foreach ($list as $item) {
                $id = null;

                if (is_array($item)) {
                    $id = $item['id'] ?? $item['name'] ?? $item['model'] ?? null;
                } elseif (is_string($item)) {
                    $id = $item;
                }

                if (is_string($id) && trim($id) !== '') {
                    $models[] = trim($id);
                }
            }
        }

        $models = $this->normalizeModels($models);

        Cache::put($cacheKey, $models, now()->addMinutes($ttl));

        return $models;
    }

    /**
     * @param  array<int, string>  $models
     * @return array<int, string>
     */
    private function normalizeModels(array $models): array
    {
        $models[] = self::DEFAULT_MODEL;
        $models[] = $this->defaultModel();
        $models = array_values(array_unique($models));
        usort($models, static function (string $left, string $right): int {
            if ($left === $right) {
                return 0;
            }

            if ($left === self::DEFAULT_MODEL) {
                return -1;
            }

            if ($right === self::DEFAULT_MODEL) {
                return 1;
            }

            return strnatcasecmp($left, $right);
        });

        return $models;
    }

    /**
     * Sends a chat completion request and returns the assistant text content.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     *
     * @throws AiException
     */
    public function chat(array $messages, string $model = '', ?float $temperature = null): string
    {
        if (! $this->isConfigured()) {
            throw new AiException('OpenRouter no está configurado. Agrega la clave API desde Configuración del Sistema.');
        }

        $selectedModel = trim($model) !== '' ? trim($model) : $this->defaultModel();

        if ($selectedModel === '') {
            throw new AiException('Selecciona un modelo de IA para continuar.');
        }

        $payload = [
            'model' => $selectedModel,
            'messages' => $messages,
            'temperature' => $temperature ?? (float) config('ai.temperature', 0.2),
        ];

        $maxTokens = (int) config('ai.max_tokens', 32768);

        if ($maxTokens > 0) {
            $payload['max_tokens'] = $maxTokens;
        }

        $this->extendPhpTimeout();
        $chatEndpoint = $this->endpoint('chat/completions');

        try {
            $response = $this->openRouterClient()
                ->connectTimeout(min(10, $this->timeout()))
                ->timeout($this->timeout())
                ->post($chatEndpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new AiException($this->connectionErrorMessage($exception));
        } catch (Throwable) {
            throw new AiException('La solicitud al servicio de IA falló de forma inesperada. Inténtalo nuevamente.');
        }

        if ($response->failed()) {
            throw new AiException($this->friendlyHttpError($response->status()));
        }

        $finishReason = $response->json('choices.0.finish_reason');

        if (is_string($finishReason) && in_array($finishReason, ['length', 'max_tokens'], true)) {
            throw new AiException('La respuesta de la IA se cortó por el límite de salida. Aumenta el límite en Configuración del Sistema o divide el documento en partes más pequeñas.');
        }

        $content = $response->json('choices.0.message.content');

        if (is_array($content)) {
            $content = collect($content)
                ->map(static function (mixed $part): string {
                    if (is_array($part)) {
                        return (string) ($part['text'] ?? '');
                    }

                    return is_string($part) ? $part : '';
                })
                ->implode('');
        }

        if (! is_string($content) || trim($content) === '') {
            $fallback = $response->json('choices.0.text');

            if (is_string($fallback) && trim($fallback) !== '') {
                $content = $fallback;
            }
        }

        if (! is_string($content) || trim($content) === '') {
            throw new AiException('La IA no devolvió contenido. Intenta nuevamente o selecciona otro modelo.');
        }

        return trim($content);
    }

    /**
     * Sends a chat request and extracts the JSON object from the response.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{raw: string, data: array<string, mixed>|array<int, mixed>}
     *
     * @throws AiException
     */
    public function chatJson(array $messages, string $model = '', ?float $temperature = null): array
    {
        $raw = $this->chat($messages, $model, $temperature);

        return [
            'raw' => $raw,
            'data' => self::extractJson($raw),
        ];
    }

    /**
     * Robustly extracts a JSON object/array from AI output, including fenced blocks.
     *
     * @return array<string, mixed>|array<int, mixed>
     *
     * @throws AiException
     */
    public static function extractJson(string $content): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', trim($content)) ?? trim($content);

        $direct = self::tryDecode($text);

        if ($direct !== null) {
            return $direct;
        }

        if (preg_match_all('/```(?:json)?\s*(.*?)```/is', $text, $matches) > 0) {
            foreach ($matches[1] as $fenced) {
                $decoded = self::extractFromFreeText(trim((string) $fenced));

                if ($decoded !== null) {
                    return $decoded;
                }
            }
        }

        $decoded = self::extractFromFreeText($text);

        if ($decoded !== null) {
            return $decoded;
        }

        throw new AiException('La IA no devolvió un JSON válido. Intenta nuevamente con una instrucción más específica.');
    }

    /**
     * @return array<string, mixed>|array<int, mixed>|null
     */
    private static function extractFromFreeText(string $text): ?array
    {
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($char !== '{' && $char !== '[') {
                continue;
            }

            $fragment = self::findBalancedFragment($text, $i);

            if ($fragment === null) {
                continue;
            }

            $decoded = self::tryDecode($fragment);

            if ($decoded !== null) {
                return $decoded;
            }
        }

        return null;
    }

    private static function findBalancedFragment(string $text, int $start): ?string
    {
        $length = strlen($text);
        $depth = 0;
        $inString = false;
        $escaped = false;

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;

                    continue;
                }

                if ($char === '\\') {
                    $escaped = true;

                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === '{' || $char === '[') {
                $depth++;
            } elseif ($char === '}' || $char === ']') {
                $depth--;

                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }

                if ($depth < 0) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|array<int, mixed>|null
     */
    private static function tryDecode(string $candidate): ?array
    {
        $candidate = trim($candidate);

        if ($candidate === '') {
            return null;
        }

        $decoded = json_decode($candidate, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        $fixed = preg_replace('/,\s*([}\]])/', '$1', $candidate);

        if (is_string($fixed) && $fixed !== $candidate) {
            $decoded = json_decode($fixed, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function connectionErrorMessage(ConnectionException $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'cURL error 28') || stripos($message, 'timed out') !== false) {
            return 'OpenRouter tardó demasiado en responder. Inténtalo nuevamente o aumenta el tiempo de espera en Configuración del Sistema.';
        }

        return 'No se pudo conectar con OpenRouter. Verifica tu conexión a internet y el endpoint configurado.';
    }

    private function friendlyHttpError(int $status): string
    {
        return match (true) {
            $status === 400 => 'El servicio de IA rechazó la solicitud porque el formato no es válido para el modelo seleccionado. Intenta con otro modelo.',
            $status === 401, $status === 403 => 'La clave API de OpenRouter no es válida o no tiene permisos. Actualízala desde Configuración del Sistema.',
            $status === 402 => 'OpenRouter rechazó la solicitud por falta de créditos disponibles. Revisa los límites de tu cuenta o usa el modelo gratuito predeterminado.',
            $status === 404 => 'El modelo o endpoint configurado no está disponible en OpenRouter. Verifica ambos valores desde Configuración del Sistema.',
            $status === 408 => 'El servicio de IA agotó el tiempo de espera de la solicitud. Inténtalo nuevamente.',
            $status === 409 => 'El servicio de IA está ocupado procesando otra solicitud. Inténtalo nuevamente en unos segundos.',
            $status === 422 => 'El servicio de IA rechazó la solicitud. Revisa el modelo seleccionado e inténtalo de nuevo.',
            $status === 429 => 'El servicio de IA alcanzó el límite de solicitudes. Espera unos minutos e inténtalo de nuevo.',
            $status >= 500 => 'El servicio de IA presentó un error temporal. Inténtalo nuevamente en unos minutos.',
            default => 'No se pudo completar la solicitud de IA (HTTP '.$status.'). Inténtalo nuevamente.',
        };
    }

    /**
     * @throws AiException
     */
    private function endpoint(string $path): string
    {
        $base = $this->baseUrl();
        $parts = parse_url($base);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $hasCredentials = isset($parts['user']) || isset($parts['pass']);
        $hasUnsafeParts = isset($parts['port'])
            || isset($parts['query'])
            || isset($parts['fragment']);

        if (
            ! is_array($parts)
            || $scheme !== 'https'
            || $host !== 'openrouter.ai'
            || $hasCredentials
            || $hasUnsafeParts
        ) {
            throw new AiException('El endpoint de OpenRouter no es válido. Configura una URL HTTPS oficial desde Configuración del Sistema.');
        }

        return $base.'/'.ltrim($path, '/');
    }

    private function openRouterClient(): PendingRequest
    {
        $headers = [
            'X-OpenRouter-Title' => (string) config('app.name', 'Seguimiento de Proyectos'),
        ];
        $siteUrl = trim((string) config('app.url', ''));

        if ($siteUrl !== '') {
            $headers['HTTP-Referer'] = $siteUrl;
        }

        return Http::withToken($this->apiKey())
            ->acceptJson()
            ->withHeaders($headers);
    }

    private function extendPhpTimeout(): void
    {
        $timeout = max(30, $this->timeout());
        $phpTimeout = $timeout + 15;

        if (function_exists('set_time_limit')) {
            set_time_limit($phpTimeout);
        }

        @ini_set('max_execution_time', (string) $phpTimeout);
    }
}
