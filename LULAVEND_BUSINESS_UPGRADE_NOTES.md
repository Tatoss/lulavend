# LulaVend Business Feature Upgrade

Added:
- Agent commission reports (`admin/agent-commissions.php`)
- Daily/monthly sales dashboard and revenue analytics charts (`admin/index.php`, `admin/sales-dashboard.php`)
- Low wallet balance warning on the customer dashboard
- Downloadable PDF receipts for airtime, data, electricity, DStv and SMS (`app/receipt-download.php`)
- Customer support ticket/chat screen (`app/support.php`)
- Admin support reply dashboard (`admin/support.php`)
- API/service uptime status panel (`admin/service-status.php`)
- Advanced transaction search by reference, phone, meter/account, user name or email (`admin/transactions.php`)
- Failed transaction recovery tools with retry, mark-success and wallet refund audit log (`admin/failed-transactions.php`)

For existing live deployments, run:
1. `database/ozow_wallet_migration.sql`
2. `database/business_features_migration.sql`

The app also attempts to create the new business tables automatically through `includes/business_features.php`, but cPanel hosts sometimes block DDL from PHP, so running the SQL manually is recommended.
