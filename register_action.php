<?php
declare(strict_types=1);
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$returnPage = safe_return_page((string)($_POST['return_to'] ?? 'index.php'));

$name = trim((string)($_POST['full_name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$phone = trim((string)($_POST['phone'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirmation = (string)($_POST['password_confirm'] ?? '');
$error = '';
if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    $error = 'Enter a valid name and email address.';
} elseif (!preg_match('/^[+0-9 ()-]{7,30}$/', $phone)) {
    $error = 'Enter a valid phone number.';
} elseif (strlen($password) < 8 || strlen($password) > 4096) {
    $error = 'Your password must be at least 8 characters long.';
} elseif (!hash_equals($password, $confirmation)) {
    $error = 'The passwords do not match.';
}
if ($error !== '') {
    header('Location: ' . $returnPage . '?auth=register&auth_error=' . rawurlencode($error));
    exit;
}

try {
    $pdo->beginTransaction();
    $insert = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (:name, :email, :phone, :password)');
    $insert->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
    $userId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO loyalty_accounts (user_id) VALUES (:user_id)')->execute(['user_id' => $userId]);
    merge_guest_cart($pdo, $userId);
    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION['user'] = ['user_id' => $userId, 'full_name' => $name, 'email' => $email, 'phone' => $phone];
    set_remember_me(isset($_POST['remember_me']));
    header('Location: ' . $returnPage . '?auth_success=login');
    exit;
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error->getCode() === '23000') {
        header('Location: ' . $returnPage . '?auth=register&auth_error=' . rawurlencode('An account already exists for that email address.'));
        exit;
    }
    error_log('Pizza House registration failed: ' . $error->getMessage());
    http_response_code(500);
    exit('The account could not be created. Please try again later.');
}
