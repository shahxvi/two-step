<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /two-step/auth/login.php");
    exit();
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = account_title_case($_POST['fullname'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = account_title_case($_POST['address'] ?? '');

    $stmt_update = $conn->prepare("UPDATE `user` SET fullname = ?, phone = ?, address = ? WHERE user_id = ?");
    if ($stmt_update) {
        $stmt_update->bind_param("sssi", $fullname, $phone, $address, $user_id);
        if ($stmt_update->execute()) {
            $message = "Account details saved.";
        } else {
            $message = "Unable to save account details.";
        }
        $stmt_update->close();
    }
}

$stmt_user = $conn->prepare("SELECT username, fullname, phone, address FROM `user` WHERE user_id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

$orders = [];
$sql_orders = "SELECT co.customer_order_id, co.user_id, co.order_date_time, order_status.status AS status_label,
                      s.shoe_name, sv.image_path,
                      sv.shoe_price, sv.size_id, sv.color_id,
                      sz.size_cm, sz.size_us, sz.size_uk, sz.size_eu,
                      cl.color_name,
                      od.order_details_id, od.quantity
               FROM `customer_order` co
               JOIN `status` order_status ON co.status_id = order_status.status_id
               JOIN `order_details` od ON co.customer_order_id = od.customer_order_id
               JOIN `shoe_variant` sv ON od.shoe_variant_id = sv.shoe_variant_id
               JOIN `shoe` s ON sv.shoe_id = s.shoe_id
               LEFT JOIN `size` sz ON sv.size_id = sz.size_id
               LEFT JOIN `color` cl ON sv.color_id = cl.color_id
               WHERE co.user_id = ?
               ORDER BY co.order_date_time DESC, od.order_details_id ASC";

$stmt_orders = $conn->prepare($sql_orders);
if ($stmt_orders) {
    $stmt_orders->bind_param("i", $user_id);
    $stmt_orders->execute();
    $res_orders = $stmt_orders->get_result();

    while ($row = $res_orders->fetch_assoc()) {
        $oid = (int) $row['customer_order_id'];
        $lineTotal = (float) $row['shoe_price'] * (int) $row['quantity'];

        if (!empty($row['size_uk'])) {
            $sizeText = 'UK ' . $row['size_uk'];
        } elseif (!empty($row['size_eu'])) {
            $sizeText = 'EU ' . $row['size_eu'];
        } elseif (!empty($row['size_us'])) {
            $sizeText = 'US ' . $row['size_us'];
        } elseif (!empty($row['size_cm'])) {
            $sizeText = $row['size_cm'] . ' cm';
        } else {
            $sizeText = 'Size #' . (int) $row['size_id'];
        }

        $colorText = !empty($row['color_name'])
            ? $row['color_name']
            : ('Color #' . (int) $row['color_id']);

        if (!isset($orders[$oid])) {
            $orders[$oid] = [
                'order_id'     => $oid,
                'order_date'   => $row['order_date_time'],
                'total_amount' => 0.0,
                'status'       => $row['status_label'],
                'items'        => []
            ];
        }

        $orders[$oid]['total_amount'] += $lineTotal;
        $orders[$oid]['items'][] = [
            'shoe_name'  => $row['shoe_name'],
            'image_path' => $row['image_path'],
            'size_label' => $sizeText,
            'color_name' => $colorText,
            'price'      => $row['shoe_price'],
            'quantity'   => $row['quantity']
        ];
    }
    $stmt_orders->close();
}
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
    <link rel="stylesheet" href="customer/account.css">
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

    <main class="account-page">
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

            <form method="POST" class="account-form">
                <label for="fullname">Full Name</label>
                <input id="fullname" type="text" name="fullname" value="<?= htmlspecialchars(account_title_case($user['fullname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <label for="phone">Phone Number</label>
                <input id="phone" type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <label for="address">Address</label>
                <textarea id="address" name="address" rows="4"><?= htmlspecialchars(account_title_case($user['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>

                <button type="submit" class="save-button">Save Changes</button>
            </form>
        </section>

        <section class="account-card orders-card" aria-labelledby="orders-title">
            <div class="account-heading orders-heading">
                <div>
                    <p class="eyebrow">Your purchases</p>
                    <h1 id="orders-title">Past Orders</h1>
                </div>
                <?php if (!empty($orders)): ?>
                    <span class="order-count"><?= count($orders) ?> <?= count($orders) === 1 ? 'order' : 'orders' ?></span>
                <?php endif; ?>
            </div>

            <?php if (empty($orders)): ?>
                <div class="empty-orders">
                    <p>You haven't placed any orders yet.</p>
                    <a class="browse-button" href="customer/browse.php">Browse Sneakers</a>
                </div>
            <?php else: ?>
                <div class="order-list">
                    <?php foreach ($orders as $order): ?>
                        <details class="order-accordion">
                            <summary class="order-header">
                                <div class="order-info">
                                    <strong>Order #<?= htmlspecialchars((string)$order['order_id'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="order-date">
                                        <?= date('d M Y, h:i A', strtotime($order['order_date'])) ?>
                                    </span>
                                </div>
                                <div class="order-meta">
                                    <span class="status-badge"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong>RM <?= number_format((float)$order['total_amount'], 2) ?></strong>
                                    <span class="chevron">▼</span>
                                </div>
                            </summary>

                            <div class="order-body">
                                <table class="order-items-table">
                                    <thead>
                                        <tr>
                                            <th>Sneaker</th>
                                            <th>Variant</th>
                                            <th>Qty</th>
                                            <th class="subtotal-heading">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="shoe-cell">
                                                        <?php if (!empty($item['image_path'])): ?>
                                                            <img src="<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                                                 alt="<?= htmlspecialchars($item['shoe_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                                 class="shoe-thumb">
                                                        <?php endif; ?>
                                                        <span><?= htmlspecialchars($item['shoe_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars((string)$item['size_label'], ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string)$item['color_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= (int)$item['quantity'] ?></td>
                                                <td class="subtotal-cell">
                                                    RM <?= number_format((float)$item['price'] * (int)$item['quantity'], 2) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
