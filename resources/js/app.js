import './bootstrap';

import Swal from 'sweetalert2';

window.Swal = Swal;

// SweetAlert2 - helpers reutilizables con estética Liquid Glass
window.confirmDelete = (title = '¿Eliminar registro?', text = 'Esta acción no se puede deshacer.') => {
    return Swal.fire({
        title,
        html: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        customClass: {
            container: 'glass-swal-container',
            popup: 'glass-swal-popup',
            title: 'glass-swal-title',
            content: 'glass-swal-content',
            confirmButton: 'glass-swal-confirm',
            cancelButton: 'glass-swal-cancel',
        },
    });
};

// Confirmación de cambio de estado de usuario (desactivar / reactivar)
window.confirmToggleUserStatus = ({
    title = '¿Cambiar estado del usuario?',
    text = '',
    confirmButtonText = 'Confirmar',
    icon = 'warning',
} = {}) => {
    return Swal.fire({
        title,
        html: text,
        icon,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        customClass: {
            container: 'glass-swal-container',
            popup: 'glass-swal-popup',
            title: 'glass-swal-title',
            content: 'glass-swal-content',
            confirmButton: 'glass-swal-confirm',
            cancelButton: 'glass-swal-cancel',
        },
    });
};

window.toast = (type = 'success', message = '') => {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        showCloseButton: true,
        customClass: {
            popup: 'glass-swal-toast',
            title: 'glass-swal-toast-title',
        },
    });
    Toast.fire({ icon: type, title: message });
};

/* ------------------------------------------------------------------ */
/* Puente Livewire <-> SweetAlert2                                    */
/* Escucha eventos emitidos desde PHP con $this->dispatch(...)         */
/* ------------------------------------------------------------------ */
document.addEventListener('livewire:init', () => {
    window.Livewire.on('toast', (event) => {
        const type = event?.type ?? 'success';
        const message = event?.message ?? 'Operación realizada correctamente.';
        window.toast(type, message);
    });

    window.Livewire.on('confirm-delete', async (event) => {
        const title = event?.title ?? '¿Eliminar registro?';
        const text = event?.text ?? 'Esta acción no se puede deshacer.';
        const result = await window.confirmDelete(title, text);

        if (result.isConfirmed) {
            // Dispara el evento de confirmación para que Livewire ejecute la eliminación
            window.Livewire.dispatch('confirmed-delete', {
                id: event?.id ?? null,
                model: event?.model ?? null,
            });
        }
    });

    window.Livewire.on('confirm-toggle-user-status', async (event) => {
        const result = await window.confirmToggleUserStatus({
            title: event?.title ?? '¿Cambiar estado del usuario?',
            text: event?.text ?? '',
            confirmButtonText: event?.confirmButtonText ?? 'Confirmar',
            icon: event?.icon ?? 'warning',
        });

        if (result.isConfirmed) {
            // Dispara el evento de confirmación para que Livewire ejecute el cambio de estado
            window.Livewire.dispatch('confirmed-toggle-user-status', {
                id: event?.id ?? null,
                action: event?.action ?? null,
            });
        }
    });
});

// Nota: Livewire 3 incluye y arranca su propia instancia de Alpine.
// No importar ni iniciar otra copia para evitar conflictos de reactividad.
