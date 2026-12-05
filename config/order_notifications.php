<?php
function order_has_cancel_notification_columns(mysqli $conn): bool
{
    $result = $conn->query(
        "SELECT COUNT(*) AS cnt
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'customer_order'
           AND COLUMN_NAME IN ('cancelled_by_staff', 'staff_cancel_notified')"
    );
    if ($result === false) {
        throw new RuntimeException('Unable to check order notification settings.');
    }

    $row = $result->fetch_assoc();
    return (int) ($row['cnt'] ?? 0) === 2;
}

function get_unread_order_notification_count(mysqli $conn, int $userId): int
{
    $notification_conditions = "order_status.status = 'Completed' AND co.staff_approved_notified = 0";
    if (order_has_cancel_notification_columns($conn)) {
        $notification_conditions = "(co.cancelled_by_staff = 1 AND co.staff_cancel_notified = 0)
                OR ($notification_conditions)";
    }

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS cnt
         FROM `customer_order` co
         JOIN `status` order_status ON co.status_id = order_status.status_id
         WHERE co.user_id = ?
           AND ($notification_conditions)"
    );
    if ($stmt === false) {
        throw new RuntimeException('Unable to prepare order notification query.');
    }

    $stmt->bind_param('i', $userId);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Unable to load order notifications.');
    }

    $result = $stmt->get_result();
    if ($result === false) {
        $stmt->close();
        throw new RuntimeException('Unable to load order notifications.');
    }

    $row = $result->fetch_assoc();
    $stmt->close();
    return (int) ($row['cnt'] ?? 0);
}
