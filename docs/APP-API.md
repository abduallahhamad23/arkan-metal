# ARKAN METAL – Mobile app API

The ARKAN app and the website share one WordPress database. If the app uses this API, both show the same data:
- accounts and trader profiles
- listings (moderated the same way)
- categories and activities
- global and local prices

Base URL: `https://YOUR-DOMAIN/wp-json/arkan/v1/`
Everything is JSON. Text is Arabic. Errors use this format:

```json
{ "code": "arkan_not_approved", "message": "حسابك قيد المراجعة…", "data": { "status": 403 } }
```

Show `message` to the user as it is.

## 1. Public endpoints (no login)

| Method & path | What it returns |
|---|---|
| `GET /config` | App setup data: the fields below |
| `GET /ticker` | Global prices in app order: aluminum, gold, silver, copper. Poll every 30–60 s. |
| `GET /prices?group=global` | Same as the ticker, with the full price snapshot |
| `GET /prices?group=local` | The 7 local aluminum products, in app order |
| `GET /prices/{id}/history?from=YYYY-MM-DD&to=YYYY-MM-DD&unit=kg&currency=USD` | Chart points for one product |
| `GET /listings?page=1&per_page=12&type=sell&cat=aluminum-scrap&gov=cairo&q=…` | Approved listings. Totals are in the `X-WP-Total` and `X-WP-TotalPages` headers. |
| `GET /listings/{id}` | One approved listing, with images and contact |
| `GET /traders?page=1&q=…` | Approved trader directory |

`GET /config` returns:
- `slogan`
- `activities`: the registration "النشاط" list (same as the app), as `[{key,label}]`
- `categories`: a tree of `[{slug,name,image,children:[…]}]`
- `governorates`, `units`, `conditions`, `delivery`
- `local_products` and `global_metals`: `[{key,label,image}]`
- `register_url` and `contact`

`image` is a picture URL, or `""` when no picture has been added (show your own icon then). Price items also carry `image`.

Build the app's pickers from `/config` rather than hard-coding them. Then a change on the website reaches the app with no app update.

A price item looks like this:
```json
{ "id": 12, "title": "الألومنيوم – بورصة لندن (LME)", "metal": "aluminum", "market": "international",
  "price": 2385.5, "currency": "USD", "unit": "ton", "unit_label": "دولار / طن",
  "change": 0.42, "status": "live", "status_label": "مباشر",
  "verification_label": "سعر بورصة رسمي", "updated_at": "2026-12-21T10:15:02+00:00",
  "source": "بورصة لندن للمعادن (LME) عبر metals.dev", "source_url": "https://metals.dev" }
```

- When no price exists yet, `price` is `null`. Show "بانتظار التحديث"; never show a made-up number.
- Show "مباشر" (live) only when `status` is `live`.

## 2. Signing in

The app uses the same accounts as the website.

1. Call `POST /auth/login` with `{"login": "email or username", "password": "…", "device": "Ahmed's iPhone"}`.
2. It returns `{"username": "...", "app_password": "abcd efgh ijkl mnop qrst uvwx"}`.
3. Save both in the phone's secure storage (Keychain or Keystore).
4. Send them on every signed-in request: `Authorization: Basic base64(username:app_password)`.
5. To sign out, call `POST /auth/logout`. It revokes that device's password.

Each phone gets its own password. A user or admin can also revoke one from the WordPress profile, under "Application Passwords".

Notes:
- The site must use **HTTPS**; WordPress refuses app passwords without it.
- Login attempts are rate-limited: 8 per 15 minutes.
- Suspended accounts are refused.

New accounts: open `register_url` in an in-app browser. Registration, terms acceptance and moderation then stay in one place.

## 3. Signed-in endpoints

| Method & path | Notes |
|---|---|
| `GET /me` | Account, `status` (pending / approved / suspended / rejected), `can_post`, trader profile |
| `GET /me/listings` | The user's own listings in every status |
| `POST /listings` | Create a listing. It follows the website's rules: an approved account is required, and it goes to moderation unless auto-approve is on. Returns 201 with the listing. |
| `POST /listings/{id}` | Update the user's own listing. Same fields as create. |
| `POST /listings/{id}/images` | Upload images as `multipart/form-data`, field `images[]`. The site's image count and size limits apply. |

Listing fields:

| Field | Value |
|---|---|
| `title` | At least 5 characters |
| `listing_type` | `sell` or `buy` |
| `category` | A category slug from `/config` |
| `governorate` | A governorate key from `/config` |
| `quantity` | Greater than 0 |
| `unit` | A unit key |
| `price` | 0 means negotiable |
| `currency` | `EGP` or `USD` |
| `negotiable` | |
| `min_order` | |
| `condition` | |
| `delivery[]` | |
| `phone`, `whatsapp` | |
| `description` | |
| `duration` | Days, 7 to 90 |

Writes are rate-limited to 20 per hour.

## 4. Prices: where they come from

- **Global (top bar):** aluminum and copper (LME), gold and silver (world spot price, per troy ounce), all from **metals.dev**, configured in *ARKAN → مصادر الأسعار → metals.dev*.
  - Paste the API key there and tick "مفعّل".
  - LME prices need a metals.dev plan that includes "LME Metal Prices" (the Gold plan, as of Dec 2026).
  - With the interval set to 1 minute, the site asks the provider at most once a minute, about 43,000 requests a month.
- **Local (aluminum):** prices are entered by the ARKAN team in *ARKAN → تحديث الأسعار*.

## 5. Quick test

```powershell
curl https://YOUR-DOMAIN/wp-json/arkan/v1/config
```
