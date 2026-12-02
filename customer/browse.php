<?php
require_once __DIR__ . '/../config/db.php';

$sql = "
    SELECT s.shoe_id, s.shoe_name, s.description, MIN(sv.shoe_price) AS starting_price,
           preview_variant.image_path, b.brand_name
    FROM shoe AS s
    JOIN brand AS b ON b.brand_id = s.brand_id
    LEFT JOIN shoe_variant AS sv ON sv.shoe_id = s.shoe_id
    LEFT JOIN shoe_variant AS preview_variant
      ON preview_variant.shoe_variant_id = (
          SELECT MIN(sv_image.shoe_variant_id)
          FROM shoe_variant AS sv_image
          WHERE sv_image.shoe_id = s.shoe_id
      )
    GROUP BY s.shoe_id, s.shoe_name, s.description, preview_variant.image_path, b.brand_name
    ORDER BY s.shoe_id
";
$result = $conn->query($sql);

if ($result === false) {
    http_response_code(500);
    exit('Unable to load shoes.');
}

$shoes = [];
while ($shoe = $result->fetch_assoc()) {
    $shoeId = (int)$shoe['shoe_id'];
    $shoe['variants'] = [];
    $shoes[$shoeId] = $shoe;
}

$variantsResult = $conn->query(
    'SELECT sv.shoe_id, sz.size_uk, c.color_name
     FROM shoe_variant AS sv
     JOIN size AS sz ON sz.size_id = sv.size_id
     JOIN color AS c ON c.color_id = sv.color_id
     ORDER BY sz.size_uk, c.color_name'
);
if ($variantsResult === false) {
    http_response_code(500);
    exit('Unable to load shoe variants.');
}
while ($variant = $variantsResult->fetch_assoc()) {
    $shoeId = (int)$variant['shoe_id'];
    if (isset($shoes[$shoeId])) {
        $shoes[$shoeId]['variants'][] = 'size ' . $variant['size_uk'] . ' ' . $variant['color_name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2 Step Sneakers: Browsing</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="customer/browse.css">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>
        <nav>
            <a href="customer/account.php"><strong>My Account</strong></a> |
            <a href="customer/browse.php"><strong>Browse</strong></a> |
            <a href="customer/cart/cart.php"><strong>Cart</strong></a> |
            <a href="auth/logout.php"><strong>Logout</strong></a>
        </nav>
    </header>
    <main>
        <div class="browse-search">
            <label class="visually-hidden" for="shoe-search">Search by brand, model, color, or size</label>
            <input
                id="shoe-search"
                class="browse-search-input"
                type="search"
                placeholder="Search brand, model, color, or size..."
                aria-controls="shoe-grid"
            >
            <p id="browse-search-status" class="browse-search-status" role="status" aria-live="polite"></p>
        </div>

        <p id="browse-no-results" class="browse-no-results" role="status" hidden>No shoes match your search.</p>
        <div class="shoe-grid">
            <!-- Loop through the shoes from db and display them into grid cards -->
            <?php foreach ($shoes as $shoe): ?>
                <div
                    class="shoe-card"
                    data-search="<?= htmlspecialchars($shoe['brand_name'] . ' ' . $shoe['shoe_name'] . ' ' . ($shoe['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    data-variants="<?= htmlspecialchars(
                        json_encode(
                            $shoe['variants'],
                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >
                    <img
                        class="shoe-card-image"
                        src="<?= htmlspecialchars($shoe['image_path'] ?? 'images/logo.png', ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <h3 class="shoe-card-brand"><?= htmlspecialchars($shoe['brand_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="shoe-card-name"><?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="shoe-card-price"><strong><?= $shoe['starting_price'] !== null ? 'From RM' . number_format((float)$shoe['starting_price'], 2) : 'Unavailable' ?></strong></p>

                    <a href="customer/shoe_detail.php?id=<?= (int) $shoe['shoe_id'] ?>" class="shoe-card-link">Select Options</a>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    <script>
        const shoeSearch = document.getElementById('shoe-search');
        const shoeCards = Array.from(document.querySelectorAll('.shoe-card'));
        const searchStatus = document.getElementById('browse-search-status');
        const noSearchResults = document.getElementById('browse-no-results');

        function filterShoes() {
            const terms = shoeSearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
            let visibleShoes = 0;

            shoeCards.forEach((card) => {
                const productText = card.dataset.search.toLocaleLowerCase();
                const variants = JSON.parse(card.dataset.variants).map((variant) => variant.toLocaleLowerCase());
                const matches = terms.length === 0 || terms.every((term) => productText.includes(term)) ||
                    variants.some((variant) =>
                        terms.every((term) => productText.includes(term) || variant.includes(term))
                    );

                card.hidden = !matches;
                if (matches) visibleShoes++;
            });

            noSearchResults.hidden = visibleShoes !== 0;
            searchStatus.textContent = `${visibleShoes} ${visibleShoes === 1 ? 'shoe' : 'shoes'}`;
        }

        shoeSearch.addEventListener('input', filterShoes);
        filterShoes();
    </script>
</body>
</html>