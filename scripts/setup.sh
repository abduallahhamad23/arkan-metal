#!/bin/sh
# One-shot local installer (runs inside the wp-cli container):
#   docker compose run --rm cli sh /scripts/setup.sh
# Admin credentials are local-dev only; change them for any shared environment.
set -e
cd /var/www/html

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="http://localhost:8088" --title="أركان ميتال" \
    --admin_user=admin --admin_password="${ARKAN_ADMIN_PASS:-arkan-dev-admin}" \
    --admin_email=admin@example.test --skip-email
fi

wp language core install ar --activate || true
wp option update timezone_string "Africa/Cairo"
wp option update date_format "j F Y"
wp option update blogdescription "سوق المعادن في مكان واحد"
wp rewrite structure '/%postname%/' --hard

wp theme activate arkan-metal
wp plugin activate arkan-core
wp rewrite flush --hard

# Remove WordPress sample content.
wp post delete 1 --force 2>/dev/null || true
wp post delete 2 --force 2>/dev/null || true

echo "Done. Visit http://localhost:8088 (admin: /wp-admin)"
