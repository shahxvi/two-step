<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart_csrf_token'])) {
    $_SESSION['cart_csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/../config/db.php';

$shoe_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt_shoe = $conn->prepare("SELECT * FROM shoe WHERE shoe_id = ?");
$stmt_shoe->bind_param("i", $shoe_id);
$stmt_shoe->execute();
$shoe = $stmt_shoe->get_result()->fetch_assoc();

if (!$shoe) {
    die("Shoe not found.");
}

$sql_variants = "SELECT
                    sv.shoe_variant_id,
                    sv.shoe_price,
                    sv.quantity,
                    sv.status_id,
                    sv.image_path,
                    sz.size_id,
                    sz.size_uk,
                    c.color_id,
                    c.color_name
                 FROM shoe_variant AS sv
                 JOIN size AS sz ON sv.size_id = sz.size_id
                 JOIN color AS c ON sv.color_id = c.color_id
                 WHERE sv.shoe_id = ?
                 ORDER BY sz.size_uk, c.color_name";
$stmt_var = $conn->prepare($sql_variants);
$stmt_var->bind_param("i", $shoe_id);
$stmt_var->execute();
$variants_result = $stmt_var->get_result();

$variants = [];
$sizeOptions = [];
$colorOptions = [];
while ($row = $variants_result->fetch_assoc()) {
    $variants[] = $row;
    $sizeOptions[$row['size_id']] = $row['size_uk'];
    $colorOptions[$row['color_id']] = $row['color_name'];
}
$stmt_var->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2 Step Sneakers - Shoe Details</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png"/>
    <link rel="stylesheet" href="customer/browse.css">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <a href="customer/browse.php"><img src="images/logo.png" alt="2 Step Sneakers Logo" class="logo"></a>
        </div>
        <nav>
            <a href="customer/browse.php"><strong>Browse</strong></a> |
            <a href="customer/cart/cart.php"><strong>Cart</strong></a> |
            <a href="auth/logout.php"><strong>Logout</strong></a>
        </nav>
    </header>


    <main class="shoe-detail-page">
        <div class="shoe-detail-layout">
            <section class="shoe-overview" aria-labelledby="shoe-name">
                <img
                    id="shoeDetailImage"
                    class="shoe-detail-image"
                    src="<?= htmlspecialchars($variants[0]['image_path'] ?? 'images/logo.png', ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?>"
                >
                <h1 id="shoe-name"><?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="shoe-description"><?= htmlspecialchars($shoe['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            </section>

            <section class="shoe-options" aria-labelledby="shoe-options-heading">
                <h2 id="shoe-options-heading">Choose your options</h2>
                <?php if (!empty($variants)): ?>
                    <form class="shoe-detail-form" action="customer/cart/add_to_cart.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['cart_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="shoe-option-field">
                            <label for="sizeSelect">Choose Size (UK)</label>
                            <select id="sizeSelect" required>
                                <option value="">-- Choose size --</option>
                                <?php foreach ($sizeOptions as $sizeId => $sizeUk): ?>
                                    <option value="<?= (int)$sizeId ?>"><?= htmlspecialchars($sizeUk, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="shoe-option-field">
                            <label for="colorSelect">Choose Color</label>
                            <select id="colorSelect" required>
                                <option value="">-- Choose color --</option>
                                <?php foreach ($colorOptions as $colorId => $colorName): ?>
                                    <option value="<?= (int)$colorId ?>"><?= htmlspecialchars($colorName, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <p class="shoe-variant-price"><strong id="variantPrice" aria-live="polite">Choose a size and color to see the price.</strong></p>
                        <p id="variantAvailability" class="shoe-variant-availability" aria-live="polite"></p>
                        <input type="hidden" name="shoe_variant_id" id="shoeVariantId">
                        <button id="addToCartButton" class="shoe-add-to-cart" type="submit" disabled>Add to Cart</button>
                    </form>
                <?php else: ?>
                    <p class="shoe-unavailable">This product is currently unavailable.</p>
                <?php endif; ?>

                <?php if (($_GET['error'] ?? '') === 'out_of_stock'): ?>
                    <p class="shoe-stock-error" role="alert">That size and color is out of stock.</p>
                <?php endif; ?>
            </section>
        </div>
        <a class="shoe-detail-back" href="customer/browse.php">Back to Browse</a>
    </main>
    <script>
        const variants = <?= json_encode(
            $variants,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const sizeSelect = document.getElementById('sizeSelect');
        const colorSelect = document.getElementById('colorSelect');
        const variantId = document.getElementById('shoeVariantId');
        const variantPrice = document.getElementById('variantPrice');
        const variantAvailability = document.getElementById('variantAvailability');
        const addToCartButton = document.getElementById('addToCartButton');
        const shoeDetailImage = document.getElementById('shoeDetailImage');
        const shoeName = <?= json_encode(
            $shoe['shoe_name'],
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;

        function updateVariantSelection() {
            const selectedVariant = variants.find(variant =>
                String(variant.size_id) === sizeSelect.value &&
                String(variant.color_id) === colorSelect.value
            );
            const selectedColorVariant = selectedVariant || variants.find(variant =>
                String(variant.color_id) === colorSelect.value
            );
            if (selectedColorVariant) {
                shoeDetailImage.src = selectedColorVariant.image_path;
                shoeDetailImage.alt = `${shoeName} - ${selectedColorVariant.color_name}`;
            }

            variantId.value = selectedVariant ? selectedVariant.shoe_variant_id : '';
            addToCartButton.disabled = !selectedVariant ||
                Number(selectedVariant.quantity) < 1 ||
                Number(selectedVariant.status_id) !== 1;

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
    </script>
</body>
</html>