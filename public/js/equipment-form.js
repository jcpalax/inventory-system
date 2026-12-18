document.addEventListener('DOMContentLoaded', function () {
    const equipmentInput = document.querySelector('[name="equipment_name"]');
    const categoryInput = document.querySelector('[name="category"]');
    const cartridgeField = document.getElementById('ink-cartridge-field');
    const cartridgeInput = cartridgeField.querySelector('[name="ink_cartridge_no"]');

    document.querySelectorAll('[data-uppercase]').forEach(function (field) {
        field.value = field.value.toUpperCase();
        field.addEventListener('input', function () {
            const start = field.selectionStart;
            const end = field.selectionEnd;
            field.value = field.value.toUpperCase();
            if (start !== null && end !== null) {
                field.setSelectionRange(start, end);
            }
        });
    });

    function updateInkCartridgeField() {
        const description = `${equipmentInput.value} ${categoryInput.value}`.toLowerCase();
        const isPrinter = /\b(printer|inkjet|laserjet|photocopier|mfp)\b/.test(description);
        cartridgeField.hidden = !isPrinter;
        cartridgeInput.disabled = !isPrinter;
    }

    equipmentInput.addEventListener('input', updateInkCartridgeField);
    categoryInput.addEventListener('change', updateInkCartridgeField);
    updateInkCartridgeField();
});
