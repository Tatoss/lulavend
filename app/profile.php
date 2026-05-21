<?php require_once '../includes/auth.php'; require_once '../config/db.php'; require_once '../includes/functions.php'; require_once '../includes/ozow_client.php'; ozowEnsureTables($pdo); $user=fetchUser($pdo); $pinStmt=$pdo->prepare('SELECT enabled FROM app_user_pins WHERE user_id=? LIMIT 1'); $pinStmt->execute([currentUserId()]); $pinRow=$pinStmt->fetch(); $initials=strtoupper(implode('',array_map(fn($w)=>$w[0],explode(' ',$user['full_name'])))); $initials=substr($initials,0,2); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Profile | LulaVend</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app-body">

<?php include '../includes/app_nav.php'; ?>

<div class="app-main-wrap">

<div class="profile-hero">
  <div class="profile-avatar-lg"><?= e($initials) ?></div>
  <div class="profile-name"><?= e($user['full_name']) ?></div>
  <span class="profile-badge"><?= e(ucfirst($user['role'])) ?></span>
</div>

<div class="profile-info-card">
  <div class="profile-row">
    <span class="profile-row-label">Full Name</span>
    <span class="profile-row-value"><?= e($user['full_name']) ?></span>
  </div>
  <div class="profile-row">
    <span class="profile-row-label">Email</span>
    <span class="profile-row-value" style="font-size:13px;"><?= e($user['email']) ?></span>
  </div>
  <div class="profile-row">
    <span class="profile-row-label">Role</span>
    <span class="profile-row-value"><?= e(ucfirst($user['role'])) ?></span>
  </div>
  <?php if($user['agent_code']): ?>
  <div class="profile-row">
    <span class="profile-row-label">Agent Code</span>
    <span class="profile-row-value" style="font-family:monospace;letter-spacing:1px;"><?= e($user['agent_code']) ?></span>
  </div>
  <?php endif; ?>
  <div class="profile-row">
    <span class="profile-row-label">Wallet Balance</span>
    <span class="profile-row-value" style="color:var(--app-accent);"><?= money($user['wallet_balance']) ?></span>
  </div>
</div>

<div class="profile-info-card">
  <div class="wallet-card-heading"><div class="wallet-card-icon"><i class="bi bi-fingerprint"></i></div><div><div class="wallet-card-title">Biometric-style App PIN</div><div class="wallet-card-subtitle">Set a 4-digit PIN for the mobile app unlock screen.</div></div></div>
  <form method="POST" action="pin-save.php" class="d-flex gap-2" data-loading-text="Saving PIN...">
    <?= csrf_field() ?>
    <input name="pin" type="password" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" class="app-input" placeholder="4-digit PIN" required>
    <button class="app-btn-primary" style="width:auto;padding:0 18px;">Save</button>
  </form>
  <?php if(!empty($pinRow['enabled'])): ?><form method="POST" action="pin-save.php" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="disable"><button class="btn btn-sm btn-outline-danger rounded-pill">Disable PIN</button></form><?php endif; ?>
</div>

<a href="../logout.php" class="app-btn-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a>


</div><!-- /.app-main-wrap -->
</body>
</html>
