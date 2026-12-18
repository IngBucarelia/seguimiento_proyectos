<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Services\SystemSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class SystemSettingsIndex extends Component
{
    public string $applicationName = '';

    public int $aiMaxTokens = 32768;

    public int $aiMaxCharsPerFile = 180000;

    public int $aiMaxCharsTotal = 240000;

    public function mount(SystemSettingsService $settings): void
    {
        Gate::authorize('manage-system-settings');

        $values = $settings->values();
        $this->applicationName = $values['applicationName'];
        $this->aiMaxTokens = $values['aiMaxTokens'];
        $this->aiMaxCharsPerFile = $values['aiMaxCharsPerFile'];
        $this->aiMaxCharsTotal = $values['aiMaxCharsTotal'];
    }

    public function save(SystemSettingsService $settings): void
    {
        Gate::authorize('manage-system-settings');

        $this->applicationName = trim($this->applicationName);

        $this->validate([
            'applicationName' => ['required', 'string', 'max:120'],
            'aiMaxTokens' => ['required', 'integer', 'min:1024', 'max:131072'],
            'aiMaxCharsPerFile' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'aiMaxCharsTotal' => ['required', 'integer', 'min:1000', 'max:2000000'],
        ], [
            'applicationName.required' => 'El nombre del sistema es obligatorio.',
            'applicationName.max' => 'El nombre del sistema no puede superar los 120 caracteres.',
            'aiMaxTokens.required' => 'Indica el límite máximo de tokens de salida.',
            'aiMaxTokens.integer' => 'El límite de tokens debe ser un número entero.',
            'aiMaxTokens.min' => 'El límite de tokens debe ser de al menos 1.024.',
            'aiMaxTokens.max' => 'El límite de tokens no puede superar 131.072.',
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

        $settings->update([
            'applicationName' => $this->applicationName,
            'aiMaxTokens' => $this->aiMaxTokens,
            'aiMaxCharsPerFile' => $this->aiMaxCharsPerFile,
            'aiMaxCharsTotal' => $this->aiMaxCharsTotal,
        ], Auth::id() !== null ? (int) Auth::id() : null);

        $this->resetValidation();
        $this->dispatch('toast', type: 'success', message: 'Configuración del sistema actualizada correctamente.');
    }

    public function render(): View
    {
        return view('livewire.settings.system-settings-index')
            ->extends('layouts.app')
            ->title('| Configuración del Sistema');
    }
}
