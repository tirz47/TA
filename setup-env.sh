#!/bin/bash
if [ -n "$DATABASE_URL" ]; then
    if ! grep -q "^DATABASE_URL=" .env 2>/dev/null; then
        echo "" >> .env
        echo "DATABASE_URL=$DATABASE_URL" >> .env
    else
        sed -i "s|^DATABASE_URL=.*|DATABASE_URL=$DATABASE_URL|" .env
    fi
fi

if [ -n "$PGHOST" ]; then
    if ! grep -q "^PGHOST=" .env 2>/dev/null; then
        echo "PGHOST=$PGHOST" >> .env
    else
        sed -i "s|^PGHOST=.*|PGHOST=$PGHOST|" .env
    fi
fi

if [ -n "$PGPORT" ]; then
    if ! grep -q "^PGPORT=" .env 2>/dev/null; then
        echo "PGPORT=$PGPORT" >> .env
    else
        sed -i "s|^PGPORT=.*|PGPORT=$PGPORT|" .env
    fi
fi

if [ -n "$PGUSER" ]; then
    if ! grep -q "^PGUSER=" .env 2>/dev/null; then
        echo "PGUSER=$PGUSER" >> .env
    else
        sed -i "s|^PGUSER=.*|PGUSER=$PGUSER|" .env
    fi
fi

if [ -n "$PGPASSWORD" ]; then
    if ! grep -q "^PGPASSWORD=" .env 2>/dev/null; then
        echo "PGPASSWORD=$PGPASSWORD" >> .env
    else
        sed -i "s|^PGPASSWORD=.*|PGPASSWORD=$PGPASSWORD|" .env
    fi
fi

if [ -n "$PGDATABASE" ]; then
    if ! grep -q "^PGDATABASE=" .env 2>/dev/null; then
        echo "PGDATABASE=$PGDATABASE" >> .env
    else
        sed -i "s|^PGDATABASE=.*|PGDATABASE=$PGDATABASE|" .env
    fi
fi

sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|" .env
sed -i "s|^SESSION_DRIVER=.*|SESSION_DRIVER=database|" .env
sed -i "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|" .env
sed -i "s|^CACHE_STORE=.*|CACHE_STORE=file|" .env

sed -i "s|^MAIL_SCHEME=.*|MAIL_SCHEME=|" .env
sed -i "s|^APP_TIMEZONE=.*|APP_TIMEZONE=Asia/Jakarta|" .env
sed -i "s|^APP_ENV=.*|APP_ENV=production|" .env
