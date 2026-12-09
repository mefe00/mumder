document.addEventListener('click', (event) => {
    const trigger = event.target.closest?.('[data-person-biography]');
    if (!trigger) return;

    const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
    if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
});
