# LulaVend Wallet & Mobile UX Upgrade

Added:
- Wallet statement PDF download from app/wallet.php.
- Wallet top-up filters by date and status.
- Transaction filters by service and status.
- Admin manual wallet credit/debit adjustments with audit trail.
- Ozow webhook logging, duplicate event detection, signature validation and retry tracking.
- Admin Ozow webhook log viewer.
- Toast notifications, loading button states, skeleton loading placeholder and upgraded empty states.
- Biometric-style 4-digit app PIN setup/unlock pages for mobile app builds.

Run database/ozow_wallet_migration.sql on existing installations if the auto-table creation does not run because of hosting permissions.
