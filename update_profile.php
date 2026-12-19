<?php
declare(strict_types=1);
require __DIR__ . '/app.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$user = require_login();
$name = trim((string)($_POST['full_name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$phone = trim((string)($_POST['phone'] ?? ''));
if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || !preg_match('/^[+0-9 ()-]{7,30}$/', $phone)) {
    header('Location: account.php?error=' . rawurlencode('Enter a valid name, email address, and phone number.'));
    exit;
}
try {
    $update = $pdo->prepare('UPDATE users SET full_name = :name, email = :email, phone = :phone WHERE user_id = :id');
    $update->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'id' => $user['user_id']]);
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        header('Location: account.php?error=' . rawurlencode('That email address is already associated with an account.'));
        exit;
    }
    error_log('Pizza House profile update failed: ' . $error->getMessage());
    http_response_code(500);
    exit('Your profile could not be updated. Please try again later.');
}
$_SESSION['user']['full_name'] = $name;
$_SESSION['user']['email'] = $email;
$_SESSION['user']['phone'] = $phone;
header('Location: account.php?updated=1');
