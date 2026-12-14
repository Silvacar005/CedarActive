#!/usr/bin/env bash
set -euo pipefail

if [[ ! -f .env.test ]]; then
  echo "Missing .env.test"
  exit 2
fi

set -a
source .env.test
set +a

if [[ "${DB_NAME:-}" != "cedaractive_test" ]]; then
  echo "SAFETY STOP: DB_NAME must be cedaractive_test"
  exit 3
fi

if ! command -v mysql >/dev/null 2>&1; then
  echo "mysql client is required"
  exit 4
fi

tmpdir=$(mktemp -d)
trap 'rm -rf "$tmpdir"' EXIT

sed \
  -e 's/CREATE DATABASE IF NOT EXISTS cedaractive/CREATE DATABASE IF NOT EXISTS cedaractive_test/' \
  -e 's/USE cedaractive;/USE cedaractive_test;/' \
  database/schema.sql > "$tmpdir/schema.sql"

sed 's/USE cedaractive;/USE cedaractive_test;/' database/seed.sql > "$tmpdir/seed.sql"

mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --password="$DB_PASSWORD" --ssl-mode=VERIFY_IDENTITY "$DB_NAME" < "$tmpdir/schema.sql"
mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --password="$DB_PASSWORD" --ssl-mode=VERIFY_IDENTITY "$DB_NAME" < "$tmpdir/seed.sql"
