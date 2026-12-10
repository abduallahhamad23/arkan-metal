# ARKAN METAL – Full site package / حزمة الموقع الكاملة

This ZIP is a complete WordPress site (WordPress core + Arabic language + ARKAN METAL plugin and theme).
Upload it, run the normal WordPress installer, and the platform is set up automatically.

هذه الحزمة موقع ووردبريس كامل (ووردبريس + اللغة العربية + إضافة وقالب أركان ميتال). ارفعها على الاستضافة، شغّل معالج التثبيت المعتاد، وسيتم تجهيز المنصة تلقائيًا.

---

## Requirements / المتطلبات

* PHP **8.0+** (8.1–8.3 recommended), MySQL **5.7+** or MariaDB **10.4+**
* Apache (an `.htaccess` is included) or Nginx (see below)
* HTTPS certificate on the domain
* PHP extensions: `mysqli`, `gd` or `imagick`, `mbstring`, `json`, `curl`, `zip`

## Install / خطوات التثبيت

1. **Create a database** in your hosting panel (cPanel → MySQL Databases): database name, user, password, and give the user *All privileges*. Use collation `utf8mb4_unicode_ci` (or `utf8mb4_unicode_520_ci`).
   **أنشئ قاعدة بيانات** من لوحة الاستضافة واحفظ اسمها واسم المستخدم وكلمة المرور.
2. **Upload** the *contents* of the `arkan-metal-site` folder to the site root (`public_html`), or upload the ZIP and extract it there with the File Manager. Make sure `.htaccess` was uploaded (it is a hidden file).
   **ارفع محتويات** مجلد `arkan-metal-site` إلى جذر الموقع `public_html`.
3. Open `https://your-domain.com/` – the WordPress installer starts in Arabic.
   افتح رابط الموقع وسيبدأ معالج التثبيت بالعربية.
4. Enter the database details (host is usually `localhost`), then the **site title**, **admin username**, a **strong password**, and **admin email**.
   أدخل بيانات قاعدة البيانات، ثم اسم الموقع واسم المدير وكلمة مرور قوية والبريد الإلكتروني.
5. Click **Install**. When it finishes, the site is ready:
   عند الانتهاء يكون الموقع جاهزًا:
   * Arkan Metal theme + Arkan Core plugin active / القالب والإضافة مفعّلان
   * Arabic, Cairo timezone, pretty permalinks / العربية وتوقيت القاهرة وروابط دائمة
   * Pages: Home, Prices, Aluminum market, About, Contact, Register, Login, Account, Add listing, Terms, Privacy
   * 15 market categories, 27 governorates, 11 price instruments (**no prices** until you add them / لا توجد أسعار حتى تضيفها)
   * WordPress sample post/page removed

## After install / بعد التثبيت

Log in at `/wp-admin` and go to **أركان ميتال**:

1. **الإعدادات**: phone, WhatsApp, email, address, social links, hero image, listing duration, auto-approval.
2. **تحديث الأسعار**: enter prices manually, or **مصادر الأسعار** to connect a price API (see `docs/API-INTEGRATION.md`).
3. **Settings → Reading**: make sure *Discourage search engines* is **unchecked** when you go live.
4. Replace the text of the **Terms** and **Privacy** pages with your legal text.
5. Install an **SMTP** plugin (e.g. WP Mail SMTP) so registration, approval and inquiry emails are delivered.
6. Staff accounts: **Users → Add New** with role *مشرف السوق* (moderation) or *محرر الأسعار والأخبار* (prices & news).

## Production hardening / تأمين الموقع

Add to `wp-config.php` (above `/* That's all, stop editing! */`):

```php
define( 'DISALLOW_FILE_EDIT', true );
define( 'FORCE_SSL_ADMIN', true );
define( 'DISABLE_WP_CRON', true );   // only if you add the real cron below
```

Real cron (cPanel → Cron Jobs, every 5 minutes):

```bash
wget -q -O - https://your-domain.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

Also: regular backups, a security plugin or WAF, and keep WordPress updated.

## Nginx

```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}
```

## Files in this package

* WordPress core (6.9.1)
* `wp-content/plugins/arkan-core` – platform logic
* `wp-content/themes/arkan-metal` – Arabic RTL theme
* `wp-content/mu-plugins/arkan-auto-setup.php` – one-time setup after install (safe to delete afterwards)
* `wp-content/languages` – Arabic translations for WordPress
* `.htaccess` – Apache rewrite rules
* `docs/` – architecture, price API integration, security & testing
