# RDSCO WooCommerce Pro Discount

Scheduled campaign discounts for WooCommerce. A product of **Rahkar Digital Sharif**, by **Masood Vahid**.

## Features

- **Campaigns** with a start and end date and time (site timezone), or no end date.
- **Simple discounts:** a percentage or fixed amount, applied to
  - all products,
  - only selected categories, with a different amount per category, or
  - all categories except the ones you pick.
- **Tiered discounts:** a bigger discount for more items (for example 1 item 20%, 2 items 30%, 3+ items 40%) or for a bigger cart amount (for example $100 → 10%, $200 → 20%). The highest tier reached applies to every qualifying item in the cart.
- **Product badges:** a PNG per campaign, else a default PNG from the settings, else nothing.
- **Display settings:** choose where the crossed-out price and the “Save 20%” label appear: product page, category pages, cart, checkout and invoice. All are on by default.
- **Reports:** total sales, orders, items and discount given for each campaign, a daily sales chart from the campaign's start date, a breakdown by category or tier, and CSV export.
- **Updates from GitHub**, with no stale cache (see below).
- Works with HPOS and the WooCommerce cart and checkout blocks.

## Requirements

WordPress 6.4+, WooCommerce 8.0+, PHP 7.4+.

## Install

1. Download `rdsco-woocommerce-pro-discount.zip` from the latest [release](https://github.com/masoodvahid/RDSCO-woocommerce-pro-discount/releases).
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and activate it.
3. Open **Woo Pro Discounts** in the admin menu.

## Publishing a new version

1. Change the version in **both** places in `rdsco-woocommerce-pro-discount.php`: the `Version:` header and the `RDSCO_PD_VERSION` constant.
2. Commit and push.
3. Tag and push the tag:

   ```bash
   git tag v1.0.1
   git push origin v1.0.1
   ```

The **Release** GitHub Action checks that the tag matches the plugin version, builds `rdsco-woocommerce-pro-discount.zip` and publishes the release.

## How updates avoid caching

WordPress normally checks for plugin updates only every 12 hours and keeps the answer in a cache. This plugin:

- keeps its own record of the latest GitHub release and refreshes it at the interval set in **Settings → Updates from GitHub** (1, 6, 12 or 24 hours);
- adds that answer every time WordPress reads its update list, so a new release appears without waiting for WordPress's 12-hour check;
- has a **Check now** button (Dashboard, Settings, and the Plugins screen) that asks GitHub directly, sends no-cache headers, and clears WordPress's update cache;
- renames the folder GitHub puts inside its zip files, so updates always install over the existing plugin.

A GitHub token is only needed if the repository is private or you hit GitHub's rate limit (60 requests per hour without a token).
