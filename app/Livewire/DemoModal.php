<?php

namespace App\Livewire;

use Livewire\Component;

/**
 * Componente de demostración (Parte 1) que valida:
 * - Modal Liquid Glass controlado por Alpine.js dentro de Livewire.
 * - Notificaciones toast mediante SweetAlert2 despachadas desde PHP.
 * - Flujo de confirmación de eliminación mediante SweetAlert2 <-> Livewire.
 */
class DemoModal extends Component
{
    public function showToast(): void
    {
        $this->dispatch('toast', type: 'success', message: '¡Notificación toast enviada desde Livewire + SweetAlert2!');
    }

    public function askDelete(): void
    {
        $this->dispatch(
            'confirm-delete',
            title: '¿Eliminar elemento de prueba?',
            text: 'Este registro se eliminará de forma permanente y no se puede deshacer.'
        );
    }

    #[On('confirmed-delete')]
    public function handleConfirmedDelete(array $data = []): void
    {
        $this->dispatch('toast', type: 'success', message: 'Eliminación confirmada y procesada correctamente.');
    }

    public function render()
    {
        return view('livewire.demo-modal');
    }
}
