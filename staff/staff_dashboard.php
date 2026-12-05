<?php
require_once __DIR__ . '/../config/authorization.php';
require_role(2);
require_once __DIR__ . '/../config/db.php';

function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

$staffStmt = $conn->prepare(
    "SELECT COALESCE(NULLIF(fullname, ''), username) AS staff_name
     FROM user
     WHERE user_id = ?"
);
if (!$staffStmt) {
    die('Could not load staff profile: ' . e($conn->error));
}
$staffStmt->bind_param('i', $_SESSION['user_id']);
if (!$staffStmt->execute()) {
    die('Could not load staff profile: ' . e($staffStmt->error));
}
$staff = $staffStmt->get_result()->fetch_assoc();
$staffStmt->close();
if (!$staff) {
    die('Staff profile not found.');
}
$staffName = $staff['staff_name'];

$topSellerSql = "SELECT
                     b.brand_name,
                     s.shoe_name,
                     MIN(sv.image_path) AS image_path,
                     SUM(od.quantity) AS units_sold
                 FROM order_details od
                 JOIN customer_order co ON od.customer_order_id = co.customer_order_id
                 JOIN status order_status ON co.status_id = order_status.status_id
                 JOIN shoe_variant sv ON od.shoe_variant_id = sv.shoe_variant_id
                 JOIN shoe s ON sv.shoe_id = s.shoe_id
                 JOIN brand b ON s.brand_id = b.brand_id
                 WHERE order_status.status <> 'Cancelled'
                 GROUP BY s.shoe_id, b.brand_id, b.brand_name, s.shoe_name
                 ORDER BY units_sold DESC, s.shoe_name ASC, b.brand_name ASC
                 LIMIT 1";
$topSellerResult = $conn->query($topSellerSql);
if (!$topSellerResult) {
    die('Could not load top-selling shoe: ' . e($conn->error));
}
$topSeller = $topSellerResult->fetch_assoc();

$leastSellerSql = "SELECT
                       b.brand_name,
                       s.shoe_name,
                       MIN(sv.image_path) AS image_path,
                       SUM(od.quantity) AS units_sold
                   FROM order_details od
                   JOIN customer_order co ON od.customer_order_id = co.customer_order_id
                   JOIN status order_status ON co.status_id = order_status.status_id
                   JOIN shoe_variant sv ON od.shoe_variant_id = sv.shoe_variant_id
                   JOIN shoe s ON sv.shoe_id = s.shoe_id
                   JOIN brand b ON s.brand_id = b.brand_id
                   WHERE order_status.status <> 'Cancelled'
                   GROUP BY s.shoe_id, b.brand_id, b.brand_name, s.shoe_name
                   ORDER BY units_sold ASC, s.shoe_name ASC, b.brand_name ASC
                   LIMIT 1";
$leastSellerResult = $conn->query($leastSellerSql);
if (!$leastSellerResult) {
    die('Could not load least-selling shoe: ' . e($conn->error));
}
$leastSeller = $leastSellerResult->fetch_assoc();

$popularSearchesResult = $conn->query(
    'SELECT `search` AS search_term, COUNT(*) AS search_count
     FROM `search`
     GROUP BY `search`
     ORDER BY search_count DESC, search_term ASC'
);
if (!$popularSearchesResult) {
    die('Could not load search analytics: ' . e($conn->error));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>2 Step Sneakers: Staff Dashboard</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="staff/staff_dashboard.css?v=2">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>

        <nav>
            <a href="customer/account.php"><strong>My Account</strong></a> |
            <a href="staff/staff_dashboard.php"><strong>Dashboard</strong></a> |
            <a href="staff/staff_orders.php"><strong>Orders</strong></a> |
            <a href="staff/staff_inventory.php"><strong>Inventory</strong></a> |
            <a href="auth/logout.php"><strong>Log Out</strong></a>
        </nav>
    </header>

    <main>
        <section class="welcome-panel">
            <h1>Hello, <?= e($staffName) ?>!</h1>
        </section>

        <section class="search-analytics-card" aria-labelledby="search-analytics-title">
            <div class="top-seller-heading">
                <div>
                    <p class="eyebrow">Customer activity</p>
                    <h2 id="search-analytics-title">Popular Searches</h2>
                </div>
                <span class="sales-caption">Ranked by search count</span>
            </div>

            <div class="search-table-wrapper">
                <table class="search-analytics-table">
                    <thead>
                        <tr>
                            <th scope="col">Search term</th>
                            <th scope="col">Times searched</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($popularSearchesResult->num_rows > 0): ?>
                            <?php while ($popularSearch = $popularSearchesResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?= e($popularSearch['search_term']) ?></td>
                                    <td><?= number_format((int) $popularSearch['search_count']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" class="no-searches">No customer searches have been recorded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="top-seller-card" aria-labelledby="top-seller-title">
            <div class="top-seller-heading">
                <div>
                    <p class="eyebrow">Store performance</p>
                    <h2 id="top-seller-title">Highest-Selling Shoe</h2>
                </div>
                <span class="sales-caption">Ranked by units ordered</span>
            </div>

            <?php if ($topSeller): ?>
                <div class="top-seller-content">
                    <img
                        class="top-seller-image"
                        src="<?= e($topSeller['image_path']) ?>"
                        alt="<?= e($topSeller['shoe_name']) ?>"
                    >
                    <div class="top-seller-details">
                        <p class="top-seller-brand"><?= e($topSeller['brand_name']) ?></p>
                        <h3><?= e($topSeller['shoe_name']) ?></h3>
                        <p class="units-sold">
                            <strong><?= number_format((int)$topSeller['units_sold']) ?></strong>
                            <?= (int)$topSeller['units_sold'] === 1 ? 'unit' : 'units' ?> ordered
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <p class="no-sales">No shoe sales have been recorded yet.</p>
            <?php endif; ?>
        </section>

        <section class="top-seller-card" aria-labelledby="least-seller-title">
            <div class="top-seller-heading">
                <div>
                    <p class="eyebrow">Store performance</p>
                    <h2 id="least-seller-title">Lowest-Selling Shoe</h2>
                </div>
                <span class="sales-caption">Ranked by units ordered</span>
            </div>

            <?php if ($leastSeller): ?>
                <div class="top-seller-content">
                    <img
                        class="top-seller-image"
                        src="<?= e($leastSeller['image_path']) ?>"
                        alt="<?= e($leastSeller['shoe_name']) ?>"
                    >
                    <div class="top-seller-details">
                        <p class="top-seller-brand"><?= e($leastSeller['brand_name']) ?></p>
                        <h3><?= e($leastSeller['shoe_name']) ?></h3>
                        <p class="units-sold">
                            <strong><?= number_format((int)$leastSeller['units_sold']) ?></strong>
                            <?= (int)$leastSeller['units_sold'] === 1 ? 'unit' : 'units' ?> ordered
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <p class="no-sales">No shoe sales have been recorded yet.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>