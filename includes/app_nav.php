<?php
$current = basename($_SERVER['PHP_SELF']);
if (isset($pdo) && currentUserId() && !in_array($current, ['pin-lock.php','pin-save.php'], true)) {
    try {
        $pinCheck = $pdo->prepare('SELECT enabled FROM app_user_pins WHERE user_id=? AND enabled=1 LIMIT 1');
        $pinCheck->execute([currentUserId()]);
        if ($pinCheck->fetch() && empty($_SESSION['app_pin_unlocked'])) {
            header('Location: pin-lock.php');
            exit;
        }
    } catch (Throwable $e) {}
}

$servicePages = ['buy-electricity.php','buy-airtime.php','pay-dstv.php','send-sms.php','network-lookup.php','support.php'];
$isServices = in_array($current, $servicePages, true);
?>

<!-- Mobile brand bar + desktop sidebar brand -->
<div class="app-mobile-brandbar" aria-label="LulaVend">
  <img src="../assets/img/logo.png" alt="LulaVend logo" loading="eager">
</div>

<div class="sidebar-brand" style="display:none">
  <img src="../assets/img/logo.png" alt="LulaVend logo" class="sidebar-brand-logo" loading="eager">
  <div class="sidebar-brand-name">Lula<span>Vend</span></div>
</div>

<!-- Advanced app navigation: floating glass bar on mobile, sidebar on desktop -->
<nav class="bottom-nav app-tabbar" aria-label="Main navigation">
  <a href="index.php" class="<?= $current==='index.php'?'active':'' ?>" aria-label="Home">
    <span class="nav-icon-shell"><i class="bi <?= $current==='index.php'?'bi-house-fill':'bi-house' ?>"></i></span>
    <span class="nav-label">Home</span>
  </a>

  <a href="transactions.php" class="<?= $current==='transactions.php'?'active':'' ?>" aria-label="Transactions">
    <span class="nav-icon-shell"><i class="bi <?= $current==='transactions.php'?'bi-receipt-cutoff':'bi-receipt' ?>"></i></span>
    <span class="nav-label">History</span>
  </a>

  <a href="wallet.php" class="nav-center-action <?= $current==='wallet.php'?'active':'' ?>" aria-label="Wallet top up">
    <span class="center-action-ring"><i class="bi <?= $current==='wallet.php'?'bi-wallet-fill':'bi-wallet2' ?>"></i></span>
    <span class="nav-label">Wallet</span>
  </a>

  <a href="index.php#services" class="<?= $isServices?'active':'' ?>" aria-label="Services">
    <span class="nav-icon-shell"><i class="bi <?= $isServices?'bi-grid-1x2-fill':'bi-grid' ?>"></i></span>
    <span class="nav-label">Services</span>
  </a>

  <a href="support.php" class="support-nav-link <?= $current==='support.php'?'active':'' ?>" aria-label="Support">
    <span class="nav-icon-shell"><i class="bi <?= $current==='support.php'?'bi-chat-dots-fill':'bi-chat-dots' ?>"></i></span>
    <span class="nav-label">Support</span>
  </a>

  <a href="profile.php" class="<?= $current==='profile.php'?'active':'' ?>" aria-label="Profile">
    <span class="nav-icon-shell"><i class="bi <?= $current==='profile.php'?'bi-person-fill':'bi-person' ?>"></i></span>
    <span class="nav-label">Profile</span>
  </a>
</nav>


<?php if (!empty($_SESSION['toast_success']) || !empty($_SESSION['toast_error'])): ?>
<div class="lv-toast <?= !empty($_SESSION['toast_error']) ? 'danger' : 'success' ?>" data-toast>
  <i class="bi <?= !empty($_SESSION['toast_error']) ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' ?>"></i>
  <span><?= e($_SESSION['toast_error'] ?? $_SESSION['toast_success']) ?></span>
</div>
<?php unset($_SESSION['toast_success'], $_SESSION['toast_error']); endif; ?>
<script src="../assets/js/app.js" defer></script>
