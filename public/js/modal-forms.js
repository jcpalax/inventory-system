document.addEventListener('DOMContentLoaded', function () {
    const modal = document.querySelector('[data-form-modal]');
    const modalTitle = document.querySelector('[data-form-modal-title]');
    const modalContent = document.querySelector('[data-form-modal-content]');
    const closeButton = document.querySelector('[data-form-modal-close]');

    if (!(modal instanceof HTMLDialogElement) || !modalContent || !modalTitle) {
        return;
    }

    function showErrors(errors) {
        let errorContainer = modalContent.querySelector('[data-modal-errors]');
        if (!errorContainer) {
            errorContainer = document.createElement('div');
            errorContainer.className = 'modal-errors';
            errorContainer.setAttribute('role', 'alert');
            errorContainer.dataset.modalErrors = '';
            modalContent.prepend(errorContainer);
        }

        const messages = Object.values(errors).flat();
        errorContainer.innerHTML = '';
        const heading = document.createElement('strong');
        heading.textContent = 'Please correct the following fields.';
        errorContainer.appendChild(heading);
        const list = document.createElement('ul');
        messages.forEach(function (message) {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        errorContainer.appendChild(list);
    }

    async function openModal(trigger) {
        modalTitle.textContent = trigger.dataset.modalTitle || 'Form';
        modalContent.innerHTML = '<p class="modal-loading">Loading...</p>';
        modal.showModal();

        try {
            const response = await fetch(trigger.dataset.modalUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });
            if (!response.ok) {
                throw new Error('Unable to load the form.');
            }

            const html = await response.text();
            const documentFragment = new DOMParser().parseFromString(html, 'text/html');
            const panel = documentFragment.querySelector('main .panel') || documentFragment.querySelector('.panel');
            modalContent.innerHTML = panel ? panel.innerHTML : '<p>Unable to load the form.</p>';

            if (typeof window.initializeEquipmentForm === 'function') {
                window.initializeEquipmentForm(modalContent);
            }
            if (typeof window.initializePreventiveMaintenanceForm === 'function') {
                window.initializePreventiveMaintenanceForm(modalContent);
            }
        } catch (error) {
            modalContent.innerHTML = `<p class="modal-errors">${error.message}</p>`;
        }
    }

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-modal-url]');
        if (trigger) {
            event.preventDefault();
            openModal(trigger);
        }
    });

    if (closeButton) {
        closeButton.addEventListener('click', () => modal.close());
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.close();
        }
    });

    modalContent.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        event.preventDefault();
        const submitButton = event.submitter;
        if (submitButton) {
            submitButton.disabled = true;
        }

        try {
            const response = await fetch(form.action, {
                method: form.method,
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await response.json();
            if (!response.ok) {
                showErrors(data.errors || { form: [data.message || 'Unable to save the form.'] });
                return;
            }

            modal.close();
            window.location.assign(data.redirect || window.location.href);
        } catch (error) {
            showErrors({ form: ['Unable to save the form. Please try again.'] });
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
            }
        }
    });
});
