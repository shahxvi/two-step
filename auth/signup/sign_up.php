<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../auth_feedback.php';

const ROLE_ADMIN    = 1;
const ROLE_STAFF    = 2;
const ROLE_CUSTOMER = 3;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || strlen($password) < 6) {
        render_auth_feedback(
            'Enter a username and a password of at least 6 characters.',
            'auth/signup/sign_up.html'
        );
    }

    $role_id = ROLE_CUSTOMER;

    $check_user = $conn->prepare("SELECT user_id FROM user WHERE username = ?");
    $check_user->bind_param("s", $username);
    $check_user->execute();
    $result = $check_user->get_result();

    if ($result->num_rows > 0) {
        render_auth_feedback(
            'Username already exists. Please choose a different username.',
            'auth/signup/sign_up.html'
        );
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO user (username, password, join_date, role_id) VALUES (?, ?, CURRENT_TIMESTAMP, ?)"
    );
    $stmt->bind_param("ssi", $username, $password_hash, $role_id);

    if ($stmt->execute()) {
        session_start();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $stmt->insert_id;
        $_SESSION['username'] = $username;
        $_SESSION['role_id'] = $role_id;

        header("Location: ../../customer/browse.php");
        exit();
    } else {
        render_auth_feedback(
            'Error occurred while registering.',
            'auth/signup/sign_up.html'
        );
    }
}
?>