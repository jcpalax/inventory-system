const selectableNotifications = Array.from(
    document.querySelectorAll('[data-notification-checkbox]:not(:disabled)')
);
const selectAllNotifications = document.querySelector('[data-notification-select-all]');
const markSelectedButton = document.querySelector('[data-mark-selected]');

if (selectAllNotifications && markSelectedButton) {
    const updateSelectionControls = () => {
        const selectedCount = selectableNotifications.filter((checkbox) => checkbox.checked).length;
        const allSelected = selectableNotifications.length > 0 && selectedCount === selectableNotifications.length;

        markSelectedButton.disabled = selectedCount === 0;
        selectAllNotifications.checked = allSelected;
        selectAllNotifications.indeterminate = selectedCount > 0 && !allSelected;
    };

    selectAllNotifications.addEventListener('change', () => {
        selectableNotifications.forEach((checkbox) => {
            checkbox.checked = selectAllNotifications.checked;
        });
        updateSelectionControls();
    });

    selectableNotifications.forEach((checkbox) => {
        checkbox.addEventListener('change', updateSelectionControls);
    });

    updateSelectionControls();
}
