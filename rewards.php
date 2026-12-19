<?php
require __DIR__ . '/app.php';
$destination = current_user() ? 'account.php#loyalty' : 'index.php?auth=login';
header('Location: ' . $destination);
exit;
