# Order Processing

A small Laravel API that practises two design patterns on one problem: placing, cancelling and discounting orders, with undo.

- **Command:** each action is an object that can run, undo itself and describe itself for the history table.
- **Chain of Responsibility:** each request passes through a chain of checks, and the first failing check stops it.

## Request flow

```mermaid
flowchart LR
    A[OrderController] --> B[OrderProcessor]
    B --> C[Validation chain]
    C -->|rejected| L[(command_logs)]
    C -->|passed| D[CommandInvoker]
    D --> E[Command]
    E --> O[(orders, products)]
    D --> H[(command_histories)]
```

The chain runs in this order: authentication, stock, payment, fraud, order ownership. A rejected response names the handler that stopped the request.

`CommandInvoker` runs the command and saves its history in one transaction. Undo reads the latest history row, rebuilds the command from its saved payload and reverses it. Commands lock the order and product rows they change.

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/orders` | Place an order |
| GET | `/api/orders/{id}` | Show one of your orders |
| POST | `/api/orders/{id}/cancel` | Cancel it and return the stock |
| POST | `/api/orders/{id}/discount` | Apply the `SAVE10` code |
| POST | `/api/commands/undo` | Undo your latest command |
| GET | `/api/command-logs` | Your latest 100 log entries |

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

```bash
curl -X POST http://localhost:8000/api/orders \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "X-Demo-User-ID: 1" \
  -d '{"product_id": 1, "quantity": 2, "payment_valid": true}'
```

Run the tests with `php artisan test`.

## Limits

This is a pattern exercise, not a finished shop. The `X-Demo-User-ID` header stands in for a real login, and `payment_valid` and `risk_score` come from the request instead of a payment or fraud service.
