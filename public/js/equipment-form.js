function initializeEquipmentForm(root = document) {
    const form = root.querySelector('form.grid');
    if (!form) {
        return;
    }
    const categoryInput = document.querySelector('[name="category"]');
    const cartridgeField = document.getElementById('ink-cartridge-field');
    const cartridgeInput = cartridgeField ? cartridgeField.querySelector('[name="ink_cartridge_no"]') : null;
    const itemList = form.querySelector('[data-equipment-items]');
    const itemTemplate = document.getElementById('equipment-item-template');
    const addItemButton = form.querySelector('[data-add-equipment-item]');
    const sharedPropertyNumberField = document.getElementById('shared-property-number-field');
    const sharedPropertyNumberInput = sharedPropertyNumberField
        ? sharedPropertyNumberField.querySelector('[name="shared_property_number"]')
        : null;
    const individualPropertyNumberHelp = document.getElementById('individual-property-number-help');

    form.querySelectorAll('[data-uppercase]').forEach(function (field) {
        field.value = field.value.toUpperCase();
    });

    function updateInkCartridgeField() {
        const equipmentNames = Array.from(form.querySelectorAll('[data-equipment-name]'))
            .map(function (field) {
                return field.value;
            });
        const description = `${equipmentNames.join(' ')} ${categoryInput.value}`.toLowerCase();
        const isPrinter = /\b(printer|inkjet|laserjet|photocopier|mfp)\b/.test(description);
        if (cartridgeField && cartridgeInput) {
            cartridgeField.hidden = !isPrinter;
            cartridgeInput.disabled = !isPrinter;
        }
    }

    function updatePropertyNumberFields() {
        if (!itemList) {
            return;
        }

        const selectedMode = form.querySelector('[name="property_number_mode"]:checked');
        const mode = selectedMode ? selectedMode.value : 'same';
        const usesSharedNumber = mode === 'same';

        if (sharedPropertyNumberField && sharedPropertyNumberInput) {
            sharedPropertyNumberField.hidden = !usesSharedNumber;
            sharedPropertyNumberInput.disabled = !usesSharedNumber;
        }
        if (individualPropertyNumberHelp) {
            individualPropertyNumberHelp.hidden = usesSharedNumber;
        }

        itemList.querySelectorAll('[data-equipment-item]').forEach(function (row) {
            const propertyNumberField = row.querySelector('[data-item-property-number]');
            const propertyNumberInput = propertyNumberField.querySelector('input');
            propertyNumberField.hidden = usesSharedNumber;
            propertyNumberInput.disabled = usesSharedNumber;
        });
    }

    function updateItemIndexes() {
        const rows = itemList.querySelectorAll('[data-equipment-item]');
        rows.forEach(function (row, index) {
            row.querySelector('[data-item-number]').textContent = String(index + 1);
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/items\[[^\]]+\]/, `items[${index}]`);
            });
            row.querySelector('[data-remove-equipment-item]').disabled = rows.length === 1;
        });
    }

    form.addEventListener('input', function (event) {
        const field = event.target;
        if (typeof field.matches !== 'function') {
            return;
        }

        if (field.matches('[data-uppercase]')) {
            const start = field.selectionStart;
            const end = field.selectionEnd;
            field.value = field.value.toUpperCase();
            if (start !== null && end !== null) {
                field.setSelectionRange(start, end);
            }
        }
        if (field.matches('[data-equipment-name]')) {
            updateInkCartridgeField();
        }
    });

    form.addEventListener('change', function (event) {
        if (event.target.matches('[name="property_number_mode"]')) {
            updatePropertyNumberFields();
        }
        if (event.target === categoryInput) {
            updateInkCartridgeField();
        }
    });

    if (itemList && itemTemplate && addItemButton) {
        itemList.addEventListener('click', function (event) {
            const removeButton = event.target.closest('[data-remove-equipment-item]');
            if (!removeButton || itemList.querySelectorAll('[data-equipment-item]').length === 1) {
                return;
            }

            removeButton.closest('[data-equipment-item]').remove();
            updateItemIndexes();
            updateInkCartridgeField();
        });

        addItemButton.addEventListener('click', function () {
            itemList.appendChild(itemTemplate.content.firstElementChild.cloneNode(true));
            updateItemIndexes();
            updatePropertyNumberFields();
        });

        updateItemIndexes();
        updatePropertyNumberFields();
    }

    updateInkCartridgeField();
}

window.initializeEquipmentForm = initializeEquipmentForm;

document.addEventListener('DOMContentLoaded', function () {
    initializeEquipmentForm();
});
