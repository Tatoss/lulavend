<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/business_features.php';
lvEnsureBusinessTables($pdo);
$user = fetchUser($pdo);
$c = $pdo->prepare('SELECT COUNT(*) total FROM transactions WHERE user_id=?');
$c->execute([currentUserId()]);
$totalTx = $c->fetch()['total'];
$r = $pdo->prepare('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 5');
$r->execute([currentUserId()]);
$recent = $r->fetchAll();
$initials = strtoupper(implode('', array_map(fn($w)=>$w[0], explode(' ', $user['full_name']))));
$initials = substr($initials, 0, 2);

function txIcon($type) {
  $map = ['electricity'=>'bi-lightning-charge-fill tx-icon-electricity','airtime'=>'bi-phone-fill tx-icon-airtime','data'=>'bi-wifi tx-icon-data','dstv'=>'bi-tv-fill tx-icon-dstv','sms'=>'bi-chat-dots-fill tx-icon-airtime'];
  return $map[strtolower($type)] ?? 'bi-arrow-left-right tx-icon-default';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>LulaVend</title>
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

<!-- Header -->
<div class="app-header">
  <div class="app-header-top">
    <div class="app-header-brand">
      <img src="../assets/img/logo.png" alt="LulaVend logo" class="app-header-logo" loading="eager">
      <div class="app-header-greeting">
      <small>Welcome back 👋</small>
      <h4><?= e($user['full_name']) ?></h4>
      </div>
    </div>
    <div class="app-header-actions">
      <a href="profile.php" class="app-header-avatar"><?= e($initials) ?></a>
      <a href="../logout.php" class="app-logout-btn">Logout</a>
    </div>
  </div>

  <!-- Balance Slider -->
  <div class="balance-slider-wrap">
    <div class="balance-slider" id="balanceSlider">
      <div class="balance-slide">
        <div class="balance-slide-label">Wallet Balance</div>
        <div class="balance-slide-amount"><?= money($user['wallet_balance']) ?></div>
        <div class="balance-slide-meta">
          <?= (int)$totalTx ?> transactions completed
          <?php if($user['role']==='agent'): ?>• <span><?= e(ucfirst($user['role'])) ?></span><?php endif; ?>
        </div>
      </div>
      <?php if($user['role']==='agent'): ?>
      <div class="balance-slide">
        <div class="balance-slide-label">Commission Earned</div>
        <div class="balance-slide-amount"><?= money($user['commission_balance']) ?></div>
        <div class="balance-slide-meta">Agent Code: <?= e($user['agent_code'] ?: 'N/A') ?></div>
      </div>
      <?php endif; ?>
    </div>
    <div class="balance-dots" id="balanceDots">
      <div class="balance-dot active"></div>
      <?php if($user['role']==='agent'): ?><div class="balance-dot"></div><?php endif; ?>
    </div>
  </div>
</div>

<!-- Content -->
<div class="app-content">
  <?= lvLowWalletWarningHtml($user['wallet_balance'] ?? 0) ?>

  <!-- Promo Banners -->
  <div style="margin-bottom:20px;">
    <div class="promo-slider">
      <div class="promo-card promo-card-1">
        <span class="promo-badge">Offer</span>
        <strong>Buy R50+ Airtime</strong>
        <small>Get 3% bonus on all networks today</small>
      </div>
      <div class="promo-card promo-card-2">
        <span class="promo-badge">DStv</span>
        <strong>Pay Any Package</strong>
        <small>Instant activation, zero delay</small>
      </div>
      <div class="promo-card promo-card-3">
        <span class="promo-badge">Power</span>
        <strong>Electricity Tokens</strong>
        <small>Fast XMLVend delivery 24/7</small>
      </div>
    </div>
  </div>

  <!-- Services -->
  <div class="app-section-header" id="services">
    <span class="app-section-title">Services</span>
  </div>
  <div class="services-grid" style="margin-bottom:24px;">
    <a href="buy-electricity.php" class="service-tile">
      <div class="service-icon-wrap service-icon-elec"><i class="bi bi-lightning-charge-fill"></i></div>
      <strong>Electricity</strong>
    </a>
    <a href="buy-airtime.php" class="service-tile">
      <div class="service-icon-wrap service-icon-air"><i class="bi bi-phone-fill"></i></div>
      <strong>Airtime</strong>
    </a>
    <a href="buy-airtime.php?type=data" class="service-tile">
      <div class="service-icon-wrap service-icon-data"><i class="bi bi-wifi"></i></div>
      <strong>Data</strong>
    </a>
    <a href="pay-dstv.php" class="service-tile">
      <div class="service-icon-wrap service-icon-tv"><i class="bi bi-tv-fill"></i></div>
      <strong>DStv</strong>
    </a>
    <a href="send-sms.php" class="service-tile">
      <div class="service-icon-wrap service-icon-air"><i class="bi bi-chat-dots-fill"></i></div>
      <strong>SMS</strong>
    </a>
    <a href="network-lookup.php" class="service-tile">
      <div class="service-icon-wrap service-icon-data"><i class="bi bi-search"></i></div>
      <strong>Network Lookup</strong>
    </a>
  </div>

  <!-- Recent Transactions -->
  <div class="app-section-header">
    <span class="app-section-title">Recent Transactions</span>
    <a href="transactions.php" class="app-section-link">View all</a>
  </div>

  <?php if (!$recent): ?>
  <div class="empty-state">
    <i class="bi bi-receipt"></i>
    <p>No transactions yet.<br>Start by buying airtime or electricity.</p>
  </div>
  <?php endif; ?>

  <?php foreach ($recent as $tx):
    $parts = explode(' ', txIcon($tx['service_type']));
    $iconClass = $parts[0];
    $iconBg = $parts[1] ?? 'tx-icon-default';
  ?>
  <a href="receipt.php?id=<?= (int)$tx['id'] ?>" class="tx-card" style="text-decoration:none;">
    <div class="tx-icon <?= $iconBg ?>"><i class="bi <?= $iconClass ?>"></i></div>
    <div class="tx-info">
      <div class="tx-name"><?= e(ucfirst($tx['service_type'])) ?></div>
      <div class="tx-ref"><?= e($tx['transaction_ref']) ?></div>
    </div>
    <div class="tx-right">
      <span class="tx-amount"><?= money($tx['amount']) ?></span>
      <span class="tx-status"><?= e(ucfirst($tx['status'])) ?></span>
    </div>
  </a>
  <?php endforeach; ?>

</div>



<script>
const slider = document.getElementById('balanceSlider');
const dots = document.querySelectorAll('.balance-dot');
if(slider && dots.length > 1) {
  slider.addEventListener('scroll', () => {
    const idx = Math.round(slider.scrollLeft / slider.offsetWidth);
    dots.forEach((d,i) => d.classList.toggle('active', i===idx));
  });
}
</script>
</div><!-- /.app-main-wrap -->
</body>
</html>
