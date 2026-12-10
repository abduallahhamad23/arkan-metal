# Security & Testing

## Security measures

| Area | Measure |
|---|---|
| CSRF | Every front-end form posts to `admin-post.php` with its own nonce (`_am_nonce`, action-specific); admin forms use `check_admin_referer`; AJAX toggles use the `arkan_ajax` nonce. |
| Spam / bots | Hidden honeypot field + HMAC-signed timestamp (form must be ≥3 s and ≤24 h old). No CAPTCHA dependency. |
| Rate limiting | Per-IP transient limiter on login, registration, inquiries, reports and contact form. |
| Authorization | Custom capabilities per area (`arkan_trade`, `arkan_moderate`, `arkan_manage_prices`, `arkan_manage_settings`); CPTs use custom capability types + `map_meta_cap`; listing actions check ownership. Traders are redirected out of wp-admin (`admin-post.php`/`async-upload.php` excepted) and have no admin bar. |
| Accounts | Suspended accounts cannot authenticate and all their sessions are destroyed; their listings are paused (and restored on unsuspend). Login redirects are restricted to the site (`wp_safe_redirect`). |
| Privacy | Pending / paused / rejected / expired listings and non-public profiles return 404 to everyone except owner and moderators (front end, `wp/v2` and `arkan/v1` REST). CR / tax numbers, contact e-mail and the dashboard are never public. `wp/v2/users` is disabled for guests. Private pages (account, add listing, login, register) are `noindex` and excluded from the sitemap. |
| Output | All output escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); inputs sanitized per field type; Arabic text stored as `utf8mb4`. |
| Uploads | Images only: extension + real MIME (`wp_check_filetype_and_ext`) + `getimagesize`; size and count limits from settings; randomized file names; attached to the listing. No document uploads. |
| SQL | Custom tables accessed only through `$wpdb->prepare` / `insert` / `update` / `delete`. |
| Outbound HTTP | Price providers are fetched with `wp_safe_remote_get` (blocks private/loopback addresses → no SSRF). API keys are stored server-side, never rendered back in admin or public output. |
| Price integrity | No seeded or generated prices; future-dated and non-positive prices rejected; "live" only for real-time sources with fresh quotes, auto-downgraded to "updated" and then "stale". Every manual change and deletion is in the audit log. |
| Audit log | Moderation, verification, suspension, price entry/deletion, source changes and settings changes are recorded with user, IP and time. |

## Test results (local, WordPress 6.9.1 / PHP 8.0.30 / MariaDB 10.4)

All PHP files pass `php -l`; `debug.log` stays empty after crawling every public and private page.

| Area | Test | Result |
|---|---|---|
| RTL | 13 templates (home, prices, market, aluminum, traders, news, about, contact, register, login, account, add listing, single listing) render `dir="rtl" lang="ar"` | ✅ |
| Responsive | Same 13 pages at 375 px: no horizontal overflow | ✅ |
| Registration | Trader sign-up → pending account, profile created, admin e-mailed, redirect to dashboard | ✅ |
| Moderation | Admin approves trader → profile published, notification + audit entry; trader cannot reach moderation (403) or wp-admin (redirect) | ✅ |
| Listings | Create sell offer + buy request → Pending → hidden from guests (404) → approved → public with 30-day expiry | ✅ |
| Listing actions | Pause / resume / renew from dashboard | ✅ |
| Expiry | Cron marks expired listing `am_expired` and notifies the owner | ✅ |
| Uploads | Real JPEG accepted and set as thumbnail; fake `.jpg` rejected, nothing written | ✅ |
| Search & filters | type, category (incl. children), governorate, min quantity, Arabic keyword, price range (excludes negotiable), verified only, sort latest / price / quantity; aluminum page & category archive | ✅ |
| REST | `arkan/v1/listings` filters + paging headers; `wp/v2` leaks no phone / CR / WhatsApp meta; `wp/v2/users` 404 for guests | ✅ |
| Inquiry | Valid inquiry stored for the seller, HTML stripped, seller notified, visible in dashboard inbox | ✅ |
| Anti-spam | Too-fast submit, filled honeypot → rejected; bad nonce → forbidden | ✅ |
| Report | Guest report stored as open, visible in admin Reports | ✅ |
| Save / favorite | AJAX toggles work for logged-in user; guest gets login URL; bad nonce rejected; items listed in dashboard | ✅ |
| Verification | Request stored; admin verify → badge on profile/directory, `verified=1` filter matches; CR number not on public profile | ✅ |
| Suspension | Sessions destroyed, login refused, profile + listings hidden; unsuspend restores profile and only suspension-paused listings | ✅ |
| WhatsApp | `wa.me/20XXXXXXXXXX?text=…` (Egyptian 01x numbers normalized), `tel:+20…` links | ✅ |
| Admin | All 8 ARKAN admin screens + CPT lists + listing editor render without notices | ✅ |
| Prices – manual | Admin bulk entry (labeled local test records) → cards, ticker, REST snapshot, daily/weekly change; future date and negative values rejected; trader posting to the handler → 403 | ✅ |
| Prices – conversion | USD/ton → EGP/kg in history uses the FX rate valid at each point's time | ✅ |
| Prices – API | Mocked provider: value × multiplier stored as live + verified; HTTP 500, invalid JSON, missing path, negative and non-numeric values logged as errors; loopback URL refused; key not exposed | ✅ |
| Prices – freshness | Live quote → "محدّث" after 3 h → "آخر سعر متاح" (stale) after threshold | ✅ |
| Prices – empty | With no records: every card shows "لا يوجد سعر موثّق بعد", ticker says no published prices, REST returns `price: null` | ✅ |
| SEO | Titles/descriptions, Open Graph, JSON-LD (Organization, WebSite, Product/Offer); sitemap lists pages, listings, traders, categories, governorates and excludes private pages and users | ✅ |

All test price records were deleted after testing; the database contains **no prices**.

## Manual checklist before go-live

- [ ] HTTPS, `DISALLOW_FILE_EDIT`, `WP_DEBUG` off, strong admin passwords / 2FA plugin.
- [ ] SMTP configured; send a test registration and inquiry.
- [ ] Real cron enabled (see README).
- [ ] Settings filled (phone, WhatsApp, email, socials); check WhatsApp buttons on a phone.
- [ ] Price provider chosen and licensed, or market team trained on manual entry; FX instrument populated.
- [ ] Terms & Privacy text replaced by legal-approved content.
- [ ] Hero image uploaded (licensed photo).
- [ ] Settings → Reading: "Discourage search engines" **unchecked**.
- [ ] Remove test users/listings created during UAT.
