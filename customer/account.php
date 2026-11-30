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
    <div style="max-width: 600px; margin: 40px auto; background: white; padding: 24px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.12);">
    <div class="account-card">    
    <h2>Account Details</h2>
        <p><strong>Username:</strong> <?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>

        <?php if (!empty($message)): ?>
            <p style="padding: 10px; background: #eef6ee; border-left: 4px solid #2e7d32; margin: 12px 0;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <label><b>Full Name:</b></label><br>
            <input type="text" name="fullname" value="<?= htmlspecialchars(account_title_case($user['fullname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; padding: 8px; margin: 6px 0 14px 0;"><br>

            <label><b>Phone Number:</b></label><br>
            <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; padding: 8px; margin: 6px 0 14px 0;"><br>

            <label><b>Address:</b></label><br>
            <textarea name="address" rows="3" style="width: 100%; padding: 8px; margin: 6px 0 16px 0;"><?= htmlspecialchars(account_title_case($user['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea><br>

            <button type="submit" style="background: black; color: white; padding: 10px 16px; border: none; border-radius: 5px; cursor: pointer;">
                Save Changes
            </button>
        </form>

        <br>
        <a href="customer/browse.php" style="background: black; color: white; padding: 10px 15px; border: none; width: 100%; border-radius: 5px; text-decoration: none;">Back to Browse</a>
    </div>
    </div>
</body>
</html>