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
$action = $_POST['action'] ?? '';

if ($shoeVariantId === false || $shoeVariantId === null || $shoeVariantId < 1) {
    http_response_code(400);
    exit('A valid shoe variant is required.');
}
if (!is_string($action) || !in_array($action, ['add', 'minus', 'remove'], true)) {
    http_response_code(400);
    exit('Invalid cart action.');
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

    $check = $conn->prepare(
        'SELECT cart_items.cart_items_id, cart_items.quantity
         FROM cart_items
         JOIN cart ON cart_items.cart_id = cart.cart_id
         WHERE cart.user_id = ? AND cart_items.shoe_variant_id = ?
         FOR UPDATE'
    );
    $check->bind_param('ii', $userId, $shoeVariantId);
    $check->execute();
    $cartItem = $check->get_result()->fetch_assoc();
    $check->close();

    if ($action === 'remove') {
        if ($cartItem) {
            $delete = $conn->prepare('DELETE FROM cart_items WHERE cart_items_id = ?');
            $delete->bind_param('i', $cartItem['cart_items_id']);
            $delete->execute();
            $delete->close();
        }
    } elseif (!$variantData || !$cartItem) {
        $conn->rollback();
        header('Location: /two-step/customer/cart/cart.php?error=stock_limit');
        exit;
    } else {
        $cartQuantity = (int)$cartItem['quantity'];

        if (
            $action === 'add' &&
            ((int)$variantData['status_id'] !== 1 ||
                $cartQuantity >= (int)$variantData['quantity'])
        ) {
            $conn->rollback();
            header('Location: /two-step/customer/cart/cart.php?error=stock_limit');
            exit;
        }

        $newQuantity = $action === 'add' ? $cartQuantity + 1 : $cartQuantity - 1;
        if ($newQuantity < 1) {
            $delete = $conn->prepare('DELETE FROM cart_items WHERE cart_items_id = ?');
            $delete->bind_param('i', $cartItem['cart_items_id']);
            $delete->execute();
            $delete->close();
        } else {
            $update = $conn->prepare(
                'UPDATE cart_items SET quantity = ? WHERE cart_items_id = ?'
            );
            $update->bind_param('ii', $newQuantity, $cartItem['cart_items_id']);
            $update->execute();
            $update->close();
        }
    }

    $conn->commit();
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    throw $exception;
}

header('Location: /two-step/customer/cart/cart.php');
exit();
?>