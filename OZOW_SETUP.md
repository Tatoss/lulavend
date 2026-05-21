# LulaVend Ozow Wallet Top-up Integration

## What was added

- Customer wallet top-up now redirects to Ozow instead of instantly crediting a demo card payment.
- Ozow sandbox/test mode is enabled by default.
- Admin settings now include Ozow credentials:
  - Ozow Enabled
  - Ozow Mode: Sandbox or Live
  - Ozow Endpoint
  - Ozow Site Code
  - Ozow Private Key
  - Ozow API Key
  - Bank Reference Prefix
- New callback files:
  - `app/ozow-success.php`
  - `app/ozow-cancel.php`
  - `app/ozow-notify.php`
- New helper:
  - `includes/ozow_client.php`
- New migration:
  - `database/ozow_wallet_migration.sql`

## Files changed

- `app/wallet.php`
- `admin/settings.php`
- `database/lulavend_system (2).sql`

## Files added

- `includes/ozow_client.php`
- `app/wallet-topup-ozow.php`
- `app/ozow-success.php`
- `app/ozow-cancel.php`
- `app/ozow-notify.php`
- `database/ozow_wallet_migration.sql`

## Setup steps

1. Upload the updated files to your hosting.
2. Go to Admin > Settings.
3. Scroll to Ozow Wallet Top-up.
4. Keep mode as `Sandbox / Test`.
5. Add your Ozow sandbox Site Code, Private Key and API Key.
6. Test from the customer app: Wallet > Top Up Wallet with Ozow.

## Existing database installs

Run `database/ozow_wallet_migration.sql` on existing live/staging databases. The PHP helper also attempts to create/migrate the required wallet columns automatically, but running the SQL migration is recommended.

## Important live-mode note

In sandbox mode, the wallet can be credited on Ozow's success redirect so testing works even when your local/staging NotifyUrl is not publicly reachable. In live mode, the system waits for Ozow's server-to-server NotifyUrl before crediting the wallet.
