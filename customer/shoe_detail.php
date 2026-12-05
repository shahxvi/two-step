<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart_csrf_token'])) {
    $_SESSION['cart_csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/order_notifications.php';

$unread_order_notifs = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $unread_order_notifs = get_unread_order_notification_count($conn, $user_id);
}

$shoe_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt_shoe = $conn->prepare(
    "SELECT shoe.*, brand.brand_name
     FROM shoe
     JOIN brand ON brand.brand_id = shoe.brand_id
     WHERE shoe.shoe_id = ?"
);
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
            <a href="customer/account.php"><strong>My Account</strong></a> |
            <a href="customer/orders.php" class="nav-orders-link">
                <strong>Orders</strong>
                <?php if ($unread_order_notifs > 0): ?>
                    <span class="nav-notif-badge" aria-label="<?= $unread_order_notifs ?> unread notifications"><?= $unread_order_notifs ?></span>
                <?php endif; ?>
            </a> |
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
                <p class="shoe-detail-brand"><?= htmlspecialchars($shoe['brand_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1 id="shoe-name"><?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="shoe-description"><?= htmlspecialchars($shoe['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            </section>

            <section class="shoe-options" aria-labelledby="shoe-options-heading">
                <h2 id="shoe-options-heading">Choose your options</h2>
                <?php if (!empty($variants)): ?>
                    <form
                        class="shoe-detail-form"
                        action="customer/cart/add_to_cart.php"
                        method="POST"
                        data-variants="<?= htmlspecialchars(
                            json_encode(
                                $variants,
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        data-shoe-name="<?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?>"
                    >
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
    <script src="customer/shoe_detail.js?v=2" defer></script>
    <style>
        .option-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
        .option-btn {
            min-width: 64px; padding: 9px 12px; border: 1px solid #c9c3bc; border-radius: 8px;
            background: #fff; color: #302923; font: inherit; cursor: pointer; text-align: center;
            line-height: 1.2;
        }
        .option-btn small { display: block; margin-top: 2px; font-size: 11px; color: #766b62; }
        .option-btn:hover:not(:disabled) { border-color: #807166; }
        .option-btn:focus-visible { outline: 3px solid rgba(128, 113, 102, 0.35); outline-offset: 2px; }
        .option-btn[aria-pressed="true"] { background: #807166; border-color: #807166; color: #fff; }
        .option-btn[aria-pressed="true"] small { color: #eae7e2; }
        .option-btn:disabled { background: #f1eeea; color: #a39a91; cursor: not-allowed; text-decoration: line-through; }
        .option-btn:disabled small { text-decoration: none; }

        /* Color buttons: colour only */
        .option-btn.is-color,
        .option-btn.is-color[aria-pressed="true"],
        .option-btn.is-color:hover:not(:disabled) {
            position: relative;
            width: 38px; height: 38px; min-width: 38px; padding: 0;
            border: 1px solid rgba(0, 0, 0, 0.3);
            border-radius: 50%;
        }
        .option-btn.is-color[aria-pressed="true"] {
            box-shadow: 0 0 0 2px #fff, 0 0 0 4px #302923;
        }
        .option-btn.is-color:hover:not(:disabled):not([aria-pressed="true"]) {
            box-shadow: 0 0 0 2px #fff, 0 0 0 3px #807166;
        }
        .option-btn.is-color:disabled { opacity: 0.4; }
        .option-btn.is-color:disabled::after {
            content: ""; position: absolute; left: 50%; top: -2px; bottom: -2px; width: 2px;
            background: #5a5a5a; transform: translateX(-50%) rotate(45deg);
        }

        /* Hides the original selects visually but keeps them in the form */
        .select-hidden {
            position: absolute; width: 1px; height: 1px; opacity: 0;
            overflow: hidden; pointer-events: none;
        }
    </style>
    <script>
    (function () {
        const form = document.querySelector('.shoe-detail-form');
        if (!form) return;

        const sizeSelect  = document.getElementById('sizeSelect');
        const colorSelect = document.getElementById('colorSelect');
        const LOW_STOCK   = 10;

        // Add your own color names here if a shoe color isn't recognised
        const CUSTOM_COLORS = {
            'beige': '#d9c7a3', 'cream': '#f3ead3', 'off white': '#f2efe6', 'off-white': '#f2efe6',
            'grey': '#808080', 'gray': '#808080', 'navy': '#1f2a5a', 'navy blue': '#1f2a5a',
            'olive': '#6b7036', 'khaki': '#bdb76b', 'tan': '#c8a77a', 'sand': '#d8c3a0',
            'maroon': '#7b1e2b', 'burgundy': '#6d1a2c', 'mint': '#a8e6c3', 'sage': '#9caf88',
            'light grey': '#d3d3d3', 'light gray': '#d3d3d3', 'dark grey': '#555555', 'dark gray': '#555555'
        };

        // Color name -> usable CSS color, or null if it can't be matched
        function resolveColor(name) {
            const n = name.trim().toLowerCase();
            const candidates = [n, n.replace(/[\s\-_]/g, '')];
            n.split(/[\s\/\-&]+/).reverse().forEach(w => candidates.push(w));
            for (const c of candidates) {
                if (CUSTOM_COLORS[c]) return CUSTOM_COLORS[c];
                if (c && CSS.supports('color', c)) return c;
            }
            return null;
        }

        const variants = JSON.parse(form.dataset.variants || '[]').map(v => ({
            size:  String(v.size_id),
            color: String(v.color_id),
            qty:   parseInt(v.quantity, 10) || 0
        }));
        const initialVariant = variants.find(variant => variant.qty > 0) || variants[0];
        if (initialVariant) colorSelect.value = initialVariant.color;

        // null = this size/color combination does not exist
        function qtyFor(size, color) {
            const v = variants.find(x => x.size === size && x.color === color);
            return v ? v.qty : null;
        }
        function totalQtyForSize(size) {
            return variants.reduce((total, variant) => (
                variant.size === size ? total + variant.qty : total
            ), 0);
        }
        function anyStock(key, id) {
            return variants.some(v => v[key] === id && v.qty > 0);
        }
        function note(q) {
            if (q === null) return 'Not available';
            if (q <= 0) return 'Sold out';
            if (q < LOW_STOCK) return q + ' left';
            return '';
        }
        function fire(select) {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        // Turns a <select> into a group of buttons (select stays in the DOM, hidden)
        function buildButtons(select, labelPrefix, groupLabel, isColor) {
            const wrap = document.createElement('div');
            wrap.className = 'option-buttons';
            wrap.setAttribute('role', 'group');
            wrap.setAttribute('aria-label', groupLabel);

            Array.from(select.options).filter(o => o.value !== '').forEach(opt => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'option-btn';
                btn.dataset.value = opt.value;
                btn.dataset.name  = opt.textContent.trim();
                btn.dataset.label = labelPrefix + opt.textContent.trim();
                btn.setAttribute('aria-pressed', 'false');

                if (isColor) {
                    const css = resolveColor(opt.textContent);
                    if (css) {
                        btn.classList.add('is-color');
                        btn.dataset.swatch = css;
                    }
                }

                btn.addEventListener('click', () => {
                    select.value = select.value === opt.value ? '' : opt.value;
                    fire(select);
                    refresh();
                });
                wrap.appendChild(btn);
            });

            select.classList.add('select-hidden');
            select.tabIndex = -1;
            select.setAttribute('aria-hidden', 'true');
            select.parentNode.appendChild(wrap);
            return wrap;
        }

        const sizeWrap  = buildButtons(sizeSelect,  '',    'Choose size (UK)', false);
        const colorWrap = buildButtons(colorSelect, '',    'Choose color',     true);

        // Updates one button group. Returns true if it had to clear the selection.
        function updateGroup(wrap, select, key, otherKey, otherValue) {
            const selected = select.value;
            let cleared = false;

            wrap.querySelectorAll('.option-btn').forEach(btn => {
                const id = btn.dataset.value;
                let q, text;
                if (key === 'size') {
                    q = otherValue ? qtyFor(id, otherValue) : totalQtyForSize(id);
                    text = q === null ? 'Not available' : q > 0 ? q + ' left' : 'Sold out';
                } else if (otherValue) {
                    q = qtyFor(otherValue, id);
                    text = note(q);
                } else {
                    q = anyStock(key, id) ? 1 : 0;
                    text = q > 0 ? '' : 'Sold out';
                }

                const disabled = !(q > 0);
                const isSelected = id === selected;
                btn.disabled = disabled;
                btn.setAttribute('aria-pressed', String(isSelected));

                btn.textContent = '';
                if (btn.dataset.swatch) {
                    // Colour-only button: no text, name and stock go in the tooltip
                    btn.style.background = btn.dataset.swatch;
                    const tip = btn.dataset.name + (text ? ' (' + text.toLowerCase() + ')' : '');
                    btn.title = tip;
                    btn.setAttribute('aria-label', tip);
                } else {
                    btn.append(btn.dataset.label);
                    if (text) {
                        const small = document.createElement('small');
                        small.textContent = text;
                        btn.appendChild(small);
                    }
                }

                if (disabled && isSelected) {
                    select.value = '';
                    fire(select);
                    cleared = true;
                }
            });
            return cleared;
        }

        function refresh() {
            const cleared1 = updateGroup(sizeWrap,  sizeSelect,  'size',  'color', colorSelect.value);
            const cleared2 = updateGroup(colorWrap, colorSelect, 'color', 'size',  sizeSelect.value);
            if (cleared1 || cleared2) refresh();
        }

        refresh();
    })();
    </script>
</body>
</html>