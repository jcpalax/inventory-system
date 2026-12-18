document.querySelectorAll('[data-asset-details-open]').forEach((button) => {
    const dialogId = button.getAttribute('aria-controls');
    const dialog = dialogId ? document.getElementById(dialogId) : null;

    if (dialog instanceof HTMLDialogElement) {
        button.addEventListener('click', () => dialog.showModal());
    }
});
