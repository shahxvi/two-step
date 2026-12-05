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
    $order_entry['total_quantity'] = array_sum(array_map(
        static fn (array $item): int => (int) $item['quantity'],
        $order_entry['items']
    ));
    $order_entry['items_preview'] = implode(', ', array_unique(array_map(
        static fn (array $item): string => $item['shoe_name'],
        $order_entry['items']
    )));
    $order_entry['search_text'] = implode(' ', array_merge(
        ['Order ' . $customer_order_num, $order_entry['status'], $order_entry['items_preview']],
        array_map(
            static fn (array $item): string => $item['size_label'] . ' ' . $item['color_name'],
            $order_entry['items']
        )
    ));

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
$current_orders = array_filter($orders, static fn (array $order): bool => $order['is_pending']);
$past_orders = array_filter($orders, static fn (array $order): bool => !$order['is_pending']);
$order_sections = [
    ['title' => 'Current Orders', 'orders' => $current_orders, 'empty_message' => 'No current orders.'],
    ['title' => 'Past Orders', 'orders' => $past_orders, 'empty_message' => 'No past orders yet.'],
];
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
    <link rel="stylesheet" href="staff/staff_orders.css?v=2">
    <link rel="stylesheet" href="customer/orders.css?v=4">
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

        <div id="order-groups">
            <?php foreach ($order_sections as $section_index => $section): ?>
                <section class="panel orders-panel">
                    <div class="orders-heading">
                        <h2><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if ($section_index === 0): ?>
                            <div class="orders-toolbar">
                                <label class="visually-hidden" for="orders-search">Search orders by number, status, shoe, size, or color</label>
                                <input
                                    id="orders-search"
                                    class="orders-search"
                                    type="search"
                                    placeholder="Search order number, shoe, size, or color..."
                                    aria-controls="order-groups"
                                >
                                <p id="orders-search-status" class="orders-search-status" role="status" aria-live="polite"></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="order-groups">
                        <?php if ($section['orders']): ?>
                            <?php foreach ($section['orders'] as $order): ?>
                                <?php
                                $statusClass = preg_replace('/[^a-z0-9_-]+/', '-', strtolower($order['status']));
                                $confirmMessage = 'Cancel Order #' . (int) $order['customer_order_num'] . '?';
                                ?>
                                <details
                                    class="order-group"
                                    data-search="<?= htmlspecialchars($order['search_text'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <summary class="order-group-summary">
                                        <span class="order-summary-info">
                                            <span class="order-reference">Order #<?= (int) $order['customer_order_num'] ?></span>
                                            <strong class="order-customer"><?= htmlspecialchars($order['items_preview'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="order-items-preview"><?= count($order['items']) ?> <?= count($order['items']) === 1 ? 'line item' : 'line items' ?></span>
                                            <span class="order-date-preview">Placed <?= date('d M Y, h:i A', strtotime($order['order_date'])) ?></span>
                                            <span class="order-status-badge status-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                        <span class="order-summary-stats">
                                            <span class="order-total">RM<?= number_format((float) $order['total_amount'], 2) ?></span>
                                            <span class="order-quantity"><?= (int) $order['total_quantity'] ?> <?= (int) $order['total_quantity'] === 1 ? 'item' : 'items' ?></span>
                                        </span>
                                        <span class="order-chevron" aria-hidden="true">▼</span>
                                    </summary>

                                    <div class="order-content">
                                        <section class="order-items-detail" aria-labelledby="order-items-<?= (int) $order['order_id'] ?>">
                                            <h3 id="order-items-<?= (int) $order['order_id'] ?>">Order Items</h3>
                                            <div class="order-items-scroll">
                                                <table class="order-details-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Shoe</th>
                                                            <th>Variant</th>
                                                            <th>Price (RM)</th>
                                                            <th>Qty</th>
                                                            <th>Subtotal (RM)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($order['items'] as $item): ?>
                                                            <tr>
                                                                <td>
                                                                    <div class="order-shoe">
                                                                        <img src="<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="order-shoe-image">
                                                                        <span><?= htmlspecialchars($item['shoe_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                                    </div>
                                                                </td>
                                                                <td><?= htmlspecialchars((string) $item['size_label'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $item['color_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                                <td><?= number_format((float) $item['price'], 2) ?></td>
                                                                <td><?= (int) $item['quantity'] ?></td>
                                                                <td><?= number_format((float) $item['price'] * (int) $item['quantity'], 2) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td class="total-label"><strong>Order total</strong></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td class="total-quantity"><strong><?= (int) $order['total_quantity'] ?></strong></td>
                                                            <td class="total-amount"><strong>RM<?= number_format((float) $order['total_amount'], 2) ?></strong></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </section>

                                        <?php if ($order['is_pending'] && $cancelled_status_id !== null): ?>
                                            <div class="order-actions customer-order-actions">
                                                <form method="POST" data-confirm="<?= htmlspecialchars($confirmMessage, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="action" value="cancel_order">
                                                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                                                    <button type="submit" class="remove-btn">Cancel order</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-orders"><?= htmlspecialchars($section['empty_message'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
        <p id="orders-no-results" class="orders-no-results" hidden>No orders match your search.</p>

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
    <script src="site-confirm.js" defer></script>
    <script src="staff/staff_orders.js" defer></script>
</body>
</html>