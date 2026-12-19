<?php
require __DIR__ . '/app.php';
$confirmedOrder = null;
$orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
$user = current_user();
if ($orderId && $user) {
    $orderQuery = $pdo->prepare('SELECT order_id, total, status, payment_status FROM orders WHERE order_id = :id AND user_id = :user_id');
    $orderQuery->execute(['id' => $orderId, 'user_id' => $user['user_id']]);
    $confirmedOrder = $orderQuery->fetch() ?: null;
}
if (!$confirmedOrder) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed | Pizza House</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <header id="top">
        <?php require __DIR__ . '/site_nav.php'; ?>
    </header>

    <main>
        <section class="hero confirmation-hero">
            <p>THANK YOU FOR CHOOSING PIZZA HOUSE</p>
            <h1>Order <span>Confirmed</span></h1>
        </section>
        <section class="section confirmation-section">
            <h2>Your order has been received</h2>
            <p>Order #<?= (int)$confirmedOrder['order_id'] ?> · Total RM<?= number_format((float)$confirmedOrder['total'], 2) ?> · <?= h(ucfirst((string)$confirmedOrder['status'])) ?> · Payment <?= h((string)$confirmedOrder['payment_status']) ?></p>
            <a class="button" href="index.php">Back to home</a>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <a class="footer-logo" href="index.php" aria-label="Pizza House home"><img src="logo.png" alt="Pizza House"></a>
            <p class="footer-copyright">&copy; 2026 Pizza House | Freshly baked with care</p>
        </div>
    </footer>
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script>
</body>
</html>
