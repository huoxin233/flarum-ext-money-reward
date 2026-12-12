# Money Reward

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/huoxin233/money-reward.svg)](https://packagist.org/packages/huoxin233/money-reward) [![Total Downloads](https://img.shields.io/packagist/dt/huoxin233/money-reward.svg)](https://packagist.org/packages/huoxin233/money-reward)

A [Flarum](https://flarum.org) extension that combines post money rewards and admin bulk money distribution into a single maintained package.

Works with both [antoinefr/flarum-ext-money](https://github.com/AntoineFr/flarum-ext-money) and [huoxin/money-with-history](https://github.com/huoxin233/flarum-ext-money-with-history) (automatically using `BalanceManager` for transaction history when installed).

## Features

- **Post Rewards**: Allow users (or moderators creating new money) to tip posts with optional public comments, preselected or custom amounts, and a reward history tab on user profiles.
- **Money to All**: Allow administrators to distribute money to all (or filtered by activity/suspension) users at once with optional web notifications.

> **Warning**: If you reward a post in a private discussion, anyone with access to the reward history will be able to access the post content and discussion title.

## Installation

Install with composer:

```sh
composer require huoxin/money-reward:"*"
```

## Migrating from Clark Winkelmann's Extensions

If upgrading from `clarkwinkelmann/flarum-ext-money-rewards` or `clarkwinkelmann/flarum-ext-money-to-all`:

1. Disable and remove the old extensions via Composer (don't delete the database records).
2. Install `huoxin/money-reward` and run `php flarum migrate`.
3. Existing records from `money_rewards` / `money_to_all`, settings (`money-rewards.*`), and permissions are automatically migrated to `huoxin_money_rewards`, `huoxin_money_to_all`, and `huoxin-money-reward.*` (original tables are preserved untouched for safety).

## Updating

```sh
composer update huoxin/money-reward:"*"
php flarum migrate
php flarum cache:clear
```

## Credits

This extension forks, combines, and continues maintenance of 2 MIT-licensed Flarum extensions originally created by [Clark Winkelmann](https://github.com/clarkwinkelmann/flarum-ext-money-rewards) (originally sponsored by `annonny`):

- [clarkwinkelmann/flarum-ext-money-rewards](https://github.com/clarkwinkelmann/flarum-ext-money-rewards) ([Discuss](https://discuss.flarum.org/d/31844))
- [clarkwinkelmann/flarum-ext-money-to-all](https://github.com/clarkwinkelmann/flarum-ext-money-to-all) ([Discuss](https://discuss.flarum.org/d/31843))

## Links

- [Packagist](https://packagist.org/packages/huoxin/money-reward)
- [GitHub](https://github.com/huoxin233/flarum-ext-money-reward)
