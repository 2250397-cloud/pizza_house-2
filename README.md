# Pizza House setup

## Database

1. Back up the current `pizzahouse_db` database.
2. Import `schema.sql` in phpMyAdmin. It creates the account, cart, order, and loyalty tables, adds commerce fields to the existing order tables, and seeds only missing pizzas.
3. Check `db.php` and update its MySQL host, database name, user, and password for this XAMPP installation.

The old contact/order-request page and handler have been removed. Customers order through the cart and checkout. Signed-in carts are stored in MySQL; guest carts use the PHP session and merge into the account when the customer signs in or registers.

## Navigation and customer experience

Login and registration open from the Account control in a modal. The cart is displayed directly below the menu carousel; the legacy `cart.php` URL redirects there. The legacy `rewards.php` URL redirects to the loyalty section of the account dashboard. Checkout currently offers Cash on Delivery only; enable another payment option only after integrating and verifying a payment provider.

## Payment and loyalty completion

Checkout records Cash on Delivery orders as pending. Points are not awarded at checkout. A trusted payment/fulfillment integration must call `order_admin.php` with the `complete` event only after the order is both paid and completed. That transaction awards `floor(final order total)` points once. Refund and cancellation events also reverse earned/redeemed points where appropriate.

Configure a private `PIZZA_HOUSE_ADMIN_TOKEN` in the Apache/PHP server environment (never in browser code or source control), use HTTPS, then POST JSON with the matching `X-Pizza-House-Token` header:

```json
{"order_id": 123, "event": "complete"}
```

Allowed events are `complete`, `refund`, and `cancel`. The endpoint locks the order and applies the points change in the same database transaction. Calls without the server-side token are rejected.

## Admin page

Open `admin.php` and set `PIZZA_HOUSE_ADMIN_PASSWORD_HASH` in the Apache/PHP environment to a `password_hash()` value. For example, generate one with `php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT);"` and restart Apache. Do not store the password or hash in source control. The admin page can update order states; mark an order complete only after payment and fulfillment are confirmed.
