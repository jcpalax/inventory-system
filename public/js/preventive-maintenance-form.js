document.addEventListener('DOMContentLoaded', function () {
    const equipmentSelect = document.querySelector('[name="equipment_id"]');
    const equipmentPreview = document.querySelector('[data-equipment-preview]');

    if (!equipmentSelect || !equipmentPreview) {
        return;
    }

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
});
