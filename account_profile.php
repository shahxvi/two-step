<?php
if (!defined('ACCOUNT_PROFILE_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/config/authorization.php';
require_any_role([1, 2, 3]);
require_once __DIR__ . '/config/db.php';

$roleId = (int) $_SESSION['role_id'];
$userId = (int) $_SESSION['user_id'];
$canEditCredentials = $roleId === 1;

function account_profile_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function account_profile_post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function account_profile_title_case(string $value): string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '';
    }

    return mb_convert_case(mb_strtolower($trimmed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

$csrfToken = $_SESSION['account_profile_csrf'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['account_profile_csrf'] = $csrfToken;
}

$stmt = $conn->prepare(
    'SELECT username, password, fullname, phone, address
     FROM user WHERE user_id = ? AND role_id = ?'
);
$stmt->bind_param('ii', $userId, $roleId);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$account) {
    http_response_code(404);
    exit('Account not found.');
}

$form = [
    'username' => (string) $account['username'],
    'fullname' => (string) ($account['fullname'] ?? ''),
    'phone' => (string) ($account['phone'] ?? ''),
    'address' => (string) ($account['address'] ?? ''),
];
$message = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid form token.');
    }

    if ($canEditCredentials) {
        $form['username'] = account_profile_post_string('username');
    }
    $form['fullname'] = account_profile_post_string('fullname');
    $form['phone'] = account_profile_post_string('phone');
    $form['address'] = account_profile_post_string('address');
    $currentPassword = is_string($_POST['current_password'] ?? null)
        ? $_POST['current_password']
        : '';
    $newPassword = $canEditCredentials && is_string($_POST['new_password'] ?? null)
        ? $_POST['new_password']
        : '';

    if (
        ($canEditCredentials && ($form['username'] === '' || strlen($form['username']) > 255)) ||
        strlen($form['fullname']) > 255 ||
        strlen($form['phone']) > 30 ||
        strlen($form['address']) > 65535 ||
        ($newPassword !== '' && (strlen($newPassword) < 6 || strlen($newPassword) > 255))
    ) {
        $message = 'Check the account details. Usernames and names must be 255 characters or fewer, phone numbers 30 characters or fewer, and new passwords 6 to 255 characters.';
    } elseif ($newPassword !== '' && !password_verify($currentPassword, $account['password'])) {
        $message = 'Current password is incorrect.';
    } else {
        $fullName = $roleId === 3
            ? account_profile_title_case($form['fullname'])
            : $form['fullname'];
        $address = $roleId === 3
            ? account_profile_title_case($form['address'])
            : $form['address'];
        $fullName = $fullName === '' ? null : $fullName;
        $phone = $form['phone'] === '' ? null : $form['phone'];
        $address = $address === '' ? null : $address;

        try {
            if ($canEditCredentials) {
                $stmt = $conn->prepare(
                    'SELECT user_id FROM user WHERE username = ? AND user_id <> ? LIMIT 1'
                );
                $stmt->bind_param('si', $form['username'], $userId);
                $stmt->execute();
                $usernameTaken = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if ($usernameTaken) {
                    $message = 'That username is already in use.';
                } elseif ($newPassword === '') {
                    $stmt = $conn->prepare(
                        'UPDATE user SET username = ?, fullname = ?, phone = ?, address = ?
                         WHERE user_id = ? AND role_id = 1'
                    );
                    $stmt->bind_param(
                        'ssssi',
                        $form['username'],
                        $fullName,
                        $phone,
                        $address,
                        $userId
                    );
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare(
                        'UPDATE user SET username = ?, fullname = ?, phone = ?, address = ?, password = ?
                         WHERE user_id = ? AND role_id = 1'
                    );
                    $stmt->bind_param(
                        'sssssi',
                        $form['username'],
                        $fullName,
                        $phone,
                        $address,
                        $passwordHash,
                        $userId
                    );
                    $stmt->execute();
                    $stmt->close();
                }

                if (!$usernameTaken) {
                    $_SESSION['username'] = $form['username'];
                    header('Location: /two-step/customer/account.php?saved=1');
                    exit;
                }
            } else {
                $stmt = $conn->prepare(
                    'UPDATE user SET fullname = ?, phone = ?, address = ?
                     WHERE user_id = ? AND role_id = ?'
                );
                $stmt->bind_param('sssii', $fullName, $phone, $address, $userId, $roleId);
                $stmt->execute();
                $stmt->close();
                header('Location: /two-step/customer/account.php?saved=1');
                exit;
            }
        } catch (mysqli_sql_exception $ex) {
            $message = 'Could not save your account details. Please try again.';
        }
    }
}

if (($_GET['saved'] ?? '') === '1') {
    $message = 'Your account details were saved.';
    $isSuccess = true;
}

$unreadOrderNotifications = 0;
if ($roleId === 3) {
    require_once __DIR__ . '/config/order_notifications.php';
    $unreadOrderNotifications = get_unread_order_notification_count($conn, $userId);
}

if ($roleId === 1) {
    $navigation = [
        ['label' => 'My Account', 'href' => 'customer/account.php'],
        ['label' => 'Dashboard', 'href' => 'admin/admin_dashboard.php'],
        ['label' => 'Staff', 'href' => 'admin/account_management.php?type=staff'],
        ['label' => 'Customer', 'href' => 'admin/account_management.php?type=customer'],
        ['label' => 'phpMyAdmin', 'href' => '/phpmyadmin/', 'external' => true],
        ['label' => 'Log Out', 'href' => 'auth/logout.php'],
    ];
} elseif ($roleId === 2) {
    $navigation = [
        ['label' => 'My Account', 'href' => 'customer/account.php'],
        ['label' => 'Dashboard', 'href' => 'staff/staff_dashboard.php'],
        ['label' => 'Orders', 'href' => 'staff/staff_orders.php'],
        ['label' => 'Inventory', 'href' => 'staff/staff_inventory.php'],
        ['label' => 'Log Out', 'href' => 'auth/logout.php'],
    ];
} else {
    $navigation = [
        ['label' => 'My Account', 'href' => 'customer/account.php'],
        ['label' => 'Orders', 'href' => 'customer/orders.php', 'order_notifications' => true],
        ['label' => 'Browse', 'href' => 'customer/browse.php'],
        ['label' => 'Cart', 'href' => 'customer/cart/cart.php'],
        ['label' => 'Logout', 'href' => 'auth/logout.php'],
    ];
}

$displayName = $roleId === 3
    ? account_profile_title_case($form['fullname'])
    : $form['fullname'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2 Step Sneakers - Account Details</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="customer/browse.css">
    <link rel="stylesheet" href="site-nav.css">
    <link rel="stylesheet" href="customer/account.css?v=2">
    <link rel="stylesheet" href="customer/orders_notif.css?v=1">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>
        <nav>
            <?php foreach ($navigation as $index => $item): ?>
                <a
                    href="<?= account_profile_e($item['href']) ?>"
                    <?= !empty($item['external']) ? 'target="_blank" rel="noopener"' : '' ?>
                    <?= !empty($item['order_notifications']) ? 'class="nav-orders-link"' : '' ?>
                >
                    <strong><?= account_profile_e($item['label']) ?></strong>
                    <?php if (!empty($item['order_notifications']) && $unreadOrderNotifications > 0): ?>
                        <span class="nav-notif-badge" aria-label="<?= $unreadOrderNotifications ?> unread notifications"><?= $unreadOrderNotifications ?></span>
                    <?php endif; ?>
                </a><?= $index < count($navigation) - 1 ? ' | ' : '' ?>
            <?php endforeach; ?>
        </nav>
    </header>

    <main class="account-page single-column">
        <section class="account-card account-details" aria-labelledby="account-title">
            <div class="account-heading">
                <p class="eyebrow">My Account</p>
                <h1 id="account-title">Account Details</h1>
            </div>

            <?php if (!$canEditCredentials): ?>
                <div class="username-display">
                    <span>Username</span>
                    <strong><?= account_profile_e($account['username']) ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <p class="account-message<?= $isSuccess ? '' : ' account-error' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>">
                    <?= account_profile_e($message) ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="account-form">
                <input type="hidden" name="csrf_token" value="<?= account_profile_e($csrfToken) ?>">

                <?php if ($canEditCredentials): ?>
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" maxlength="255" value="<?= account_profile_e($form['username']) ?>" required>
                <?php endif; ?>

                <label for="fullname">Full Name</label>
                <input id="fullname" type="text" name="fullname" maxlength="255" value="<?= account_profile_e($displayName) ?>">

                <label for="phone">Phone Number</label>
                <input id="phone" type="text" name="phone" maxlength="30" value="<?= account_profile_e($form['phone']) ?>">

                <label for="address">Address</label>
                <textarea id="address" name="address" rows="4" maxlength="65535"><?= account_profile_e($roleId === 3 ? account_profile_title_case($form['address']) : $form['address']) ?></textarea>

                <?php if ($canEditCredentials): ?>
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password">

                    <label for="new_password">New password (optional)</label>
                    <input id="new_password" name="new_password" type="password" minlength="6" maxlength="255" autocomplete="new-password">
                    <p class="password-help">Enter your current password only when changing your password.</p>
                <?php endif; ?>

                <button type="submit" class="save-button">Save Changes</button>
            </form>
        </section>
    </main>
</body>
</html>
