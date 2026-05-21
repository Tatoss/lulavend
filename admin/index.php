<?php
include '_layout_top.php';
require_once '../includes/business_features.php';
lvEnsureBusinessTables($pdo);
$todaySales=(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) total FROM transactions WHERE status='successful' AND DATE(created_at)=CURDATE()")->fetch()['total'];
$monthSales=(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) total FROM transactions WHERE status='successful' AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())")->fetch()['total'];
$failedCount=(int)$pdo->query("SELECT COUNT(*) total FROM transactions WHERE status IN ('failed','reversed')")->fetch()['total'];
$openTickets=(int)$pdo->query("SELECT COUNT(*) total FROM support_tickets WHERE status IN ('open','pending')")->fetch()['total'];
$users=(int)$pdo->query("SELECT COUNT(*) total FROM users WHERE role!='admin'")->fetch()['total'];
$tx=(int)$pdo->query("SELECT COUNT(*) total FROM transactions")->fetch()['total'];
$serviceRows=$pdo->query("SELECT service_type, COUNT(*) c, COALESCE(SUM(total_amount),0) total FROM transactions WHERE status='successful' GROUP BY service_type ORDER BY total DESC")->fetchAll();
$daily=$pdo->query("SELECT DATE(created_at) d, COALESCE(SUM(total_amount),0) total FROM transactions WHERE status='successful' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();
$monthly=$pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COALESCE(SUM(total_amount),0) total FROM transactions WHERE status='successful' GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY m DESC LIMIT 6")->fetchAll();
$apiErrors=$pdo->query("SELECT provider, status, COUNT(*) c FROM api_logs GROUP BY provider,status ORDER BY c DESC LIMIT 5")->fetchAll();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div><h2 class="fw-bold mb-1">Admin Dashboard</h2><p class="text-muted mb-0">Sales, revenue, services, support and recovery overview.</p></div>
  <div class="d-flex gap-2"><a href="sales-dashboard.php" class="btn btn-dark rounded-pill"><i class="bi bi-graph-up me-1"></i> Full analytics</a><a href="failed-transactions.php" class="btn btn-outline-danger rounded-pill"><i class="bi bi-tools me-1"></i> Recovery</a></div>
</div>
<div class="row g-3 mb-4">
  <?php foreach([
    ['Today Sales',money($todaySales),'bi-cash-coin','success'],['Monthly Sales',money($monthSales),'bi-calendar3','primary'],['Failed Tx',$failedCount,'bi-exclamation-triangle','danger'],['Open Tickets',$openTickets,'bi-chat-dots','warning'],['Customers/Agents',$users,'bi-people','info'],['Total Tx',$tx,'bi-receipt','dark']
  ] as $card): ?>
  <div class="col-md-4 col-xl-2"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><div class="d-flex align-items-center gap-2 text-<?= $card[3] ?> mb-2"><i class="bi <?= $card[2] ?> fs-4"></i><span class="small fw-bold"><?= $card[0] ?></span></div><h4 class="fw-bold mb-0"><?= $card[1] ?></h4></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">Daily Revenue</h5><canvas id="dailyRevenueChart" height="110"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">Service Mix</h5><canvas id="serviceMixChart" height="220"></canvas></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">Monthly Sales</h5><div class="table-responsive"><table class="table"><thead><tr><th>Month</th><th class="text-end">Sales</th></tr></thead><tbody><?php foreach(array_reverse($monthly) as $m): ?><tr><td><?= e($m['m']) ?></td><td class="text-end fw-bold"><?= money($m['total']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
  <div class="col-lg-6"><div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h5 class="fw-bold">API Health Snapshot</h5><?php if(!$apiErrors): ?><p class="text-muted">No API logs yet.</p><?php endif; ?><?php foreach($apiErrors as $a): ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= e($a['provider']) ?> <small class="text-muted"><?= e($a['status']) ?></small></span><strong><?= (int)$a['c'] ?></strong></div><?php endforeach; ?><a href="service-status.php" class="btn btn-sm btn-outline-dark rounded-pill mt-3">View service uptime</a></div></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const dailyLabels=<?= json_encode(array_column($daily,'d')) ?>, dailyData=<?= json_encode(array_map('floatval', array_column($daily,'total'))) ?>;
new Chart(document.getElementById('dailyRevenueChart'),{type:'line',data:{labels:dailyLabels,datasets:[{label:'Revenue',data:dailyData,tension:.35,fill:true}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
const svcLabels=<?= json_encode(array_column($serviceRows,'service_type')) ?>, svcData=<?= json_encode(array_map('floatval', array_column($serviceRows,'total'))) ?>;
new Chart(document.getElementById('serviceMixChart'),{type:'doughnut',data:{labels:svcLabels,datasets:[{data:svcData}]},options:{plugins:{legend:{position:'bottom'}}}});
</script>
<?php include '_layout_bottom.php'; ?>
