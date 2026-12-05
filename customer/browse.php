<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/authorization.php';
require_role(3);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/order_notifications.php';

if (!isset($_SESSION['search_csrf_token'])) {
    $_SESSION['search_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $submittedToken = $_POST['csrf_token'] ?? '';
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['search_csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        echo json_encode(['error' => 'Your session expired. Refresh the page and try again.']);
        exit;
    }

    $searchTerm = $_POST['search'] ?? '';
    if (!is_string($searchTerm) || trim($searchTerm) === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Enter a search term before searching.']);
        exit;
    }

    $searchTerm = trim($searchTerm);
    try {
        $searchStmt = $conn->prepare('INSERT INTO `search` (user_id, `search`) VALUES (?, ?)');
        $userId = (int) $_SESSION['user_id'];
        $searchStmt->bind_param('is', $userId, $searchTerm);
        $searchStmt->execute();
        $searchStmt->close();
    } catch (mysqli_sql_exception $exception) {
        error_log('Unable to record customer search: ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Unable to record your search. Please try again.']);
        exit;
    }

    echo json_encode(['success' => true]);
    exit;
}

$unread_order_notifs = 0;
if (isset($_SESSION['user_id'])) {
    $uid_nav = (int) $_SESSION['user_id'];
    $unread_order_notifs = get_unread_order_notification_count($conn, $uid_nav);
}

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
    <link rel="stylesheet" href="customer/orders_notif.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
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
    <main>
        <form id="browse-search-form" class="browse-search">
            <label class="visually-hidden" for="shoe-search">Search by brand, model, color, or size</label>
            <input
                id="shoe-search"
                name="search"
                class="browse-search-input"
                type="search"
                placeholder="Search brand, model, color, or size..."
                aria-controls="shoe-grid"
            >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['search_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button class="browse-search-button" type="submit">Search</button>
            <p id="browse-search-status" class="browse-search-status" role="status" aria-live="polite"></p>
        </form>

        <p id="browse-no-results" class="browse-no-results" role="status" hidden>No shoes match your search.</p>
        <div id="shoe-grid" class="shoe-grid">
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
    <script src="customer/browse.js?v=2" defer></script>
</body>
</html>