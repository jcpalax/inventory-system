function initializePreventiveMaintenanceForm(root = document) {
    const equipmentSelect = root.querySelector('[name="equipment_id"]');
    const equipmentPreview = root.querySelector('[data-equipment-preview]');
    const customList = root.querySelector('[data-custom-checklist-list]');
    const customTemplate = root.querySelector('[data-custom-checklist-template]');
    const addCustomButton = root.querySelector('[data-add-custom-checklist-item]');

    if (equipmentSelect && equipmentPreview) {

    const fields = {
        division: equipmentPreview.querySelector('[data-equipment-field="division"]'),
        accountableOfficer: equipmentPreview.querySelector('[data-equipment-field="accountableOfficer"]'),
        assignedTo: equipmentPreview.querySelector('[data-equipment-field="assignedTo"]'),
        brandModel: equipmentPreview.querySelector('[data-equipment-field="brandModel"]'),
        serial: equipmentPreview.querySelector('[data-equipment-field="serial"]'),
        propertyNumber: equipmentPreview.querySelector('[data-equipment-field="propertyNumber"]'),
        parIcsNumber: equipmentPreview.querySelector('[data-equipment-field="parIcsNumber"]'),
        dateAcquired: equipmentPreview.querySelector('[data-equipment-field="dateAcquired"]'),
    };

    function updateEquipmentPreview() {
        const selectedOption = equipmentSelect.selectedOptions[0];
        if (!selectedOption || !selectedOption.value) {
            equipmentPreview.hidden = true;
            return;
        }

        fields.division.textContent = selectedOption.dataset.division || '—';
        fields.accountableOfficer.textContent = selectedOption.dataset.accountableOfficer || '—';
        fields.assignedTo.textContent = selectedOption.dataset.assignedTo || '—';
        fields.brandModel.textContent = [selectedOption.dataset.brand, selectedOption.dataset.model]
            .filter(Boolean)
            .join(' ') || '—';
        fields.serial.textContent = selectedOption.dataset.serial || '—';
        fields.propertyNumber.textContent = selectedOption.dataset.propertyNumber || '—';
        fields.parIcsNumber.textContent = selectedOption.dataset.parIcsNumber || '—';
        fields.dateAcquired.textContent = selectedOption.dataset.dateAcquired || '—';
        equipmentPreview.hidden = false;
    }

        equipmentSelect.addEventListener('change', updateEquipmentPreview);
        updateEquipmentPreview();
    }

    if (!customList || !customTemplate || !addCustomButton) {
        return;
    }

    function updateCustomIndexes() {
        const rows = customList.querySelectorAll('[data-custom-checklist-item]');
        rows.forEach(function (row, index) {
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name
                    .replace(/custom_checklist_items\[[^\]]+\]/, `custom_checklist_items[${index}]`);
            });
        });
    }

    customList.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-custom-checklist-item]');
        if (!removeButton) {
            return;
        }
        removeButton.closest('[data-custom-checklist-item]').remove();
        updateCustomIndexes();
    });

    addCustomButton.addEventListener('click', function () {
        customList.insertAdjacentHTML('beforeend', customTemplate.innerHTML);
        updateCustomIndexes();
    });
}

window.initializePreventiveMaintenanceForm = initializePreventiveMaintenanceForm;

document.addEventListener('DOMContentLoaded', function () {
    initializePreventiveMaintenanceForm();
});
