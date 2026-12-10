# ARKAN METAL – أركان ميتال

Arabic (RTL) metal-trading marketplace for Egypt, built on WordPress:

* **`wp-content/plugins/arkan-core`** – all business logic (post types, roles, price engine, marketplace, accounts, admin, REST API). The site keeps working if the theme is changed.
* **`wp-content/themes/arkan-metal`** – lightweight presentation theme (no page builder required; Gutenberg and Elementor compatible).

No WooCommerce, no ACF, no payment processing. The only external asset is the IBM Plex Sans Arabic web font (Google Fonts).

Further docs: [Architecture](docs/ARCHITECTURE.md) · [Price engine & API integration](docs/API-INTEGRATION.md) · [Security & testing](docs/SECURITY-TESTING.md)

---

## Requirements

* WordPress 6.4+ (tested on 6.9.1), PHP 8.0+ (tested on 8.0.30), MySQL 5.7+/MariaDB 10.4+ with `utf8mb4`.
* Pretty permalinks (`/%postname%/`).
* A working outbound mail setup (SMTP plugin or server mail) – registrations, approvals, inquiries and notifications are emailed.
* Real system cron recommended in production (see below).

## Installation (production / staging)

1. Install the two packages from `dist/` (or the release bundle):
   * **Plugins → Add New → Upload Plugin** → `arkan-core-1.0.0.zip`
   * **Appearance → Themes → Add New → Upload Theme** → `arkan-metal-theme-1.0.0.zip`

   (Or copy `wp-content/plugins/arkan-core` and `wp-content/themes/arkan-metal` to the server by FTP/SSH.)
2. **Settings → General**: Site language **العربية**, timezone **Cairo**.
3. **Settings → Permalinks**: *Post name*.
4. Activate the **Arkan Core – أركان ميتال** plugin, then the **Arkan Metal** theme.
   Activation creates the database tables, roles, categories (incl. aluminum sub-categories), the 27 governorates, the price instruments (with **no prices**), and the pages: Home, Prices, Aluminum market, About, Contact, Register, Login, Account, Add listing, Terms, Privacy. The static front page is set automatically.
5. **أركان ميتال → الإعدادات**: phone, WhatsApp, email, address, social links, listing duration, auto-approval, image limits, homepage hero image and counts, "stale price" threshold.
6. **Appearance → Menus** (optional): assign menus to *Primary* and *Footer*. A sensible default menu is shown until you do.
7. Prices: either enter them manually (**أركان ميتال → تحديث الأسعار**) or connect a provider (**مصادر الأسعار**). See [API-INTEGRATION.md](docs/API-INTEGRATION.md). Until then every card shows "لا يوجد سعر موثّق بعد" – this is intentional.
8. Replace the Terms and Privacy page content with your legal text.
9. Create staff accounts: **Users → Add New** with role *مشرف السوق* (moderation) or *محرر الأسعار والأخبار* (prices + news).

### Cron

The plugin schedules `arkan_hourly` (listing expiry) and `arkan_fetch_prices` (every 15 min). On production disable WP pseudo-cron and use a real one:

```php
// wp-config.php
define( 'DISABLE_WP_CRON', true );
```

```bash
*/5 * * * * curl -s https://YOUR-DOMAIN/wp-cron.php?doing_wp_cron > /dev/null
```

### Recommended wp-config hardening

```php
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_DEBUG', false );
define( 'FORCE_SSL_ADMIN', true );
```

Also: HTTPS everywhere, a backup plugin/service, and an SMTP plugin. SEO plugins (Yoast / Rank Math) are optional – the theme's built-in SEO steps aside automatically when one is active.

## Local development

### Option A – Docker

```bash
docker compose up -d
```

```bash
docker compose run --rm cli sh /scripts/setup.sh
```

Site at http://localhost:8088, admin `admin` / `$ARKAN_ADMIN_PASS` (default `arkan-dev-admin`, local only).

### Option B – XAMPP / any local PHP + MariaDB (used to build and test this release)

1. Create a database (e.g. `arkan_metal`, `utf8mb4_unicode_520_ci`).
2. Put a WordPress copy somewhere (e.g. `.local/wordpress`, git-ignored) and link its `wp-content` to this repo's `wp-content` (Windows: `mklink /J .local\wordpress\wp-content wp-content`).
3. Configure `wp-config.php` (`WPLANG` = `ar`, `WP_DEBUG` + `WP_DEBUG_LOG` on), run the WordPress installer, then follow steps 2–5 of the production install.
4. Serve with PHP's built-in server and a router that maps pretty permalinks to `index.php`:

```bash
php -S localhost:8088 -t .local/wordpress .local/router.php
```

## Roles & access

| Role | Can |
|---|---|
| Visitor | Browse marketplace, prices, traders, news; send inquiries; report; WhatsApp/phone contact |
| تاجر (`arkan_trader`) – all 6 business types | Front-end dashboard only: profile, listings (create/edit/pause/renew/delete), inquiries inbox, saved listings, favorite traders, verification request, notifications. No wp-admin access. |
| مشرف السوق (`arkan_moderator`) | Approve/reject listings and traders, verify, suspend, featured listings, reports |
| محرر الأسعار والأخبار (`arkan_market_editor`) | Prices, price sources, market news |
| Administrator | Everything + settings and audit log |

Listing statuses: Pending → Approved (published) / Rejected; Approved → Paused (by owner) / Expired (cron) / Suspended.

## What is deliberately *not* in this release

* No payment processing, escrow or online orders.
* No real-time price feed is connected. The engine is ready (JSON API sources, scheduled fetch, manual entry, history), but a provider and its licence must be chosen by the business. The site never shows a "live" label unless a source flagged as real-time delivered a fresh quote.
* Verification documents are not uploaded through the site (they would be private documents in a public uploads folder). Traders submit CR / tax-card numbers; the team verifies offline.
* The homepage hero uses a styled gradient until a licensed industrial photo is set in Settings.
