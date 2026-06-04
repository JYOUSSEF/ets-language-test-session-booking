#!/bin/sh
set -e

# Generate JWT keys if not present (needed when volume mount overwrites build artifacts)
mkdir -p config/jwt

if [ ! -f config/jwt/private.pem ]; then
    echo "Generating JWT keys..."
    openssl genpkey -algorithm RSA \
        -out config/jwt/private.pem \
        -pkeyopt rsa_keygen_bits:4096 \
        -pass pass:${JWT_PASSPHRASE}

    openssl rsa \
        -pubout \
        -in config/jwt/private.pem \
        -out config/jwt/public.pem \
        -passin pass:${JWT_PASSPHRASE}

    echo "JWT keys generated."
fi

# Re-run autoloader in case vendor is a fresh named volume
if [ ! -f vendor/autoload.php ]; then
    echo "Running composer install..."
    composer install --no-scripts --prefer-dist
    composer dump-autoload --optimize
fi

# Ensure cache/var dirs are writable
mkdir -p var/cache/dev var/log
chmod -R 777 var/

# Clear and warm up Symfony cache (generates hydrators/proxies)
php bin/console cache:clear 2>/dev/null || true
php bin/console cache:warmup 2>/dev/null || true

# Apply MongoDB indexes (unique constraints, etc.)
echo "Updating MongoDB schema (indexes)..."
php bin/console doctrine:mongodb:schema:update 2>/dev/null || true

exec "$@"
