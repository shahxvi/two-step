<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/authorization.php';
require_role(3);
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function account_title_case(string $value): string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '';
    }

    return mb_convert_case(mb_strtolower($trimmed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

$user_id = (int) $_SESSION['user_id'];
$message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';

    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        $error_message = "Invalid request token.";
    } else {
        $fullname = account_title_case($_POST['fullname'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = account_title_case($_POST['address'] ?? '');

        $stmt_update = $conn->prepare("UPDATE `user` SET fullname = ?, phone = ?, address = ? WHERE user_id = ?");
        if ($stmt_update) {
            $stmt_update->bind_param("sssi", $fullname, $phone, $address, $user_id);
            if ($stmt_update->execute()) {
                $message = "Account details saved.";
            } else {
                $error_message = "Unable to save account details.";
            }
            $stmt_update->close();
        } else {
            $error_message = "Unable to save account details.";
        }
    }
}

$unread_order_notifs = 0;
$stmt_nav_notif = $conn->prepare(
    "SELECT COUNT(*) AS cnt
     FROM `customer_order` co
     JOIN `status` order_status ON co.status_id = order_status.status_id
     WHERE co.user_id = ?
       AND ((co.cancelled_by_staff = 1 AND co.staff_cancel_notified = 0)
            OR (order_status.status = 'Completed' AND co.staff_approved_notified = 0))"
);
if ($stmt_nav_notif) {
    $stmt_nav_notif->bind_param("i", $user_id);
    $stmt_nav_notif->execute();
    $nav_row = $stmt_nav_notif->get_result()->fetch_assoc();
    $unread_order_notifs = (int) ($nav_row['cnt'] ?? 0);
    $stmt_nav_notif->close();
}

$stmt_user = $conn->prepare("SELECT username, fullname, phone, address FROM `user` WHERE user_id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2 Step Sneakers - Account Details</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png"/>
    <link rel="stylesheet" href="customer/browse.css">
    <link rel="stylesheet" href="site-nav.css">
    <link rel="stylesheet" href="customer/account.css?v=2">
    <link rel="stylesheet" href="customer/orders-notif.css?v=1">
    <style>
        .account-page.single-column {
            display: flex;
            justify-content: center;
        }
        .account-page.single-column .account-details {
            width: 100%;
            max-width: 540px;
        }
    </style>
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

    <main class="account-page single-column">
        <section class="account-card account-details" aria-labelledby="account-title">
            <div class="account-heading">
                <p class="eyebrow">My Account</p>
                <h1 id="account-title">Account Details</h1>
            </div>

            <div class="username-display">
                <span>Username</span>
                <strong><?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

            <?php if (!empty($message)): ?>
                <p class="account-message" role="status">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <p class="account-message account-error" role="alert">
                    <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="account-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save_account">

                <label for="fullname">Full Name</label>
                <input id="fullname" type="text" name="fullname" value="<?= htmlspecialchars(account_title_case($user['fullname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <label for="phone">Phone Number</label>
                <input id="phone" type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <label for="address">Address</label>
                <textarea id="address" name="address" rows="4"><?= htmlspecialchars(account_title_case($user['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

                <button type="submit" class="save-button">Save Changes</button>
            </form>
        </section>
    </main>
</body>
</html>