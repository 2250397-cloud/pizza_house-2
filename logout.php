<?php
require __DIR__ . '/app.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$returnPage = safe_return_page((string)($_POST['return_to'] ?? 'index.php'));
unset($_SESSION['user']);
session_regenerate_id(true);
clear_remember_me();
header('Location: ' . $returnPage);
exit;
