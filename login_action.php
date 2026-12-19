<?php
declare(strict_types=1);
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$returnPage = safe_return_page((string)($_POST['return_to'] ?? 'index.php'));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: ' . $returnPage . '?auth=login&auth_error=' . rawurlencode('Incorrect email or password.'));
    exit;
}
try {
    $query = $pdo->prepare('SELECT user_id, full_name, email, phone, password_hash FROM users WHERE email = :email');
    $query->execute(['email' => $email]);
    $user = $query->fetch();
} catch (PDOException $error) {
    error_log('Pizza House login lookup failed: ' . $error->getMessage());
    http_response_code(500);
    exit('Login is temporarily unavailable. Please try again later.');
}
if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: ' . $returnPage . '?auth=login&auth_error=' . rawurlencode('Incorrect email or password.'));
    exit;
}
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    try {
        $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
        $update->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['user_id']]);
    } catch (PDOException $error) {
        error_log('Pizza House password rehash failed: ' . $error->getMessage());
        http_response_code(500);
        exit('Login is temporarily unavailable. Please try again later.');
    }
}
merge_guest_cart($pdo, (int)$user['user_id']);
session_regenerate_id(true);
unset($user['password_hash']);
$_SESSION['user'] = $user;
set_remember_me(isset($_POST['remember_me']));
header('Location: ' . $returnPage . '?auth_success=login');
exit;
