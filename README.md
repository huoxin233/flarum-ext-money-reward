# Money Reward

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/huoxin/money-reward.svg)](https://packagist.org/packages/huoxin/money-reward) [![Total Downloads](https://img.shields.io/packagist/dt/huoxin/money-reward.svg)](https://packagist.org/packages/huoxin/money-reward) [![Review](https://floxum.com/extension/huoxin/money-reward/badge/review)](https://floxum.com/extension/huoxin/money-reward) [![Review Score](https://floxum.com/extension/huoxin/money-reward/badge/review-score)](https://floxum.com/extension/huoxin/money-reward)

A [Flarum](https://flarum.org) extension that combines [Money Rewards](https://github.com/clarkwinkelmann/flarum-ext-money-rewards) and [Money to all](https://github.com/clarkwinkelmann/flarum-ext-money-to-all) into a single maintained package.

Works with both [antoinefr/flarum-ext-money](https://github.com/AntoineFr/flarum-ext-money) and [huoxin/money-with-history](https://github.com/huoxin233/flarum-ext-money-with-history) (automatically using `BalanceManager` for transaction history when installed), and logs bulk payouts and minted rewards to `flarum/audit` when enabled.

## Features

- **Post Rewards**: Allow users (or moderators creating new money) to tip posts with optional public comments, preselected or custom amounts, configurable private-post controls, and a permission-scoped reward history tab on user profiles (with audit-only visibility of private/hidden post details).
- **Money to All**: Allow administrators to distribute money to any combination of user groups and specific users, or target members using Flarum user search and Gambit filters (alongside activity and suspension filters), with preview counts and optional web notifications.

## Installation

Install with composer:

```sh
composer require huoxin/money-reward:"*"
```

## Migrating from Clark Winkelmann's Extensions

> **Warning**: You must **disable** `clarkwinkelmann/flarum-ext-money-rewards` and `clarkwinkelmann/flarum-ext-money-to-all` in the Admin panel **before** enabling `huoxin/money-reward`. Enabling both at the same time will cause route and relation conflicts.

If upgrading from `clarkwinkelmann/flarum-ext-money-rewards` or `clarkwinkelmann/flarum-ext-money-to-all`:

1. Disable both old extensions in the Admin panel (do **not** purge/delete their database tables or records).
2. Install `huoxin/money-reward`, run `php flarum migrate`, and enable `Money Reward` in the Admin panel.
3. Existing records from `money_rewards` / `money_to_all`, settings (`money-rewards.*`), and permissions are automatically migrated to `huoxin_money_rewards`, `huoxin_money_to_all`, and `huoxin-money-reward.*` (original tables are preserved untouched for safety).
4. Once you verify `Money Reward` works, remove the old packages via Composer.

## Updating

```sh
composer update huoxin/money-reward:"*"
php flarum migrate
php flarum cache:clear
```

## Screenshots
<img width="884" height="1507" alt="image" src="https://github.com/user-attachments/assets/efcb6491-f217-4f30-b079-b84d002c938a" />

## Credits

This extension forks, combines, and continues maintenance of 2 MIT-licensed Flarum extensions originally created by [Clark Winkelmann](https://github.com/clarkwinkelmann/flarum-ext-money-rewards) (originally sponsored by `annonny`):

- [clarkwinkelmann/flarum-ext-money-rewards](https://github.com/clarkwinkelmann/flarum-ext-money-rewards) ([Discuss](https://discuss.flarum.org/d/31844))
- [clarkwinkelmann/flarum-ext-money-to-all](https://github.com/clarkwinkelmann/flarum-ext-money-to-all) ([Discuss](https://discuss.flarum.org/d/31843))

## Links

- [Packagist](https://packagist.org/packages/huoxin/money-reward)
- [GitHub](https://github.com/huoxin233/flarum-ext-money-reward)
- [Discuss](https://discuss.flarum.org/d/40688)
