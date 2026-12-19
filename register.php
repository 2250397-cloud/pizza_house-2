<?php
require __DIR__ . '/app.php';
$returnPage = safe_return_page((string)($_GET['return_to'] ?? 'index.php'));
header('Location: index.php?auth=register&return_to=' . rawurlencode($returnPage));
exit;
