document.querySelectorAll('[data-toast]').forEach((toast) => {
    const dismiss = () => {
        toast.classList.add('toast-hiding');
        window.setTimeout(() => toast.remove(), 200);
    };

    toast.querySelector('[data-toast-dismiss]')?.addEventListener('click', dismiss);

    if (toast.dataset.toastAutohide !== 'false') {
        window.setTimeout(dismiss, 5000);
    }
});
