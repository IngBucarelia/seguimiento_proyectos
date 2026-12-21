<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Services\AiClientService;
use App\Services\SystemSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class SystemSettingsIndex extends Component
{
    public string $applicationName = '';

    public string $aiBaseUrl = AiClientService::DEFAULT_BASE_URL;

    public string $aiApiKey = '';

    public bool $aiApiKeyConfigured = false;

    public bool $clearAiApiKey = false;

    public string $aiDefaultModel = AiClientService::DEFAULT_MODEL;

    public int $aiTimeout = 90;

    public int $aiModelsTimeout = 30;

    public float $aiTemperature = 0.2;

    public int $aiMaxTokens = 32768;

    public int $aiModelsCacheMinutes = 10;

    public int $aiMaxCharsPerFile = 180000;

    public int $aiMaxCharsTotal = 240000;

    public function mount(SystemSettingsService $settings): void
    {
        Gate::authorize('manage-system-settings');

        $values = $settings->values();
        $this->applicationName = $values['applicationName'];
        $this->aiBaseUrl = $values['aiBaseUrl'];
        $this->aiApiKeyConfigured = $values['aiApiKeyConfigured'];
        $this->aiDefaultModel = $values['aiDefaultModel'];
        $this->aiTimeout = $values['aiTimeout'];
        $this->aiModelsTimeout = $values['aiModelsTimeout'];
        $this->aiTemperature = $values['aiTemperature'];
        $this->aiMaxTokens = $values['aiMaxTokens'];
        $this->aiModelsCacheMinutes = $values['aiModelsCacheMinutes'];
        $this->aiMaxCharsPerFile = $values['aiMaxCharsPerFile'];
        $this->aiMaxCharsTotal = $values['aiMaxCharsTotal'];
    }

    public function save(SystemSettingsService $settings): void
    {
        Gate::authorize('manage-system-settings');

        $this->applicationName = trim($this->applicationName);
        $this->aiBaseUrl = rtrim(trim($this->aiBaseUrl), '/');
        $this->aiDefaultModel = trim($this->aiDefaultModel);
        $this->aiApiKey = trim($this->aiApiKey);

        if (strcasecmp($this->aiDefaultModel, 'Free Models Router') === 0) {
            $this->aiDefaultModel = AiClientService::DEFAULT_MODEL;
        }

        $this->validate([
            'applicationName' => ['required', 'string', 'max:120'],
            'aiBaseUrl' => [
                'required',
                'string',
                'url:https',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                    if ($host !== 'openrouter.ai') {
                        $fail('El endpoint debe pertenecer al dominio openrouter.ai.');
                    }
                },
            ],
            'aiApiKey' => ['nullable', 'string', 'max:5000'],
            'aiDefaultModel' => ['required', 'string', 'max:200'],
            'aiTimeout' => ['required', 'integer', 'min:10', 'max:600'],
            'aiModelsTimeout' => ['required', 'integer', 'min:10', 'max:120'],
            'aiTemperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'aiMaxTokens' => ['required', 'integer', 'min:1024', 'max:131072'],
            'aiModelsCacheMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'aiMaxCharsPerFile' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'aiMaxCharsTotal' => ['required', 'integer', 'min:1000', 'max:2000000'],
        ], [
            'applicationName.required' => 'El nombre del sistema es obligatorio.',
            'applicationName.max' => 'El nombre del sistema no puede superar los 120 caracteres.',
            'aiBaseUrl.required' => 'Indica el endpoint de OpenRouter.',
            'aiBaseUrl.url' => 'El endpoint de OpenRouter debe ser una URL HTTPS válida.',
            'aiBaseUrl.max' => 'El endpoint de OpenRouter no puede superar los 500 caracteres.',
            'aiApiKey.max' => 'La clave API no puede superar los 5.000 caracteres.',
            'aiDefaultModel.required' => 'Indica el modelo predeterminado.',
            'aiDefaultModel.max' => 'El modelo predeterminado no puede superar los 200 caracteres.',
            'aiTimeout.required' => 'Indica el tiempo de espera para las respuestas.',
            'aiTimeout.integer' => 'El tiempo de espera debe ser un número entero.',
            'aiTimeout.min' => 'El tiempo de espera debe ser de al menos 10 segundos.',
            'aiTimeout.max' => 'El tiempo de espera no puede superar los 600 segundos.',
            'aiModelsTimeout.required' => 'Indica el tiempo de espera para consultar modelos.',
            'aiModelsTimeout.integer' => 'El tiempo de espera de modelos debe ser un número entero.',
            'aiModelsTimeout.min' => 'El tiempo de espera de modelos debe ser de al menos 10 segundos.',
            'aiModelsTimeout.max' => 'El tiempo de espera de modelos no puede superar los 120 segundos.',
            'aiTemperature.required' => 'Indica la temperatura del modelo.',
            'aiTemperature.numeric' => 'La temperatura debe ser un número.',
            'aiTemperature.min' => 'La temperatura no puede ser negativa.',
            'aiTemperature.max' => 'La temperatura no puede superar 2.',
            'aiMaxTokens.required' => 'Indica el límite máximo de tokens de salida.',
            'aiMaxTokens.integer' => 'El límite de tokens debe ser un número entero.',
            'aiMaxTokens.min' => 'El límite de tokens debe ser de al menos 1.024.',
            'aiMaxTokens.max' => 'El límite de tokens no puede superar 131.072.',
            'aiModelsCacheMinutes.required' => 'Indica durante cuánto tiempo se conservará el listado de modelos.',
            'aiModelsCacheMinutes.integer' => 'La duración de caché debe ser un número entero.',
            'aiModelsCacheMinutes.min' => 'La caché de modelos debe durar al menos 1 minuto.',
            'aiModelsCacheMinutes.max' => 'La caché de modelos no puede superar 1.440 minutos.',
            'aiMaxCharsPerFile.required' => 'Indica el límite de caracteres por archivo.',
            'aiMaxCharsPerFile.integer' => 'El límite por archivo debe ser un número entero.',
            'aiMaxCharsPerFile.min' => 'El límite por archivo debe ser de al menos 1.000 caracteres.',
            'aiMaxCharsPerFile.max' => 'El límite por archivo no puede superar 1.000.000 de caracteres.',
            'aiMaxCharsTotal.required' => 'Indica el límite total de contexto.',
            'aiMaxCharsTotal.integer' => 'El límite total debe ser un número entero.',
            'aiMaxCharsTotal.min' => 'El límite total debe ser de al menos 1.000 caracteres.',
            'aiMaxCharsTotal.max' => 'El límite total no puede superar 2.000.000 de caracteres.',
        ]);

        if ($this->aiMaxCharsTotal < $this->aiMaxCharsPerFile) {
            $this->addError('aiMaxCharsTotal', 'El límite total debe ser igual o mayor que el límite por archivo.');

            return;
        }

        if ($this->clearAiApiKey && $this->aiApiKey !== '') {
            $this->addError('aiApiKey', 'No ingreses una clave nueva y la opción de eliminarla al mismo tiempo.');

            return;
        }

        $settings->update([
            'applicationName' => $this->applicationName,
            'aiBaseUrl' => $this->aiBaseUrl,
            'aiApiKey' => $this->aiApiKey,
            'clearAiApiKey' => $this->clearAiApiKey,
            'aiDefaultModel' => $this->aiDefaultModel,
            'aiTimeout' => $this->aiTimeout,
            'aiModelsTimeout' => $this->aiModelsTimeout,
            'aiTemperature' => $this->aiTemperature,
            'aiMaxTokens' => $this->aiMaxTokens,
            'aiModelsCacheMinutes' => $this->aiModelsCacheMinutes,
            'aiMaxCharsPerFile' => $this->aiMaxCharsPerFile,
            'aiMaxCharsTotal' => $this->aiMaxCharsTotal,
        ], Auth::id() !== null ? (int) Auth::id() : null);

        $this->aiApiKey = '';
        $this->clearAiApiKey = false;
        $this->aiApiKeyConfigured = $settings->values()['aiApiKeyConfigured'];
        $this->resetValidation();
        $this->dispatch('ai-default-model-updated');
        $this->dispatch('toast', type: 'success', message: 'Configuración del sistema actualizada correctamente.');
    }

    public function render(): View
    {
        return view('livewire.settings.system-settings-index')
            ->extends('layouts.app')
            ->title('| Configuración del Sistema');
    }
}
