# M4 Orders / Checkout

## Overview
The M4 Orders module handles checkout, order history, and order details for authenticated users in the Campus Marketplace.

## Backend
Main implementation:
- `modules/m4_orders/handler.php`

The handler provides these API operations:

- `POST /api/orders` — Creates an order from the authenticated user's cart, checks product stock, decreases stock, and clears the cart after a successful checkout.
- `GET /api/orders` — Returns the authenticated user's order history.
- `GET /api/orders/{id}` — Returns the details of a specific order. Access is restricted to the order owner or an administrator.

The checkout operation uses a database transaction so that related order and stock changes are handled together.

## Frontend
Frontend files:
- `public/orders/index.html` — Orders page structure.
- `public/orders/orders.js` — Loads order history, submits checkout requests, and displays order details.

The page allows the user to:
- View previous orders.
- Place an order using the current cart.
- Open an order to view its details.
- Close the order details section.
- See success and error messages.

## API Contract
The module follows the frozen contract in `contracts/orders.md`.

## Local Development
The orders page can be opened at:

`http://campus.test/orders/index.html`

The user must be logged in before accessing authenticated order operations.

The local Apache virtual host and hosts-file configuration are development-machine settings and are not part of the project repository.

## Testing
Run the M4 module tests from the project root:

```bash
./run_tests.sh --module m4_orders
./run_tests.sh --lint
```
