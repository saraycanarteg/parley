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

    if (evento.target instanceof HTMLDialogElement) {
        evento.target.close();
        return;
    }

    const quitar = evento.target.closest('[data-quitar-chip]');
    if (quitar) {
        const chip = quitar.parentElement;
        chip.dispatchEvent(new CustomEvent('chip:quitado', { bubbles: true }));
        chip.remove();
    }
});
