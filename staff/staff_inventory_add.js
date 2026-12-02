document.querySelectorAll('select[data-new-fields]').forEach((select) => {
    const fields = document.getElementById(select.dataset.newFields);
    const updateFields = () => {
        const isNew = select.value === 'new';
        fields.hidden = !isNew;
        fields.querySelectorAll('[data-required-when-new]').forEach((input) => {
            input.required = isNew;
        });
    };

    select.addEventListener('change', updateFields);
    updateFields();
});

const brandSelect = document.getElementById('brand_id');
const shoeModelSelect = document.getElementById('shoe_id');
const newShoeFields = document.getElementById('new-shoe-fields');
const genderTargetFields = document.getElementById('gender-target-fields');
const genderTargetSelect = document.getElementById('gender_target_id');

function updateShoeModelFields(resetSelection) {
    const brandId = brandSelect.value;

    Array.from(shoeModelSelect.options).forEach((option) => {
        if (!option.dataset.brandId) return;
        option.hidden = brandId === 'new' || option.dataset.brandId !== brandId;
        option.disabled = option.hidden;
    });

    if (brandId === 'new') {
        shoeModelSelect.value = 'new';
    } else if (resetSelection) {
        const selectedOption = shoeModelSelect.selectedOptions[0];
        if (selectedOption?.dataset.brandId && selectedOption.dataset.brandId !== brandId) {
            shoeModelSelect.value = '';
        }
    }

    const isNewShoe = shoeModelSelect.value === 'new';
    newShoeFields.hidden = !isNewShoe;
    genderTargetFields.hidden = !isNewShoe;
    newShoeFields.querySelectorAll('[data-required-when-new]').forEach((input) => {
        input.required = isNewShoe;
    });
    genderTargetSelect.required = isNewShoe;
}

brandSelect.addEventListener('change', () => updateShoeModelFields(true));
shoeModelSelect.addEventListener('change', () => updateShoeModelFields(false));
updateShoeModelFields(false);
