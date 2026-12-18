<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemSettingsService
{
    public const APPLICATION_NAME = 'app.name';

    public const AI_MAX_TOKENS = 'ai.max_tokens';

    public const AI_MAX_CHARS_PER_FILE = 'ai.uploads.max_chars_per_file';

    public const AI_MAX_CHARS_TOTAL = 'ai.uploads.max_chars_total';

    private const CACHE_KEY = 'system-settings.values';

    /**
     * @var array<string, string>
     */
    private const DEFAULTS = [
        self::APPLICATION_NAME => 'Seguimiento de Proyectos',
        self::AI_MAX_TOKENS => '32768',
        self::AI_MAX_CHARS_PER_FILE => '180000',
        self::AI_MAX_CHARS_TOTAL => '240000',
    ];

    /**
     * @return array{applicationName: string, aiMaxTokens: int, aiMaxCharsPerFile: int, aiMaxCharsTotal: int}
     */
    public function values(): array
    {
        $stored = $this->storedValues();
        $values = array_merge(self::DEFAULTS, $stored);

        return [
            'applicationName' => (string) $values[self::APPLICATION_NAME],
            'aiMaxTokens' => (int) $values[self::AI_MAX_TOKENS],
            'aiMaxCharsPerFile' => (int) $values[self::AI_MAX_CHARS_PER_FILE],
            'aiMaxCharsTotal' => (int) $values[self::AI_MAX_CHARS_TOTAL],
        ];
    }

    public function applyToRuntimeConfig(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        $values = $this->values();

        config([
            'app.name' => $values['applicationName'],
            'ai.max_tokens' => $values['aiMaxTokens'],
            'ai.uploads.max_chars_per_file' => $values['aiMaxCharsPerFile'],
            'ai.uploads.max_chars_total' => $values['aiMaxCharsTotal'],
        ]);
    }

    /**
     * @param  array{applicationName: string, aiMaxTokens: int, aiMaxCharsPerFile: int, aiMaxCharsTotal: int}  $values
     */
    public function update(array $values, ?int $userId = null): void
    {
        $records = [
            self::APPLICATION_NAME => trim($values['applicationName']),
            self::AI_MAX_TOKENS => (string) $values['aiMaxTokens'],
            self::AI_MAX_CHARS_PER_FILE => (string) $values['aiMaxCharsPerFile'],
            self::AI_MAX_CHARS_TOTAL => (string) $values['aiMaxCharsTotal'],
        ];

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
}
