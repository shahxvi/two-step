<?php
require_once __DIR__ . '/../config/authorization.php';
require_role(1);
require_once __DIR__ . '/../config/db.php';

function admin_account_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function admin_account_post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

$userId = (int)$_SESSION['user_id'];
$csrfToken = $_SESSION['admin_account_profile_csrf'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['admin_account_profile_csrf'] = $csrfToken;
}

$stmt = $conn->prepare(
    'SELECT username, password, fullname, phone, address
     FROM user WHERE user_id = ? AND role_id = 1'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$account) {
    http_response_code(404);
    exit('Admin account not found.');
}

$form = [
    'username' => $account['username'],
    'fullname' => $account['fullname'] ?? '',
    'phone' => $account['phone'] ?? '',
    'address' => $account['address'] ?? '',
];
$message = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid form token.');
    }

    $form = [
        'username' => admin_account_post_string('username'),
        'fullname' => admin_account_post_string('fullname'),
        'phone' => admin_account_post_string('phone'),
        'address' => admin_account_post_string('address'),
    ];
    $currentPassword = is_string($_POST['current_password'] ?? null)
        ? $_POST['current_password']
        : '';
    $newPassword = is_string($_POST['new_password'] ?? null)
        ? $_POST['new_password']
        : '';

    if (
        $form['username'] === '' ||
        strlen($form['username']) > 255 ||
        strlen($form['fullname']) > 255 ||
        strlen($form['phone']) > 30 ||
        strlen($form['address']) > 65535 ||
        ($newPassword !== '' && (strlen($newPassword) < 6 || strlen($newPassword) > 255))
    ) {
        $message = 'Check the account details. Usernames and names must be 255 characters or fewer, phone numbers 30 characters or fewer, and new passwords 6 to 255 characters.';
    } elseif ($newPassword !== '' && !password_verify($currentPassword, $account['password'])) {
        $message = 'Current password is incorrect.';
    } else {
        try {
            $stmt = $conn->prepare('SELECT user_id FROM user WHERE username = ? AND user_id <> ? LIMIT 1');
            $stmt->bind_param('si', $form['username'], $userId);
            $stmt->execute();
            $usernameTaken = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($usernameTaken) {
                $message = 'That username is already in use.';
            } else {
                $fullName = $form['fullname'] === '' ? null : $form['fullname'];
                $phone = $form['phone'] === '' ? null : $form['phone'];
                $address = $form['address'] === '' ? null : $form['address'];
                if ($newPassword === '') {
                    $stmt = $conn->prepare(
                        'UPDATE user SET username = ?, fullname = ?, phone = ?, address = ?
                         WHERE user_id = ? AND role_id = 1'
                    );
                    $stmt->bind_param('ssssi', $form['username'], $fullName, $phone, $address, $userId);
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
                }
                $stmt->execute();
                $stmt->close();

                $_SESSION['username'] = $form['username'];
                header('Location: /two-step/admin/admin_account.php?saved=1');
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Admin Account</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="admin/admin_dashboard.css">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>
        <nav>
            <a href="admin/admin_dashboard.php"><strong>Dashboard</strong></a> |
            <a href="admin/account_management.php?type=staff"><strong>Staff</strong></a> |
            <a href="admin/account_management.php?type=customer"><strong>Customer</strong></a> |
            <a href="admin/admin_account.php"><strong>My Account</strong></a> |
            <a href="/phpmyadmin/" target="_blank" rel="noopener"><strong>phpMyAdmin</strong></a> |
            <a href="auth/logout.php"><strong>Log Out</strong></a>
        </nav>
    </header>

    <main class="account-management">
        <h1>My Admin Account</h1>
        <section class="staff-container">
            <h2>Update your details</h2>
            <?php if ($message !== ''): ?>
                <div class="account-notice<?= $isSuccess ? ' account-notice-success' : ' account-notice-error' ?>" role="status">
                    <?= admin_account_e($message) ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="account-form">
                <input type="hidden" name="csrf_token" value="<?= admin_account_e($csrfToken) ?>">

                <label for="username">Username</label>
                <input id="username" name="username" type="text" maxlength="255" value="<?= admin_account_e($form['username']) ?>" required>

                <label for="fullname">Full name</label>
                <input id="fullname" name="fullname" type="text" maxlength="255" value="<?= admin_account_e($form['fullname']) ?>">

                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" maxlength="30" value="<?= admin_account_e($form['phone']) ?>">

                <label for="address">Address</label>
                <textarea id="address" name="address" rows="4" maxlength="65535"><?= admin_account_e($form['address']) ?></textarea>

                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">

                <label for="new_password">New password (optional)</label>
                <input id="new_password" name="new_password" type="password" minlength="6" maxlength="255" autocomplete="new-password">

                <p class="password-help">Enter your current password only when changing your password.</p>
                <div class="account-form-actions">
                    <button class="account-btn" type="submit">Save Changes</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
