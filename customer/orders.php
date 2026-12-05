<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/authorization.php';
require_role(3);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/order_notifications.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$user_id = (int) $_SESSION['user_id'];
$message = "";
$error_message = "";
$order_status_labels = [];
$order_status_ids = [];
$has_cancel_notification_columns = order_has_cancel_notification_columns($conn);
$cancelled_by_staff_column = $has_cancel_notification_columns
    ? 'co.cancelled_by_staff'
    : '0 AS cancelled_by_staff';
$staff_cancel_notified_column = $has_cancel_notification_columns
    ? 'co.staff_cancel_notified'
    : '1 AS staff_cancel_notified';

$status_result = $conn->query("SELECT status_id, status FROM `status`");
if (!$status_result) {
    throw new RuntimeException("Unable to load order statuses.");
}
while ($status_row = $status_result->fetch_assoc()) {
    $status_id = (int) $status_row['status_id'];
    $status_label = (string) $status_row['status'];
    $order_status_labels[$status_id] = $status_label;
    if (in_array($status_label, ['Pending', 'Completed', 'Cancelled', 'Canceled'], true)) {
        $order_status_ids[$status_label] = $status_id;
    }
}
$pending_status_id = $order_status_ids['Pending'] ?? null;
$completed_status_id = $order_status_ids['Completed'] ?? null;
$cancelled_status_id = $order_status_ids['Cancelled'] ?? ($order_status_ids['Canceled'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        $error_message = "Invalid request token.";
    } elseif ($action === 'ack_staff_cancel') {
        if (!$has_cancel_notification_columns) {
            $error_message = "Cancellation notifications are unavailable for this database.";
        } else {
            $ack_order_id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            if ($ack_order_id && $ack_order_id > 0) {
                $stmt_ack = $conn->prepare(
                    "UPDATE `customer_order`
                     SET staff_cancel_notified = 1
                     WHERE customer_order_id = ? AND user_id = ?"
                );
                if ($stmt_ack) {
                    $stmt_ack->bind_param("ii", $ack_order_id, $user_id);
                    $stmt_ack->execute();
                    $stmt_ack->close();
                }
            }
            header("Location: /two-step/customer/orders.php");
            exit();
        }
    } elseif ($action === 'ack_staff_approval') {
        $ack_order_id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($ack_order_id && $ack_order_id > 0) {
            $stmt_ack = $conn->prepare(
                "UPDATE `customer_order`
                 SET staff_approved_notified = 1
                 WHERE customer_order_id = ? AND user_id = ?"
            );
            if ($stmt_ack) {
                $stmt_ack->bind_param("ii", $ack_order_id, $user_id);
                $stmt_ack->execute();
                $stmt_ack->close();
            }
        }
        header("Location: /two-step/customer/orders.php");
        exit();
    } elseif ($action === 'cancel_order') {
        $order_id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$order_id || $order_id <= 0) {
            $error_message = "Invalid order selected.";
        } else {
            $conn->begin_transaction();
            try {
                $stmt_order = $conn->prepare(
                    "SELECT co.customer_order_id, co.status_id
                     FROM `customer_order` co
                     WHERE co.customer_order_id = ? AND co.user_id = ?
                     FOR UPDATE"
                );
                if (!$stmt_order) {
                    throw new RuntimeException("Failed to prepare order check.");
                }
                $stmt_order->bind_param("ii", $order_id, $user_id);
                $stmt_order->execute();
                $order_row = $stmt_order->get_result()->fetch_assoc();
                $stmt_order->close();

                if (
                    !$order_row
                    || $pending_status_id === null
                    || $cancelled_status_id === null
                    || (int) $order_row['status_id'] !== $pending_status_id
                ) {
                    throw new RuntimeException("Order cannot be cancelled.");
                }

                $stmt_items = $conn->prepare(
                    "SELECT shoe_variant_id, quantity
                     FROM `order_details`
                     WHERE customer_order_id = ?"
                );
                if (!$stmt_items) {
                    throw new RuntimeException("Failed to prepare order items.");
                }
                $stmt_items->bind_param("i", $order_id);
                $stmt_items->execute();
                $order_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt_items->close();

                $stmt_restore = $conn->prepare(
                    "UPDATE `shoe_variant`
                     SET quantity = quantity + ?,
                         status_id = CASE WHEN status_id = 2 THEN 1 ELSE status_id END
                     WHERE shoe_variant_id = ?"
                );
                if (!$stmt_restore) {
                    throw new RuntimeException("Failed to prepare stock restore.");
                }
                foreach ($order_items as $item) {
                    $quantity = (int) $item['quantity'];
                    $variant_id = (int) $item['shoe_variant_id'];
                    $stmt_restore->bind_param("ii", $quantity, $variant_id);
                    $stmt_restore->execute();
                }
                $stmt_restore->close();

                $stmt_cancel = $conn->prepare(
                    "UPDATE `customer_order`
                     SET status_id = ?
                     WHERE customer_order_id = ? AND user_id = ? AND status_id = ?"
                );
                if (!$stmt_cancel) {
                    throw new RuntimeException("Failed to prepare order cancellation.");
                }
                $stmt_cancel->bind_param("iiii", $cancelled_status_id, $order_id, $user_id, $pending_status_id);
                $stmt_cancel->execute();
                if ($stmt_cancel->affected_rows !== 1) {
                    throw new RuntimeException("Order status changed before cancellation.");
                }
                $stmt_cancel->close();

                $conn->commit();
                $message = "Order has been cancelled and stock has been restored.";
            } catch (Throwable $e) {
                $conn->rollback();
                $error_message = "Unable to cancel this order.";
            }
        }
    }
}

$orders = [];
$sql_orders = "SELECT co.customer_order_id, co.user_id, co.order_date_time, co.status_id,
                      $cancelled_by_staff_column, $staff_cancel_notified_column,
                      co.staff_approved_notified,
                      order_status.status AS status_label,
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
        $status_id = (int) $row['status_id'];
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
            $is_cancelled = $cancelled_status_id !== null && $status_id === $cancelled_status_id;
            $is_completed = $completed_status_id !== null && $status_id === $completed_status_id;
            $is_pending = $pending_status_id !== null && $status_id === $pending_status_id;

            $orders[$oid] = [
                'order_id'              => $oid,
                'order_date'            => $row['order_date_time'],
                'total_amount'          => 0.0,
                'status'                => $order_status_labels[$status_id] ?? $row['status_label'],
                'status_id'             => $status_id,
                'is_pending'            => $is_pending,
                'is_completed'          => $is_completed,
                'is_cancelled'          => $is_cancelled,
                'cancelled_by_staff'    => (int) ($row['cancelled_by_staff'] ?? 0),
                'staff_cancel_notified' => (int) ($row['staff_cancel_notified'] ?? 1),
                'staff_approved_notified' => (int) ($row['staff_approved_notified'] ?? 1),
                'items'                 => []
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

$total_user_orders = count($orders);
$order_number_offset = 0;
$unread_order_notifications = [];

foreach ($orders as $oid => &$order_entry) {
    $customer_order_num = $total_user_orders - $order_number_offset;
    $order_entry['customer_order_num'] = $customer_order_num;
    $order_number_offset++;

    if ($order_entry['cancelled_by_staff'] === 1 && $order_entry['staff_cancel_notified'] === 0) {
        $unread_order_notifications[] = [
            'order_id'           => (int) $order_entry['order_id'],
            'customer_order_num' => (int) $customer_order_num,
            'order_date'         => $order_entry['order_date'],
            'type'               => 'cancelled',
        ];
    } elseif ($order_entry['is_completed'] && $order_entry['staff_approved_notified'] === 0) {
        $unread_order_notifications[] = [
            'order_id'           => (int) $order_entry['order_id'],
            'customer_order_num' => (int) $customer_order_num,
            'order_date'         => $order_entry['order_date'],
            'type'               => 'approved',
        ];
    }
}
unset($order_entry);

$unread_notif_count = count($unread_order_notifications);
$active_popup_notice = $unread_order_notifications[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2 Step Sneakers - Past Orders</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png"/>
    <link rel="stylesheet" href="customer/browse.css">
    <link rel="stylesheet" href="site-nav.css">
    <link rel="stylesheet" href="customer/account.css?v=2">
    <link rel="stylesheet" href="customer/orders.css?v=2">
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
                <?php if ($unread_notif_count > 0): ?>
                    <span class="nav-notif-badge" aria-label="<?= $unread_notif_count ?> unread notifications"><?= $unread_notif_count ?></span>
                <?php endif; ?>
            </a> |
            <a href="customer/browse.php"><strong>Browse</strong></a> |
            <a href="customer/cart/cart.php"><strong>Cart</strong></a> |
            <a href="auth/logout.php"><strong>Logout</strong></a>
        </nav>
    </header>

    <main class="orders-stack">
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

        <!-- ================= PAST ORDERS ================= -->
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
                                    <strong>Order #<?= htmlspecialchars((string)$order['customer_order_num'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="order-date">
                                        <?= date('d M Y, h:i A', strtotime($order['order_date'])) ?>
                                    </span>
                                </div>
                                <div class="order-meta">
                                    <span class="status-badge status-<?= htmlspecialchars((string) preg_replace('/[^a-z0-9_-]+/', '-', strtolower($order['status'])), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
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

                                <?php if (!$order['is_cancelled'] && !$order['is_completed'] && $order['is_pending'] && $cancelled_status_id !== null): ?>
                                    <div class="order-actions">
                                        <form method="POST" onsubmit="return confirm('Are you sure you want to cancel Order #<?= (int) $order['customer_order_num'] ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="cancel_order">
                                            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                                            <button type="submit" class="cancel-order-button">Cancel Order</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($active_popup_notice !== null): ?>
            <div id="order-notification-popup" class="order-popup-backdrop" role="dialog" aria-modal="true" aria-labelledby="popup-order-title">
                <div class="order-popup-card">
                    <p class="eyebrow">Order Notification</p>
                    <h2 id="popup-order-title">
                        Order #<?= (int) $active_popup_notice['customer_order_num'] ?>
                        <?= $active_popup_notice['type'] === 'approved' ? 'Approved' : 'Cancelled by Staff' ?>
                    </h2>
                    <p>
                        <?php if ($active_popup_notice['type'] === 'approved'): ?>
                            Staff has approved your order.
                        <?php else: ?>
                            Your order has been cancelled by staff, and the item stock has been restored.
                        <?php endif; ?>
                    </p>
                    <form method="POST" class="order-popup-actions">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="<?= $active_popup_notice['type'] === 'approved' ? 'ack_staff_approval' : 'ack_staff_cancel' ?>">
                        <input type="hidden" name="order_id" value="<?= (int) $active_popup_notice['order_id'] ?>">
                        <button type="submit" class="save-button">Got it</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>