<?php
$navUser = current_user();
$navCartCount = cart_count($pdo);
$returnPage = safe_return_page((string)($_GET['return_to'] ?? ($_SERVER['SCRIPT_NAME'] ?? 'index.php')));
$authMode = ($_GET['auth'] ?? '') === 'register' ? 'register' : 'login';
$authError = trim((string)($_GET['auth_error'] ?? ''));
$openAuth = isset($_GET['auth']) || $authError !== '';
$authSuccess = ($_GET['auth_success'] ?? '') === 'login';
?>
<a class="cart-nav-link" href="menu.php#shopping-cart" aria-label="Shopping cart, <?= $navCartCount ?> items">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 10.1a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 1.9-1.4L21 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
    <span class="cart-count" data-cart-count><?= $navCartCount ?></span>
</a>
<?php if ($navUser): ?>
    <a class="nav-account-name" href="account.php"><?= h((string)$navUser['full_name']) ?></a>
    <form class="nav-logout" action="logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="return_to" value="index.php">
        <button type="submit" class="nav-text-button">Logout</button>
    </form>
<?php else: ?>
    <button class="account-nav-button" type="button" data-account-open aria-haspopup="dialog">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"/></svg>
        <span>Account</span>
    </button>
    <div class="auth-modal" id="account-modal" data-auth-modal data-initial-view="<?= h($openAuth ? $authMode : 'choice') ?>"<?= $openAuth ? '' : ' hidden' ?>>
        <div class="auth-backdrop" data-auth-close></div>
        <section class="auth-dialog" role="dialog" aria-modal="true" aria-labelledby="auth-title" tabindex="-1">
            <button class="modal-close" type="button" data-auth-close aria-label="Close account window">&times;</button>
            <p class="eyebrow">PIZZA HOUSE ACCOUNT</p>
            <h2 id="auth-title">Welcome to Pizza House</h2>
            <p class="auth-feedback" role="alert" data-auth-feedback<?= $authError === '' ? ' hidden' : '' ?>><?= h($authError) ?></p>
            <div class="auth-choice" data-auth-view="choice">
                <p>Sign in to view your account, orders, and rewards.</p>
                <button class="gold-button" type="button" data-auth-select="login">Login</button>
                <button class="outline-button" type="button" data-auth-select="register">Create account</button>
            </div>
            <form class="auth-form" action="login_action.php" method="post" data-auth-view="login" hidden>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="return_to" value="<?= h($returnPage) ?>">
                <label for="auth-login-email">Email address</label>
                <input id="auth-login-email" type="email" name="email" autocomplete="email" maxlength="254" required>
                <label for="auth-login-password">Password</label>
                <div class="password-field">
                    <input id="auth-login-password" type="password" name="password" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                </div>
                <label class="remember-option"><input type="checkbox" name="remember_me" value="1"> <span>Remember me for 30 days</span></label>
                <button class="gold-button" type="submit">Login</button>
                <p class="auth-switch">New here? <button type="button" data-auth-select="register">Create an account</button></p>
            </form>
            <form class="auth-form" action="register_action.php" method="post" data-auth-view="register" hidden>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="return_to" value="<?= h($returnPage) ?>">
                <label for="auth-register-name">Full name</label>
                <input id="auth-register-name" type="text" name="full_name" autocomplete="name" maxlength="100" required>
                <label for="auth-register-email">Email address</label>
                <input id="auth-register-email" type="email" name="email" autocomplete="email" maxlength="254" required>
                <label for="auth-register-phone">Phone number</label>
                <input id="auth-register-phone" type="tel" name="phone" autocomplete="tel" maxlength="30" required>
                <label for="auth-register-password">Password</label>
                <div class="password-field">
                    <input id="auth-register-password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                </div>
                <label for="auth-register-confirm">Confirm password</label>
                <div class="password-field">
                    <input id="auth-register-confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" required>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                </div>
                <label class="remember-option"><input type="checkbox" name="remember_me" value="1"> <span>Remember me for 30 days</span></label>
                <button class="gold-button" type="submit">Create account</button>
                <p class="auth-switch">Already registered? <button type="button" data-auth-select="login">Login</button></p>
            </form>
        </section>
    </div>
<?php endif; ?>
<div class="site-toast" role="status" data-auth-success<?= $authSuccess ? '' : ' hidden' ?>>You are now signed in.</div>
