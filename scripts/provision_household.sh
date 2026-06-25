#!/usr/bin/env bash
set -euo pipefail

# Usage:
#   scripts/provision_household.sh <tenant_key> <db_admin_user> <db_admin_pass> [mysql_host]
# Example:
#   scripts/provision_household.sh smith root 'SuperSecret!' 127.0.0.1

if [[ $# -lt 3 ]]; then
  echo "Usage: $0 <tenant_key> <db_admin_user> <db_admin_pass> [mysql_host]"
  exit 1
fi

TENANT_KEY="$1"
DB_ADMIN_USER="$2"
DB_ADMIN_PASS="$3"
MYSQL_HOST="${4:-127.0.0.1}"

APP_DB_PREFIX="household_budget_"
APP_DB_USER_PREFIX="hb_"

RUNTIME_DB_USER=""
RUNTIME_DB_USER_HOSTS="127.0.0.1 localhost"
if [[ -f ".env" ]]; then
  RUNTIME_DB_USER="$(grep -E '^DB_USER=' .env | head -n 1 | cut -d'=' -f2- | sed -E 's/^"|"$//g')"
fi

SAFE_TENANT_KEY="$(echo "$TENANT_KEY" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9_]+/_/g' | sed -E 's/^_+|_+$//g')"
if [[ -z "$SAFE_TENANT_KEY" ]]; then
  echo "Invalid tenant_key after sanitization. Use letters, numbers, underscore, dash."
  exit 1
fi

DB_NAME="${APP_DB_PREFIX}${SAFE_TENANT_KEY}"
APP_DB_USER="${APP_DB_USER_PREFIX}${SAFE_TENANT_KEY}"
# Generate a policy-friendly password: upper/lower/digit/symbol + random tail.
APP_DB_PASS="Hb!9$(openssl rand -base64 36 | tr -dc 'A-Za-z0-9!@#%^*_-.' | cut -c1-28)"

echo "Creating isolated household database and app user..."
echo "  tenant: $SAFE_TENANT_KEY"
echo "  db:     $DB_NAME"
echo "  user:   $APP_DB_USER"

mysql -h "$MYSQL_HOST" -u "$DB_ADMIN_USER" -p"$DB_ADMIN_PASS" <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS '$APP_DB_USER'@'%' IDENTIFIED BY '$APP_DB_PASS';
ALTER USER '$APP_DB_USER'@'%' IDENTIFIED BY '$APP_DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP
  ON \`$DB_NAME\`.* TO '$APP_DB_USER'@'%';
FLUSH PRIVILEGES;
SQL

if [[ -n "$RUNTIME_DB_USER" ]]; then
  for host in $RUNTIME_DB_USER_HOSTS; do
    mysql -h "$MYSQL_HOST" -u "$DB_ADMIN_USER" -p"$DB_ADMIN_PASS" <<SQL
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON \`$DB_NAME\`.* TO '$RUNTIME_DB_USER'@'$host';
FLUSH PRIVILEGES;
SQL
  done
fi

# Import schema into the target DB, ignoring schema-level CREATE/USE directives.
awk '
BEGIN { skip_create_db = 0 }
{
  upper = toupper($0)

  if (skip_create_db == 0 && upper ~ /^CREATE DATABASE IF NOT EXISTS /) {
    skip_create_db = 1
    next
  }

  if (skip_create_db == 1) {
    if ($0 ~ /;/) {
      skip_create_db = 0
    }
    next
  }

  if (upper ~ /^USE /) {
    next
  }

  print $0
}
' schema.sql | mysql -h "$MYSQL_HOST" -u "$DB_ADMIN_USER" -p"$DB_ADMIN_PASS" "$DB_NAME"

echo
echo "Provisioning complete. Add this mapping to .env if using host mode:"
echo "  DB_HOST_MAP=...,$SAFE_TENANT_KEY.homebalance.app:$DB_NAME"
echo
echo "Household app credentials:"
echo "  DB_HOST=$MYSQL_HOST"
echo "  DB_NAME=$DB_NAME"
echo "  DB_USER=$APP_DB_USER"
echo "  DB_PASS=$APP_DB_PASS"
if [[ -n "$RUNTIME_DB_USER" ]]; then
  echo
  echo "Runtime app DB user granted for this DB:"
  echo "  DB_USER=$RUNTIME_DB_USER (hosts: $RUNTIME_DB_USER_HOSTS)"
fi
