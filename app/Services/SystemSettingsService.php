<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SystemSettingsService
{
    public const APPLICATION_NAME = 'app.name';

    public const AI_PROVIDER = 'ai.provider';

    public const AI_BASE_URL = 'ai.base_url';

    public const AI_API_KEY = 'ai.api_key';

    public const AI_DEFAULT_MODEL = 'ai.default_model';

    public const AI_TIMEOUT = 'ai.timeout';

    public const AI_MODELS_TIMEOUT = 'ai.models_timeout';

    public const AI_TEMPERATURE = 'ai.temperature';

    public const AI_MAX_TOKENS = 'ai.max_tokens';

    public const AI_MODELS_CACHE_MINUTES = 'ai.models_cache_minutes';

    public const AI_MAX_CHARS_PER_FILE = 'ai.uploads.max_chars_per_file';

    public const AI_MAX_CHARS_TOTAL = 'ai.uploads.max_chars_total';

    private const CACHE_KEY = 'system-settings.values';

    private const ENCRYPTED_API_KEY_PREFIX = 'encrypted:';

    /**
     * @var array<string, string>
     */
    private const DEFAULTS = [
        self::APPLICATION_NAME => 'Seguimiento de Proyectos',
        self::AI_PROVIDER => 'openrouter',
        self::AI_BASE_URL => 'https://openrouter.ai/api/v1',
        self::AI_API_KEY => '',
        self::AI_DEFAULT_MODEL => 'openrouter/free',
        self::AI_TIMEOUT => '90',
        self::AI_MODELS_TIMEOUT => '30',
        self::AI_TEMPERATURE => '0.2',
        self::AI_MAX_TOKENS => '32768',
        self::AI_MODELS_CACHE_MINUTES => '10',
        self::AI_MAX_CHARS_PER_FILE => '180000',
        self::AI_MAX_CHARS_TOTAL => '240000',
    ];

    /**
     * @return array{applicationName: string, aiProvider: string, aiBaseUrl: string, aiApiKeyConfigured: bool, aiDefaultModel: string, aiTimeout: int, aiModelsTimeout: int, aiTemperature: float, aiMaxTokens: int, aiModelsCacheMinutes: int, aiMaxCharsPerFile: int, aiMaxCharsTotal: int}
     */
    public function values(): array
    {
        $values = $this->resolvedValues();

        return [
            'applicationName' => (string) $values[self::APPLICATION_NAME],
            'aiProvider' => (string) $values[self::AI_PROVIDER],
            'aiBaseUrl' => (string) $values[self::AI_BASE_URL],
            'aiApiKeyConfigured' => $this->decryptApiKey((string) $values[self::AI_API_KEY]) !== '',
            'aiDefaultModel' => (string) $values[self::AI_DEFAULT_MODEL],
            'aiTimeout' => (int) $values[self::AI_TIMEOUT],
            'aiModelsTimeout' => (int) $values[self::AI_MODELS_TIMEOUT],
            'aiTemperature' => (float) $values[self::AI_TEMPERATURE],
            'aiMaxTokens' => (int) $values[self::AI_MAX_TOKENS],
            'aiModelsCacheMinutes' => (int) $values[self::AI_MODELS_CACHE_MINUTES],
            'aiMaxCharsPerFile' => (int) $values[self::AI_MAX_CHARS_PER_FILE],
            'aiMaxCharsTotal' => (int) $values[self::AI_MAX_CHARS_TOTAL],
        ];
    }

    public function applyToRuntimeConfig(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        $values = $this->resolvedValues();

        config([
            'app.name' => (string) $values[self::APPLICATION_NAME],
            'ai.provider' => (string) $values[self::AI_PROVIDER],
            'ai.base_url' => (string) $values[self::AI_BASE_URL],
            'ai.api_key' => $this->decryptApiKey((string) $values[self::AI_API_KEY]),
            'ai.default_model' => (string) $values[self::AI_DEFAULT_MODEL],
            'ai.timeout' => (int) $values[self::AI_TIMEOUT],
            'ai.models_timeout' => (int) $values[self::AI_MODELS_TIMEOUT],
            'ai.temperature' => (float) $values[self::AI_TEMPERATURE],
            'ai.max_tokens' => (int) $values[self::AI_MAX_TOKENS],
            'ai.models_cache_minutes' => (int) $values[self::AI_MODELS_CACHE_MINUTES],
            'ai.uploads.max_chars_per_file' => (int) $values[self::AI_MAX_CHARS_PER_FILE],
            'ai.uploads.max_chars_total' => (int) $values[self::AI_MAX_CHARS_TOTAL],
        ]);
    }

    /**
     * @param  array{applicationName: string, aiBaseUrl: string, aiApiKey: string, clearAiApiKey: bool, aiDefaultModel: string, aiTimeout: int, aiModelsTimeout: int, aiTemperature: float, aiMaxTokens: int, aiModelsCacheMinutes: int, aiMaxCharsPerFile: int, aiMaxCharsTotal: int}  $values
     */
    public function update(array $values, ?int $userId = null): void
    {
        $records = [
            self::APPLICATION_NAME => trim($values['applicationName']),
            self::AI_PROVIDER => 'openrouter',
            self::AI_BASE_URL => rtrim(trim($values['aiBaseUrl']), '/'),
            self::AI_DEFAULT_MODEL => trim($values['aiDefaultModel']),
            self::AI_TIMEOUT => (string) $values['aiTimeout'],
            self::AI_MODELS_TIMEOUT => (string) $values['aiModelsTimeout'],
            self::AI_TEMPERATURE => (string) $values['aiTemperature'],
            self::AI_MAX_TOKENS => (string) $values['aiMaxTokens'],
            self::AI_MODELS_CACHE_MINUTES => (string) $values['aiModelsCacheMinutes'],
            self::AI_MAX_CHARS_PER_FILE => (string) $values['aiMaxCharsPerFile'],
            self::AI_MAX_CHARS_TOTAL => (string) $values['aiMaxCharsTotal'],
        ];
        $apiKey = trim($values['aiApiKey']);

        if ($values['clearAiApiKey']) {
            $records[self::AI_API_KEY] = '';
        } elseif ($apiKey !== '') {
            $records[self::AI_API_KEY] = self::ENCRYPTED_API_KEY_PREFIX.Crypt::encryptString($apiKey);
        }

        DB::transaction(function () use ($records, $userId): void {
            foreach ($records as $key => $value) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'updated_by' => $userId,
                    ],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);
        $this->applyToRuntimeConfig();
    }

    /**
     * @return array<string, string>
     */
    private function resolvedValues(): array
    {
        return array_merge(self::DEFAULTS, $this->storedValues());
    }

    /**
     * @return array<string, string>
     */
    private function storedValues(): array
    {
        if (! Schema::hasTable('system_settings')) {
            return [];
        }

        /** @var array<string, string> $values */
        $values = Cache::rememberForever(
            self::CACHE_KEY,
            static fn (): array => SystemSetting::query()
                ->whereIn('key', array_keys(self::DEFAULTS))
                ->pluck('value', 'key')
                ->all(),
        );

        return $values;
    }

    private function decryptApiKey(string $storedValue): string
    {
        if ($storedValue === '') {
            return '';
        }

        if (! str_starts_with($storedValue, self::ENCRYPTED_API_KEY_PREFIX)) {
            Log::warning('La clave API de IA configurada no tiene el formato cifrado esperado.');

            return '';
        }

        try {
            return Crypt::decryptString(substr($storedValue, strlen(self::ENCRYPTED_API_KEY_PREFIX)));
        } catch (DecryptException $exception) {
            Log::warning('No se pudo descifrar la clave API de IA configurada.', [
                'exception' => $exception,
            ]);

            return '';
        }
    }
}
