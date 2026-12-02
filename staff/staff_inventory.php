<?php
session_start();
require_once __DIR__ . '/../config/authorization.php';
require_role(2);
require_once __DIR__ . '/../config/db.php';

$shoe_sql = "SELECT
                sv.shoe_variant_id,
                s.shoe_id,
                b.brand_name,
                s.shoe_name,
                sv.image_path,
                sv.shoe_price,
                sz.size_uk,
                c.color_name,
                sv.quantity
             FROM shoe_variant AS sv
             JOIN shoe AS s ON sv.shoe_id = s.shoe_id
             JOIN brand AS b ON s.brand_id = b.brand_id
             JOIN size AS sz ON sv.size_id = sz.size_id
             JOIN color AS c ON sv.color_id = c.color_id
             ORDER BY b.brand_name ASC, s.shoe_name ASC, sz.size_uk ASC, c.color_name ASC";
$shoe_result = $conn->query($shoe_sql);
if (!$shoe_result) {
    die("Could not load inventory: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8'));
}

$shoes = [];
while ($row = $shoe_result->fetch_assoc()) {
    $shoeId = (int)$row['shoe_id'];
    $price = (float)$row['shoe_price'];

    if (!isset($shoes[$shoeId])) {
        $shoes[$shoeId] = [
            'brand_name' => $row['brand_name'],
            'shoe_name' => $row['shoe_name'],
            'image_path' => $row['image_path'],
            'total_stock' => 0,
            'variant_count' => 0,
            'min_price' => $price,
            'max_price' => $price,
            'variants' => [],
        ];
    }

    $shoes[$shoeId]['total_stock'] += (int)$row['quantity'];
    $shoes[$shoeId]['variant_count']++;
    $shoes[$shoeId]['min_price'] = min($shoes[$shoeId]['min_price'], $price);
    $shoes[$shoeId]['max_price'] = max($shoes[$shoeId]['max_price'], $price);
    $shoes[$shoeId]['variants'][] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>2 Step Sneakers: Staff Inventory</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="staff/staff_inventory.css">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>

        <nav>
            <a href="staff/staff_dashboard.php"><strong>Dashboard</strong></a> |
            <a href="staff/staff_orders.php"><strong>Orders</strong></a> |
            <a href="staff/staff_inventory.php"><strong>Inventory</strong></a> |
            <a href="auth/logout.php"><strong>Log Out</strong></a>
        </nav>
    </header>

    <main>
        <div class="panel inventory-panel">
            <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
                <div class="notice">Shoe details updated successfully.</div>
            <?php endif; ?>
            <?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>
                <div class="notice">Shoe variant added successfully.</div>
            <?php endif; ?>
            <div class="inventory-heading">
                <h2>Inventory</h2>
                <div class="inventory-toolbar">
                    <label class="visually-hidden" for="inventory-search">Search inventory by brand, model, size, or color</label>
                    <input
                        id="inventory-search"
                        class="inventory-search"
                        type="search"
                        placeholder="Search brand, model, size, or color..."
                        aria-controls="inventory-groups"
                    >
                    <p id="inventory-search-status" class="inventory-search-status" role="status" aria-live="polite"></p>
                </div>
                <a class="add-btn" href="staff/staff_inventory_add.php" aria-label="Add a new shoe">Add</a>
            </div>
            <div id="inventory-groups" class="inventory-groups">
                <?php if ($shoes): ?>
                    <?php foreach ($shoes as $shoe): ?>
                        <details
                            class="inventory-group"
                            data-search="<?= htmlspecialchars($shoe['brand_name'] . ' ' . $shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <summary class="inventory-group-summary">
                                <img
                                    class="inventory-shoe-image"
                                    src="<?= htmlspecialchars($shoe['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt=""
                                >
                                <span class="inventory-shoe-info">
                                    <span class="inventory-brand"><?= htmlspecialchars($shoe['brand_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong class="inventory-shoe-name"><?= htmlspecialchars($shoe['shoe_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="inventory-price">
                                        <?php if ($shoe['min_price'] === $shoe['max_price']): ?>
                                            RM<?= number_format($shoe['min_price'], 2) ?>
                                        <?php else: ?>
                                            RM<?= number_format($shoe['min_price'], 2) ?> - RM<?= number_format($shoe['max_price'], 2) ?>
                                        <?php endif; ?>
                                    </span>
                                </span>
                                <span class="inventory-group-stats">
                                    <span class="inventory-variant-count">
                                        <?= (int)$shoe['variant_count'] ?> <?= $shoe['variant_count'] === 1 ? 'variant' : 'variants' ?>
                                    </span>
                                    <span class="inventory-stock-count">
                                        <?= (int)$shoe['total_stock'] ?> in stock
                                    </span>
                                </span>
                                <span class="inventory-chevron" aria-hidden="true">▼</span>
                            </summary>

                            <div class="variant-table-scroll">
                                <table class="inventory-table">
                                    <thead>
                                        <tr>
                                            <th>Size (UK)</th>
                                            <th>Color</th>
                                            <th>Price (RM)</th>
                                            <th>Quantity</th>
                                            <th>Manage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($shoe['variants'] as $variant): ?>
                                            <tr data-search="<?= htmlspecialchars(
                                                $variant['size_uk'] . ' ' . $variant['color_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">
                                                <td><?= htmlspecialchars($variant['size_uk'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($variant['color_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= number_format((float)$variant['shoe_price'], 2) ?></td>
                                                <td><?= (int)$variant['quantity'] ?></td>
                                                <td>
                                                    <a class="manage-btn" href="staff/staff_inventory_manage.php?shoe_variant_id=<?= (int)$variant['shoe_variant_id'] ?>">Manage</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-inventory">No inventory records found.</p>
                <?php endif; ?>
            </div>
            <p id="inventory-no-results" class="inventory-no-results" hidden>No shoe models or variants match your search.</p>
        </div>
    </main>
    <script>
        const inventorySearch = document.getElementById('inventory-search');
        const inventoryGroups = Array.from(document.querySelectorAll('.inventory-group'));
        const searchStatus = document.getElementById('inventory-search-status');
        const noSearchResults = document.getElementById('inventory-no-results');
        const groupOpenStates = new Map();
        let isSearchActive = false;

        function filterInventory() {
            const queryTerms = inventorySearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
            const searching = queryTerms.length > 0;
            let visibleGroups = 0;
            let matchingVariants = 0;

            if (searching && !isSearchActive) {
                inventoryGroups.forEach((group) => groupOpenStates.set(group, group.open));
                isSearchActive = true;
            } else if (!searching && isSearchActive) {
                inventoryGroups.forEach((group) => {
                    group.open = groupOpenStates.get(group) ?? false;
                });
                groupOpenStates.clear();
                isSearchActive = false;
            }

            inventoryGroups.forEach((group) => {
                const modelText = group.dataset.search.toLocaleLowerCase();
                const rows = Array.from(group.querySelectorAll('tbody tr'));
                const matchingRows = rows.filter((row) => {
                    const rowText = `${modelText} ${row.dataset.search}`.toLocaleLowerCase();
                    return queryTerms.every((term) => rowText.includes(term));
                });
                const matchingRowSet = new Set(matchingRows);

                group.hidden = matchingRows.length === 0;
                rows.forEach((row) => {
                    row.hidden = searching && !matchingRowSet.has(row);
                });

                if (group.hidden) return;

                visibleGroups++;
                matchingVariants += matchingRows.length;

                if (searching) {
                    group.open = matchingRows.length < rows.length
                        ? true
                        : (groupOpenStates.get(group) ?? group.open);
                }
            });

            noSearchResults.hidden = visibleGroups !== 0;
            searchStatus.textContent = searching
                ? `Showing ${matchingVariants} matching ${matchingVariants === 1 ? 'variant' : 'variants'} across ${visibleGroups} ${visibleGroups === 1 ? 'shoe model' : 'shoe models'}.`
                : `${inventoryGroups.length} shoe models`;
        }

        inventorySearch.addEventListener('input', filterInventory);
        filterInventory();
    </script>
</body>
</html>