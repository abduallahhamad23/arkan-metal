# ARKAN METAL – Architecture & Data Model

## 1. Overview

```
wp-content/
├── plugins/arkan-core/        ← ALL business logic (theme-independent)
│   ├── arkan-core.php         bootstrap, asset loading
│   ├── includes/
│   │   ├── helpers.php        dictionaries, settings, phone/WhatsApp, rate-limit, anti-spam, audit, notifications
│   │   ├── install.php        DB tables, default terms, price instruments, pages, cron
│   │   ├── post-types.php     CPTs, taxonomies, custom statuses, REST-visible meta
│   │   ├── roles.php          roles & capabilities, wp-admin lockout, suspended-login block
│   │   ├── prices.php         price engine: sources, instruments, records, snapshots, conversion, API fetcher
│   │   ├── marketplace.php    listing data, search/filter/sort, front-end CRUD, image upload, expiry, moderation
│   │   ├── accounts.php       registration, login, profile, verification requests, trader moderation
│   │   ├── interactions.php   inquiries, reports, contact form, saved listings, favourite traders
│   │   ├── shortcodes.php     [arkan_register] [arkan_login] [arkan_dashboard] [arkan_listing_form] [arkan_contact_form]
│   │   ├── rest.php           arkan/v1 REST API
│   │   └── admin/             back-office screens + meta boxes
│   └── assets/                arkan.js (AJAX), admin.css
└── themes/arkan-metal/        ← presentation only (RTL-first)
    ├── functions.php, theme.json, inc/{template-tags,seo}.php
    ├── front-page.php, archive-*/single-*/taxonomy-* templates
    ├── page-templates/{prices,aluminum,about,contact}.php
    ├── template-parts/        listing/news/trader cards, ticker, market filters & results
    └── assets/{css,js,images}
```

* No WooCommerce: the platform connects traders; it does not sell inventory or process payments (spec §6).
* No ACF dependency: structured fields are native meta boxes + `register_post_meta`. Keys use the `_am_` prefix and are ACF-compatible if the team later prefers the ACF UI.
* Only external runtime dependency: Google Fonts (IBM Plex Sans Arabic). Charts are dependency-free SVG.

## 2. Custom post types

| CPT | Slug / archive | Purpose | Public |
|---|---|---|---|
| `marketplace_listing` | `/market/` · `/market/offer/{slug}` | Sell offers & buy requests | yes (approved only) |
| `trader_profile` | `/traders/` | One business profile per trader user | yes (approved only) |
| `metal_price` | — | A price **instrument** (metal × market × currency × unit × source) | no (admin only) |
| `market_news` | `/news/` | Editorial news & analysis (Gutenberg) | yes |

Custom post statuses: `am_rejected`, `am_expired`, `am_paused`, `am_suspended` (+ core `pending`, `publish`, `draft`).

Status mapping shown to users: Pending → `pending`, Approved → `publish`, Rejected → `am_rejected`, Expired → `am_expired`, Suspended → `am_suspended` / paused listings → `am_paused`.

## 3. Taxonomies

| Taxonomy | Attached to | Notes |
|---|---|---|
| `listing_category` (hierarchical) | listings, traders | 8 main categories + 7 aluminum sub-classes (white, coloured, sections, windows/doors, cans, industrial, production waste) |
| `governorate` | listings, traders | All 27 Egyptian governorates (seeded) |
| `news_topic` | news | Global markets, Egyptian industry, gold, iron & steel, aluminum, scrap, import/export |

## 4. Meta fields

**Listing** `_am_type` (sell|buy) · `_am_quantity` · `_am_unit` (ton|kg|piece|meter|lot) · `_am_price` · `_am_currency` (EGP|USD) · `_am_negotiable` · `_am_min_order` · `_am_condition` · `_am_delivery[]` · `_am_phone` · `_am_whatsapp` · `_am_gallery[]` · `_am_expires` (unix) · `_am_featured` · `_am_views` · `_am_seller_verified` (denormalised for filtering) · `_am_reject_reason`. Title, description, author, publish date are core fields.

**Trader profile** `_am_user_id` · `_am_business_type` · `_am_contact_name` · `_am_phone` · `_am_whatsapp` · `_am_email` (public) · `_am_cr_number` (**private**) · `_am_tax_card` (**private**) · `_am_verified` · `_am_verified_at` · `_am_verification_requested`. Logo = featured image.

**Price instrument** `_am_metal` · `_am_market` (egypt|international) · `_am_currency` · `_am_unit` (ton|kg|gram|ounce|unit) · `_am_source_id` · `_am_source_path` (JSON dot-path) · `_am_multiplier` · `_am_invert` · `_am_home`.

**User meta** `am_account_status` (pending|approved|rejected|suspended) · `am_profile_id` · `am_mobile` · `am_saved_listings[]` · `am_fav_traders[]`.

## 5. Custom tables

| Table | Purpose |
|---|---|
| `{prefix}arkan_price_records` | Every price observation: instrument, price, currency, unit, source id/name/URL, `data_type` (live/updated/manual), `verification` (verified/unverified/indicative), note, `recorded_at` (UTC), created_by. Indexed `(instrument_id, recorded_at)` → full history. |
| `{prefix}arkan_inquiries` | Buyer/seller inquiries (listing/profile) and contact-form messages |
| `{prefix}arkan_reports` | Reports on suspicious listings/traders with resolution workflow |
| `{prefix}arkan_notifications` | In-app notifications (also emailed) |
| `{prefix}arkan_audit_log` | Admin/moderator actions (approve, reject, verify, suspend, price add/delete, source/settings changes, admin logins, role changes) |

Options: `arkan_settings`, `arkan_price_sources`, `arkan_source_status`, `arkan_page_ids`, `arkan_db_version`.

## 6. Roles & capabilities

| Role | Key capabilities |
|---|---|
| `arkan_trader` (all 6 business types) | `read`, `arkan_trade`. **No wp-admin access**, no admin bar. Can only edit own listings (ownership checked server-side). |
| `arkan_moderator` | `arkan_moderate`, listing & profile CPT caps, `arkan_manage_taxonomies`, `upload_files` |
| `arkan_market_editor` | `arkan_manage_prices`, price & news CPT caps, `arkan_manage_taxonomies` |
| `administrator` | all of the above + `arkan_manage_settings` |

Business type (scrap trader, aluminum trader, factory, metal supplier, buyer, recycling company) is profile data, not a separate role — the permissions are identical, so one role keeps RBAC simple.

## 7. Key flows

* **Registration** → user (`arkan_trader`, status pending) + `trader_profile` (pending) → admin email → moderator approves → profile published, user notified, can publish listings. Auto-approve is a setting.
* **Listing** → front-end form → `pending` → moderator approve/reject (reason) → `publish` with expiry → hourly cron sets `am_expired` + notifies. Owner can edit, pause, resume, renew, delete (trash).
* **Prices** → instrument rows exist from install but have **no prices**. Records come only from (a) admin manual entry (labelled "سعر استرشادي"), or (b) a configured API source via 15-minute cron. "مباشر/Live" is shown only when the source is flagged real-time **and** the record is fresh. Old records (> `stale_hours`) are labelled "آخر سعر متاح".
* **Contact** → WhatsApp deep links (`wa.me` with pre-filled Arabic message), `tel:` links, inquiry form (stored + notification), report form.

## 8. Pages created on activation

Prices (`/prices/`), Aluminum market (`/aluminum-market/`), About, Contact, Register, Login, Account (`/account/`), Add listing (`/add-listing/`), Terms, Privacy, plus a static front page. IDs stored in `arkan_page_ids`.

## 9. Phase 2/3 hooks already in place

* `arkan_price_recorded` action → price alerts.
* `_am_featured` + admin "تمييز" → paid featured listings.
* Inquiries table → can be upgraded to threaded internal messaging.
* REST API `arkan/v1` → mobile app.
