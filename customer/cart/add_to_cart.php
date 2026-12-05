<?php
session_start();
require_once __DIR__ . '/../../config/authorization.php';
require_role(3);
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$submittedToken = $_POST['csrf_token'] ?? '';
$expectedToken = $_SESSION['cart_csrf_token'] ?? '';
if (
    !is_string($submittedToken) ||
    !is_string($expectedToken) ||
    $expectedToken === '' ||
    !hash_equals($expectedToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid form token.');
}

$userId = (int)$_SESSION['user_id'];
$shoeVariantId = filter_var($_POST['shoe_variant_id'] ?? null, FILTER_VALIDATE_INT);

if ($shoeVariantId === false || $shoeVariantId === null || $shoeVariantId < 1) {
    http_response_code(400);
    exit('A valid shoe variant is required.');
}

$conn->begin_transaction();
try {
    $variant = $conn->prepare(
        'SELECT shoe_id, quantity, status_id
         FROM shoe_variant
         WHERE shoe_variant_id = ?
         FOR UPDATE'
    );
    $variant->bind_param('i', $shoeVariantId);
    $variant->execute();
    $variantData = $variant->get_result()->fetch_assoc();
    $variant->close();

    if (!$variantData) {
        $conn->rollback();
        http_response_code(404);
        exit('Shoe variant not found.');
    }

    if ((int)$variantData['quantity'] < 1 || (int)$variantData['status_id'] !== 1) {
        $conn->rollback();
        header('Location: /two-step/customer/shoe_detail.php?id=' . (int)$variantData['shoe_id'] . '&error=out_of_stock');
        exit;
    }

    $cart = $conn->prepare(
        'INSERT INTO cart (user_id) VALUES (?)
         ON DUPLICATE KEY UPDATE cart_id = LAST_INSERT_ID(cart_id)'
    );
    $cart->bind_param('i', $userId);
    $cart->execute();
    $cartId = (int)$conn->insert_id;
    $cart->close();

    $check = $conn->prepare(
        'SELECT cart_items_id, quantity FROM cart_items
         WHERE cart_id = ? AND shoe_variant_id = ?
         FOR UPDATE'
    );
    $check->bind_param('ii', $cartId, $shoeVariantId);
    $check->execute();
    $cartItem = $check->get_result()->fetch_assoc();
    $check->close();

    $cartQuantity = (int)($cartItem['quantity'] ?? 0);
    if ($cartQuantity >= (int)$variantData['quantity']) {
        $conn->rollback();
        header('Location: /two-step/customer/cart/cart.php?error=stock_limit');
        exit;
    }

    if ($cartItem) {
        $update = $conn->prepare(
            'UPDATE cart_items SET quantity = quantity + 1 WHERE cart_items_id = ?'
        );
        $update->bind_param('i', $cartItem['cart_items_id']);
        $update->execute();
        $update->close();
    } else {
        $insert = $conn->prepare(
            'INSERT INTO cart_items (cart_id, shoe_variant_id, quantity) VALUES (?, ?, 1)'
        );
        $insert->bind_param('ii', $cartId, $shoeVariantId);
        $insert->execute();
        $insert->close();
    }

    $conn->commit();
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    throw $exception;
}

header("Location: /two-step/customer/cart/cart.php");
exit();
?>