<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $settings = [
            'ai.provider' => 'openrouter',
            'ai.base_url' => 'https://openrouter.ai/api/v1',
            'ai.api_key' => '',
            'ai.default_model' => 'openrouter/free',
            'ai.timeout' => '90',
            'ai.models_timeout' => '30',
            'ai.temperature' => '0.2',
            'ai.models_cache_minutes' => '10',
        ];

        DB::table('system_settings')->insertOrIgnore(
            array_map(
                static fn (string $value, string $key): array => [
                    'key' => $key,
                    'value' => $value,
                    'updated_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $settings,
                array_keys($settings),
            ),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('system_settings')
            ->whereIn('key', [
                'ai.provider',
                'ai.base_url',
                'ai.api_key',
                'ai.default_model',
                'ai.timeout',
                'ai.models_timeout',
                'ai.temperature',
                'ai.models_cache_minutes',
            ])
            ->whereNull('updated_by')
            ->delete();
    }
};
