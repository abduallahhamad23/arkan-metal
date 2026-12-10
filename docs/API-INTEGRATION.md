# Price Engine & API Integration

## Principles

1. **No generated prices.** The platform never invents, interpolates or "demo-fills" a price. An instrument without records shows "لا يوجد سعر موثّق بعد".
2. Every record stores **source, source URL, timestamp, data type and verification status**, and every card shows them.
3. "مباشر" (live) is only displayed when the source is flagged *real-time* and the quote is younger than 2× its fetch interval.
4. Egyptian local and scrap prices are **indicative** (`verification = indicative`) and the UI says they are not contract prices.

## Data model

* **Instrument** (`metal_price` post): metal, market, currency, unit, source id, JSON path, multiplier, invert flag, "show on homepage".
* **Record** (`wp_arkan_price_records`): one row per observation → full history for charts and daily/weekly/monthly change.

## Adding a JSON API source

Admin → أركان ميتال → مصادر الأسعار → "إضافة مصدر API".

| Field | Meaning |
|---|---|
| ID | machine id, e.g. `metals_dev` |
| Display name | shown to visitors as the source |
| API URL | endpoint; `{key}` is replaced by the API key (URL-encoded) |
| Auth header + key | optional header auth (e.g. `x-access-token`). The key is stored in options and never rendered back. |
| Interval | minutes between fetches (cron runs every 15 min) |
| Real-time | allow the "مباشر" badge |
| Verified | records are stored with `verification = verified` |
| Public URL | attribution link shown on cards |

Then edit each instrument (أركان ميتال → مؤشرات الأسعار) and set **source** + **JSON path** (+ multiplier / invert). Use "جلب الآن" to test; errors appear in the sources table.

### Example – provider returning `{"rates":{"XAU":0.000384,"USD":1}}` (USD base, metal per USD)

* Instrument "الذهب – السعر العالمي" (USD / ounce): path `rates.XAU`, **invert** ✓ (1 ÷ 0.000384 = 2604 USD/oz).

### Example – provider returning `{"metals":{"aluminum":2510.5,"copper":9430}}` in USD/ton

* "الألومنيوم – بورصة لندن": path `metals.aluminum`, multiplier 1.
* If the provider returns USD/kg, set multiplier `1000` to store USD/ton.

### FX (USD → EGP)

The instrument `fx_usd_egp` ("الدولار الأمريكي مقابل الجنيه", unit `unit`) drives currency conversion on the prices page. Connect it to an FX API (path e.g. `rates.EGP`) or enter the official rate manually. Without an FX record, currency conversion is disabled and the page says so. Current prices are converted with the latest FX record; history points are converted with the FX record that was valid at each point's time (`arkan_fx_rate_at()`), so old prices are not re-valued with today's rate.

### Gold 21K local

Local jewellery prices differ from spot × purity. Keep "ذهب عيار 21 – السوق المصري" as a manual/indicative instrument or connect a dedicated Egyptian gold-price provider.

## Manual updates

Admin → أركان ميتال → تحديث الأسعار: one row per instrument; fill only the prices you want to update, choose *استرشادي* or *موثّق من مصدر*, optional source URL and note, and the price time (future times are rejected). Records can be deleted (logged in the audit log).

Capability: `arkan_manage_prices` (Market Editor role or Administrator).

## REST API (`/wp-json/arkan/v1/`)

| Method & route | Auth | Description |
|---|---|---|
| `GET prices?metal=&market=` | public | Latest snapshot per instrument: price, unit label, change (vs previous / day / week / month), status, verification, source, `updated_at`, plus `fx` and a disclaimer |
| `GET prices/{id}/history?from=YYYY-MM-DD&to=&unit=ton\|kg\|gram\|ounce&currency=EGP\|USD` | public | Time series `[{t, v, type, source}]`; converted values flagged `converted: true` |
| `POST prices/{id}/records` `{price, recorded_at?, verification?, note?, source_url?}` | `arkan_manage_prices` (cookie + `X-WP-Nonce`, or Application Passwords) | Add a manual record from an external tool |
| `GET listings?type=&cat=&gov=&pmin=&pmax=&qmin=&condition=&verified=1&sort=latest\|price_asc\|qty_desc&page=&per_page=` | public | Approved listings (headers `X-WP-Total`, `X-WP-TotalPages`) |
| `GET meta` | public | Categories, governorates, units, metals, markets, business types |

Example (Application Password):

```bash
curl -u editor:APP_PASSWORD -X POST https://example.com/wp-json/arkan/v1/prices/123/records \
  -H "Content-Type: application/json" \
  -d '{"price": 41250, "verification": "indicative", "note": "متوسط أسعار تجار القاهرة"}'
```

## Extending with a custom provider (PHP)

For providers that are not simple JSON, hook a cron job and call the engine:

```php
add_action( 'arkan_fetch_prices', function () {
    $value = my_provider_fetch();               // your integration
    arkan_add_price_record( 123, array(
        'price'        => $value,
        'source_id'    => 'my_provider',        // must exist in Price Sources
        'data_type'    => 'updated',            // or 'live' for real-time feeds
        'verification' => 'verified',
    ) );
} );
```

Hook `arkan_price_recorded( $record_id, $instrument_id, $price )` fires after every insert (use it for Phase 2 price alerts).
