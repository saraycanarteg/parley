// Comportamiento de los componentes base (x-modal, x-chip). Sin framework.

document.addEventListener('click', (evento) => {
    const abrir = evento.target.closest('[data-abrir-modal]');
    if (abrir) {
        document.getElementById(abrir.dataset.abrirModal)?.showModal();
        return;
    }

    const cerrar = evento.target.closest('[data-cerrar-modal]');
    if (cerrar) {
        cerrar.closest('dialog')?.close();
        return;
    }

    // Clic en el fondo oscuro: el <dialog> no tiene relleno, así que solo el fondo es el propio dialog
    if (evento.target instanceof HTMLDialogElement) {
        evento.target.close();
        return;
    }

    // x-chip con botón ×: avisa con un evento y lo quita
    const quitar = evento.target.closest('[data-quitar-chip]');
    if (quitar) {
        const chip = quitar.parentElement;
        chip.dispatchEvent(new CustomEvent('chip:quitado', { bubbles: true }));
        chip.remove();
    }
});
