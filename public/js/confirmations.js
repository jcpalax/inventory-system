const confirmationDialog = document.querySelector('[data-confirm-dialog]');

if (confirmationDialog instanceof HTMLDialogElement) {
    const confirmationTitle = confirmationDialog.querySelector('[data-confirm-title]');
    const confirmationMessage = confirmationDialog.querySelector('[data-confirm-message]');
    const cancelButton = confirmationDialog.querySelector('[data-confirm-cancel]');
    const confirmButton = confirmationDialog.querySelector('[data-confirm-submit]');
    let pendingForm = null;
    let pendingSubmitter = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;

            return;
        }

        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        confirmationTitle.textContent = form.dataset.confirmTitle || 'Confirm action';
        confirmationMessage.textContent = form.dataset.confirmMessage;
        confirmButton.textContent = form.dataset.confirmLabel || 'Confirm';
        confirmationDialog.showModal();
    });

    cancelButton.addEventListener('click', () => confirmationDialog.close('cancel'));

    confirmButton.addEventListener('click', () => {
        const form = pendingForm;
        const submitter = pendingSubmitter;
        pendingForm = null;
        pendingSubmitter = null;
        confirmationDialog.close('confirm');

        if (form) {
            form.dataset.confirmed = 'true';

            if (submitter && submitter.form === form) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        }
    });

    confirmationDialog.addEventListener('click', (event) => {
        if (event.target === confirmationDialog) {
            confirmationDialog.close('cancel');
        }
    });

    confirmationDialog.addEventListener('close', () => {
        pendingForm = null;
        pendingSubmitter = null;
    });
}
