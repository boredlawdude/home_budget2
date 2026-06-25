# Per-Household Database Isolation

This app now supports one isolated MySQL database per household.

## Modes

- `DB_TENANCY_MODE=single` (default): all requests use `DB_NAME`.
- `DB_TENANCY_MODE=host`: DB name is resolved per request host.

Resolution order in `host` mode:

1. Exact host mapping via `DB_HOST_MAP`.
2. Subdomain-derived DB name using `DB_NAME_PREFIX` (+ optional `DB_TENANCY_BASE_DOMAIN`).
3. Fallback to `DB_NAME`.

## Env Configuration

Example:

```ini
DB_TENANCY_MODE=host
DB_NAME=household_budget
DB_NAME_PREFIX=household_budget_
DB_TENANCY_BASE_DOMAIN=homebalance.app
DB_HOST_MAP=smith.homebalance.app:household_budget_smith,jones.homebalance.app:household_budget_jones
```

## Provision a Household

Use the script:

```bash
scripts/provision_household.sh <tenant_key> <db_admin_user> <db_admin_pass> [mysql_host]
```

Or use the interactive UI wrapper:

```bash
scripts/provision_household_ui.sh
```

Example:

```bash
scripts/provision_household.sh smith root 'SuperSecret!' 127.0.0.1
```

The script will:

1. Create `household_budget_<tenant_key>`.
2. Create/update `hb_<tenant_key>` app DB user.
3. Grant app-level privileges to that DB only.
4. Import `schema.sql` into the new DB.

After provisioning, local URLs are:

```text
http://<tenant>.127.0.0.1.nip.io/seed_admin.php
http://<tenant>.127.0.0.1.nip.io/login.php
```

## Suggested Rollout

1. Set `DB_TENANCY_MODE=host`.
2. Start with explicit `DB_HOST_MAP` entries for each customer host.
3. Point each customer domain/subdomain to this app.
4. Provision each household before onboarding users.

## Security Notes

- Keep DB app users scoped to one DB only.
- Do not reuse one DB user across all households.
- Back up each household DB independently.
