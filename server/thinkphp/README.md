# ThinkPHP 8 Server

A [ThinkPHP 8](https://thinkphp.cn/) server that exposes the endpoints required by the PayPal v6 Web SDK sample integrations. The implementation uses [Guzzle](https://docs.guzzlephp.org/) to call PayPal's REST APIs directly and mirrors the behaviour of the original Node.js server.

## Prerequisites

- PHP 8.1 or newer
- [Composer](https://getcomposer.org/)

## Getting Started

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Start the development server:

   ```bash
   composer start
   ```

   The server runs on [http://localhost:8000](http://localhost:8000).

3. Create a `.env` file at the root of the repository (next to `.env.sample`) and set the following values:

   ```ini
   PAYPAL_SANDBOX_CLIENT_ID=your-sandbox-client-id
   PAYPAL_SANDBOX_CLIENT_SECRET=your-sandbox-client-secret
   # Optional: Comma separated list of domains allowed when creating client tokens
   DOMAINS=your-domain.com
   ```

   The ThinkPHP server automatically loads variables defined in either the repository level `.env` file or a `.env` file placed inside `server/thinkphp`.

## Available Endpoints

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| `GET` | `/paypal-api/auth/browser-safe-client-token` | Generates a browser-safe client token for initializing the PayPal JavaScript SDK. |
| `POST` | `/paypal-api/checkout/orders/create` | Creates a new order using the payload supplied by the client. |
| `POST` | `/paypal-api/checkout/orders/create-with-sample-data` | Creates a new order using predefined sample data. |
| `POST` | `/paypal-api/checkout/orders/{orderId}/capture` | Captures the order identified by `orderId`. |
| `POST` | `/paypal-api/vault/setup-token/create` | Creates a sample vault setup token for PayPal wallets. |
| `POST` | `/paypal-api/vault/payment-token/create` | Exchanges a setup token for a vault payment token. |

All endpoints return JSON responses and surface error responses from the PayPal REST API whenever possible.

## Notes

- The server enables CORS globally so it can be accessed by the sample front-end integrations without additional configuration.
- The payment token endpoint returns a success message instead of the raw token to mimic storing the token securely on the server side.
