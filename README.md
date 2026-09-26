# Simply Connect SMS for WooCommerce

Official WooCommerce integration for transactional SMS through [Simply Connect](https://simply-connect.ovh).

## Features

- automatic messages after selected order status changes;
- per-status templates with an allowlist of order placeholders;
- manual messages and local history on the order screen;
- durable outbox processed by Action Scheduler;
- stable idempotency keys, bounded retries and explicit `UNKNOWN` outcomes;
- optional delivery status reconciliation;
- WooCommerce HPOS compatibility;
- encrypted API-key storage and `wp-config.php` constant overrides.

## Installation

Download the release ZIP and install it in **Plugins > Add New > Upload Plugin**. Activate WooCommerce first. Then open **WooCommerce > Simply Connect SMS**, enter an API key with `SMS_SEND` and `MESSAGES_READ`, refresh endpoints, choose a sender, templates and statuses.

For managed installations, set secrets outside the database:

```php
define('SIMPLY_CONNECT_API_KEY', 'your-api-key');
```

`SIMPLY_CONNECT_API_BASE_URL` is intended only for development against the included local mock server.

## Development

```bash
composer install
composer check
php scripts/build-release.php
```

The cross-platform local environment lives in the `modern-simply-connect-platform` repository and starts WordPress/WooCommerce, PrestaShop and a no-cost mock External API.

## Security

Report vulnerabilities privately through GitHub Security Advisories. Do not include API keys or customer phone numbers in public issues.

## License

GPL-2.0-or-later.
