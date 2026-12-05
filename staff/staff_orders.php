<?php
session_start();
require_once __DIR__ . '/../config/authorization.php';
require_role(2);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/order_notifications.php';

$has_cancel_notification_columns = order_has_cancel_notification_columns($conn);

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)$_POST['order_id'];

    if ($_POST['action'] === 'complete_order') {
        $stmt = $conn->prepare(
            "UPDATE customer_order
             SET status_id = (SELECT status_id FROM status WHERE status = 'Completed'),
                 staff_approved_notified = 0
             WHERE customer_order_id = ?
               AND status_id = (SELECT status_id FROM status WHERE status = 'Pending')"
        );
        $stmt->bind_param("i", $orderId);
        $stmt->execute();

        header("Location: /two-step/staff/staff_orders.php");
        exit;
    }

    if ($_POST['action'] === 'cancel_order') {
        $conn->begin_transaction();
        try {
            $stmtCheck = $conn->prepare(
                "SELECT co.customer_order_id
                 FROM customer_order co
                 JOIN status s ON co.status_id = s.status_id
                 WHERE co.customer_order_id = ? AND s.status = 'Pending'
                 FOR UPDATE"
            );
            $stmtCheck->bind_param("i", $orderId);
            $stmtCheck->execute();
            $pendingOrder = $stmtCheck->get_result()->fetch_assoc();
            $stmtCheck->close();

            if (!$pendingOrder) {
                throw new RuntimeException("Order is not pending.");
            }

            $stmtItems = $conn->prepare(
                "SELECT shoe_variant_id, quantity
                 FROM order_details
                 WHERE customer_order_id = ?"
            );
            $stmtItems->bind_param("i", $orderId);
            $stmtItems->execute();
            $itemsToRestore = $stmtItems->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItems->close();

            $stmtRestore = $conn->prepare(
                "UPDATE shoe_variant
                 SET quantity = quantity + ?,
                     status_id = CASE WHEN status_id = 2 THEN 1 ELSE status_id END
                 WHERE shoe_variant_id = ?"
            );
            foreach ($itemsToRestore as $item) {
                $qty = (int)$item['quantity'];
                $vid = (int)$item['shoe_variant_id'];
                $stmtRestore->bind_param("ii", $qty, $vid);
                $stmtRestore->execute();
            }
            $stmtRestore->close();

            $cancelNotificationAssignments = $has_cancel_notification_columns
                ? ",
                     cancelled_by_staff = 1,
                     staff_cancel_notified = 0"
                : "";
            $stmtCancel = $conn->prepare(
                "UPDATE customer_order
                 SET status_id = (SELECT status_id FROM status WHERE status = 'Cancelled')
                     $cancelNotificationAssignments
                 WHERE customer_order_id = ?
                   AND status_id = (SELECT status_id FROM status WHERE status = 'Pending')"
            );
            $stmtCancel->bind_param("i", $orderId);
            $stmtCancel->execute();
            if ($stmtCancel->affected_rows !== 1) {
                throw new RuntimeException("Failed to cancel order.");
            }
            $stmtCancel->close();

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
        }

        header("Location: /two-step/staff/staff_orders.php");
        exit;
    }
}

/* Fetch orders by status: 'Pending' or 'Completed' */
function fetch_orders($conn, array $statuses, $limit) {
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $stmt = $conn->prepare(
        "SELECT
            co.customer_order_id,
            order_status.status AS order_status,
            COALESCE(NULLIF(u.fullname, ''), u.username) AS customer_name,
            u.username AS customer_username,
            u.phone AS customer_phone,
            u.address AS customer_address,
            COALESCE(GROUP_CONCAT(DISTINCT s.shoe_name SEPARATOR ', '), '-') AS items_ordered,
            COALESCE(SUM(sv.shoe_price * od.quantity), 0) AS total_price,
            COALESCE(SUM(od.quantity), 0) AS total_quantity,
            co.order_date_time
        FROM customer_order co
        JOIN status order_status ON co.status_id = order_status.status_id
        JOIN user u ON co.user_id = u.user_id
        LEFT JOIN order_details od ON co.customer_order_id = od.customer_order_id
        LEFT JOIN shoe_variant sv ON od.shoe_variant_id = sv.shoe_variant_id
        LEFT JOIN shoe s ON sv.shoe_id = s.shoe_id
        WHERE order_status.status IN ($placeholders)
        GROUP BY co.customer_order_id, order_status.status, co.order_date_time,
                 u.fullname, u.username, u.phone, u.address
        ORDER BY co.order_date_time DESC
        LIMIT ?"
    );
    $types = str_repeat('s', count($statuses)) . 'i';
    $params = array_merge($statuses, [$limit]);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}
/* Fetch the items of one order */
function fetch_order_items($conn, $oid) {
    $stmt = $conn->prepare("SELECT od.shoe_variant_id, s.shoe_name, sv.image_path,
                                   b.brand_name, sv.shoe_price, sz.size_uk,
                                   cl.color_name, od.quantity
                            FROM order_details od
                            JOIN shoe_variant sv ON od.shoe_variant_id = sv.shoe_variant_id
                            JOIN shoe s ON sv.shoe_id = s.shoe_id
                            LEFT JOIN brand b ON s.brand_id = b.brand_id
                            LEFT JOIN size sz ON sv.size_id = sz.size_id
                            LEFT JOIN color cl ON sv.color_id = cl.color_id
                            WHERE od.customer_order_id = ?");
    $stmt->bind_param("i", $oid);
    $stmt->execute();
    $items = $stmt->get_result();

    $orderItems = [];
    $orderTotal = 0.0;
    $orderQuantity = 0;
    while ($item = $items->fetch_assoc()) {
        $item['line_total'] = (float)$item['shoe_price'] * (int)$item['quantity'];

        $orderTotal += $item['line_total'];
        $orderQuantity += (int)$item['quantity'];

        $orderItems[] = $item;
    }

    return [$orderItems, $orderTotal, $orderQuantity];
}

$orders     = fetch_orders($conn, ['Pending'], 5);
$pastOrders = fetch_orders($conn, ['Completed', 'Cancelled'], 50); // raise the limit to show more history
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>2 Step Sneakers: Staff Orders</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="staff/staff_orders.css?v=2">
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
        <div class="panel orders-panel">
            <div class="orders-heading">
                <h2>Orders</h2>
                <div class="orders-toolbar">
                    <label class="visually-hidden" for="orders-search">Search orders by order ID, customer, or item</label>
                    <input
                        id="orders-search"
                        class="orders-search"
                        type="search"
                        placeholder="Search order ID, customer, or item..."
                        aria-controls="order-groups"
                    >
                    <p id="orders-search-status" class="orders-search-status" role="status" aria-live="polite"></p>
                </div>
            </div>
            <div id="order-groups" class="order-groups">
                <?php if ($orders): ?>
                    <?php foreach ($orders as $row): ?>
                        <?php
                        $oid = (int)$row['customer_order_id'];
                        $orderCode = '#ORD' . str_pad((string)$oid, 3, '0', STR_PAD_LEFT);
                        [$orderItems, $orderTotal, $orderQuantity] = fetch_order_items($conn, $oid);
                        ?>
                        <details
                            class="order-group"
                            data-search="<?= e($orderCode . ' ' . $row['customer_name'] . ' ' . $row['customer_username'] . ' ' . $row['items_ordered'] . ' ' . $row['customer_phone'] . ' ' . $row['customer_address']) ?>"
                            <?= isset($_GET['open']) && (int)$_GET['open'] === $oid ? 'open' : '' ?>
                        >
                            <summary class="order-group-summary">
                                <span class="order-summary-info">
                                    <span class="order-reference"><?= e($orderCode) ?></span>
                                    <strong class="order-customer"><?= e($row['customer_name']) ?></strong>
                                    <span class="order-items-preview"><?= e($row['items_ordered']) ?></span>
                                    <span class="order-date-preview">Placed <?= date("d M Y, h:i A", strtotime($row['order_date_time'])) ?></span>
                                </span>
                                <span class="order-summary-stats">
                                    <span class="order-total">RM<?= number_format((float)$row['total_price'], 2) ?></span>
                                    <span class="order-quantity"><?= (int)$row['total_quantity'] ?> <?= (int)$row['total_quantity'] === 1 ? 'item' : 'items' ?></span>
                                </span>
                                <span class="order-chevron" aria-hidden="true">▼</span>
                            </summary>

                            <div class="order-content">
                                <section class="customer-details" aria-labelledby="customer-details-<?= $oid ?>">
                                    <h3 id="customer-details-<?= $oid ?>">Customer Details</h3>
                                    <dl>
                                        <div>
                                            <dt>Full name</dt>
                                            <dd><?= e($row['customer_name']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Username</dt>
                                            <dd><?= e($row['customer_username']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Phone</dt>
                                            <dd><?= e($row['customer_phone'] ?: 'Not provided') ?></dd>
                                        </div>
                                        <div>
                                            <dt>Delivery address</dt>
                                            <dd><?= nl2br(e($row['customer_address'] ?: 'Not provided')) ?></dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="order-items-detail" aria-labelledby="order-items-<?= $oid ?>">
                                    <h3 id="order-items-<?= $oid ?>">Order Items</h3>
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
                                            <?php if ($orderItems): ?>
                                                <?php foreach ($orderItems as $item): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="order-shoe">
                                                                <img src="<?= e($item['image_path']) ?>" alt="" class="order-shoe-image">
                                                                <span>
                                                                    <?php if (!empty($item['brand_name'])): ?>
                                                                        <small><?= e($item['brand_name']) ?></small>
                                                                    <?php endif; ?>
                                                                    <?= e($item['shoe_name']) ?>
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td>UK <?= e($item['size_uk'] ?? 'N/A') ?> · <?= e($item['color_name'] ?? 'N/A') ?></td>
                                                        <td><?= number_format((float)$item['shoe_price'], 2) ?></td>
                                                        <td><?= (int)$item['quantity'] ?></td>
                                                        <td><?= number_format($item['line_total'], 2) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr><td colspan="5" class="no-order">No items in this order.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                        <?php if ($orderItems): ?>
                                            <tfoot>
                                                <tr>
                                                    <td class="total-label"><strong>Order total</strong></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td class="total-quantity"><strong><?= $orderQuantity ?></strong></td>
                                                    <td class="total-amount"><strong>RM<?= number_format($orderTotal, 2) ?></strong></td>
                                                </tr>
                                            </tfoot>
                                        <?php endif; ?>
                                    </table>
                                    </div>
                                </section>

                                <div class="order-actions">
                                    <form class="complete-order-form" action="staff/staff_orders.php" method="POST"
                                        data-confirm="Mark this order as completed?">
                                        <input type="hidden" name="action" value="complete_order">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="complete-btn">Mark as completed</button>
                                    </form>

                                    <form class="cancel-order-form" action="staff/staff_orders.php" method="POST"
                                        data-confirm="Cancel this order? It will be moved to Past Orders.">
                                        <input type="hidden" name="action" value="cancel_order">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="remove-btn">Cancel order</button>
                                    </form>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-orders">No orders yet.</p>
                <?php endif; ?>
            </div>
            <p id="orders-no-results" class="orders-no-results" hidden>No orders match your search.</p>
        </div>


        <div class="panel orders-panel" style="margin-top: 20px;">
            <div class="orders-heading">
                <h2>Past Orders</h2>
            </div>
            <div id="past-order-groups" class="order-groups">
                <?php if ($pastOrders): ?>
                    <?php foreach ($pastOrders as $row): ?>
                        <?php
                        $oid = (int)$row['customer_order_id'];
                        $orderCode = '#ORD' . str_pad((string)$oid, 3, '0', STR_PAD_LEFT);
                        [$orderItems, $orderTotal, $orderQuantity] = fetch_order_items($conn, $oid);
                        ?>
                        <details class="order-group">
                            <summary class="order-group-summary">
                                <span class="order-summary-info">
                                    <span class="order-reference"><?= e($orderCode) ?></span>
                                    <strong class="order-customer"><?= e($row['customer_name']) ?></strong>
                                    <span class="order-items-preview"><?= e($row['items_ordered']) ?></span>
                                    <span class="order-date-preview">Placed <?= date("d M Y, h:i A", strtotime($row['order_date_time'])) ?></span>
                                    <span class="order-status-badge status-<?= strtolower(e($row['order_status'])) ?>"><?= e($row['order_status']) ?></span>
                                </span>
                                <span class="order-summary-stats">
                                    <span class="order-total">RM<?= number_format((float)$row['total_price'], 2) ?></span>
                                    <span class="order-quantity"><?= (int)$row['total_quantity'] ?> <?= (int)$row['total_quantity'] === 1 ? 'item' : 'items' ?></span>
                                </span>
                                <span class="order-chevron" aria-hidden="true">▼</span>
                            </summary>

                            <div class="order-content">
                                <section class="customer-details" aria-labelledby="past-customer-details-<?= $oid ?>">
                                    <h3 id="past-customer-details-<?= $oid ?>">Customer Details</h3>
                                    <dl>
                                        <div>
                                            <dt>Full name</dt>
                                            <dd><?= e($row['customer_name']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Username</dt>
                                            <dd><?= e($row['customer_username']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Phone</dt>
                                            <dd><?= e($row['customer_phone'] ?: 'Not provided') ?></dd>
                                        </div>
                                        <div>
                                            <dt>Delivery address</dt>
                                            <dd><?= nl2br(e($row['customer_address'] ?: 'Not provided')) ?></dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="order-items-detail" aria-labelledby="past-order-items-<?= $oid ?>">
                                    <h3 id="past-order-items-<?= $oid ?>">Order Items</h3>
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
                                                <?php if ($orderItems): ?>
                                                    <?php foreach ($orderItems as $item): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="order-shoe">
                                                                    <img src="<?= e($item['image_path']) ?>" alt="" class="order-shoe-image">
                                                                    <span>
                                                                        <?php if (!empty($item['brand_name'])): ?>
                                                                            <small><?= e($item['brand_name']) ?></small>
                                                                        <?php endif; ?>
                                                                        <?= e($item['shoe_name']) ?>
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td>UK <?= e($item['size_uk'] ?? 'N/A') ?> · <?= e($item['color_name'] ?? 'N/A') ?></td>
                                                            <td><?= number_format((float)$item['shoe_price'], 2) ?></td>
                                                            <td><?= (int)$item['quantity'] ?></td>
                                                            <td><?= number_format($item['line_total'], 2) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr><td colspan="5" class="no-order">No items in this order.</td></tr>
                                                <?php endif; ?>
                                            </tbody>
                                            <?php if ($orderItems): ?>
                                                <tfoot>
                                                    <tr>
                                                        <td class="total-label"><strong>Order total</strong></td>
                                                        <td></td>
                                                        <td></td>
                                                        <td class="total-quantity"><strong><?= $orderQuantity ?></strong></td>
                                                        <td class="total-amount"><strong>RM<?= number_format($orderTotal, 2) ?></strong></td>
                                                    </tr>
                                                </tfoot>
                                            <?php endif; ?>
                                        </table>
                                    </div>
                                </section>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-orders">No completed orders yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="site-confirm.js" defer></script>
    <script src="staff/staff_orders.js" defer></script>
</body>
</html>