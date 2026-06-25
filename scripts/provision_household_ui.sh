#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROVISION_SCRIPT="$SCRIPT_DIR/provision_household.sh"

if [[ ! -x "$PROVISION_SCRIPT" ]]; then
  echo "Missing or non-executable: $PROVISION_SCRIPT"
  echo "Run: chmod +x scripts/provision_household.sh"
  exit 1
fi

echo "HomeBalance Household Provisioning UI"
echo "-------------------------------------"

read -r -p "Household key (example: smith): " TENANT_KEY
TENANT_KEY="${TENANT_KEY// /}"
if [[ -z "$TENANT_KEY" ]]; then
  echo "Household key is required."
  exit 1
fi

read -r -p "MySQL admin user [root]: " DB_ADMIN_USER
DB_ADMIN_USER="${DB_ADMIN_USER:-root}"

read -r -s -p "MySQL admin password: " DB_ADMIN_PASS
echo
if [[ -z "$DB_ADMIN_PASS" ]]; then
  echo "MySQL admin password is required."
  exit 1
fi

read -r -p "MySQL host [127.0.0.1]: " MYSQL_HOST
MYSQL_HOST="${MYSQL_HOST:-127.0.0.1}"

echo
echo "About to run:"
echo "  ./scripts/provision_household.sh $TENANT_KEY $DB_ADMIN_USER ******** $MYSQL_HOST"
read -r -p "Continue? [y/N]: " CONFIRM
CONFIRM="${CONFIRM,,}"
if [[ "$CONFIRM" != "y" && "$CONFIRM" != "yes" ]]; then
  echo "Cancelled."
  exit 0
fi

echo
"$PROVISION_SCRIPT" "$TENANT_KEY" "$DB_ADMIN_USER" "$DB_ADMIN_PASS" "$MYSQL_HOST"

echo
echo "Next steps:"
echo "  1) Open: http://$TENANT_KEY.127.0.0.1.nip.io/seed_admin.php"
echo "  2) Create first admin"
echo "  3) Sign in: http://$TENANT_KEY.127.0.0.1.nip.io/login.php"
