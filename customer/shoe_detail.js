const shoeDetailForm = document.querySelector('.shoe-detail-form');

if (shoeDetailForm) {
    const variants = JSON.parse(shoeDetailForm.dataset.variants);
    const shoeName = shoeDetailForm.dataset.shoeName;
    const sizeSelect = document.getElementById('sizeSelect');
    const colorSelect = document.getElementById('colorSelect');
    const variantId = document.getElementById('shoeVariantId');
    const variantPrice = document.getElementById('variantPrice');
    const variantAvailability = document.getElementById('variantAvailability');
    const addToCartButton = document.getElementById('addToCartButton');
    const shoeDetailImage = document.getElementById('shoeDetailImage');

    function updateVariantSelection() {
        const selectedVariant = variants.find(variant =>
            String(variant.size_id) === sizeSelect.value &&
            String(variant.color_id) === colorSelect.value
        );
        const selectedColorVariant = selectedVariant ||
            (colorSelect.value && variants.find(variant =>
                String(variant.color_id) === colorSelect.value
            )) ||
            (sizeSelect.value && variants.find(variant =>
                String(variant.size_id) === sizeSelect.value
            )) ||
            variants[0];
        if (selectedColorVariant) {
            shoeDetailImage.src = selectedColorVariant.image_path;
            shoeDetailImage.alt = `${shoeName} - ${selectedColorVariant.color_name}`;
        }

        variantId.value = selectedVariant ? selectedVariant.shoe_variant_id : '';
        addToCartButton.disabled = !selectedVariant ||
            Number(selectedVariant.quantity) < 1 ||
            Number(selectedVariant.status_id) !== 1;

        if (!sizeSelect.value || !colorSelect.value) {
            variantPrice.textContent = 'Choose a size and color to see the price.';
            variantAvailability.textContent = '';
            return;
        }

        if (!selectedVariant) {
            variantPrice.textContent = 'This size and color combination is unavailable.';
            variantAvailability.textContent = '';
            return;
        }

        variantPrice.textContent = `RM${Number(selectedVariant.shoe_price).toFixed(2)}`;
        variantAvailability.textContent = addToCartButton.disabled ? 'Out of stock' : 'In stock';
    }

    sizeSelect.addEventListener('change', updateVariantSelection);
    colorSelect.addEventListener('change', updateVariantSelection);
    updateVariantSelection();
}
