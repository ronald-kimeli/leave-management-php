<?php
require_once __DIR__ . '/../partials/dashboard/stat-card.php';
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$badge = ['pending' => 'bg-warning text-dark', 'accepted' => 'bg-success', 'rejected' => 'bg-danger'];
$total = array_sum($data->status);
$pct = fn(int $n) => $total ? (int) round($n / $total * 100) : 0;
$config = ['months' => $data->months, 'status' => array_values($data->status)] + (isset($data->events) ? ['events' => $data->events] : []);
?>
<div class="container-fluid px-3 px-lg-4 py-3" id="dash" data-config="<?= htmlspecialchars(json_encode($config)) ?>">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 pb-2 mb-3 border-bottom">
    <div>
      <h4 class="mb-1"><span id="greetWord"><?= $greeting ?></span>, <?= htmlspecialchars($data->name) ?></h4>
      <ol class="breadcrumb mb-0 small">
        <li class="breadcrumb-item"><a href="/employee/dashboard" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item active">Overview</li>
      </ol>
    </div>
    <div class="btn-group shadow-sm">
      <a href="/employee/applyleave" class="btn btn-sm btn-outline-secondary"><i class="bi bi-calendar-plus me-1"></i> Apply for leave</a>
      <a href="/employee/appliedleaves" class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-ul me-1"></i> My leaves</a>
    </div>
  </div>

  <?= app\messages\AlertMessage::display(); ?>

  <div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><?php stat_card('Applied leaves', $data->apply_leave, $data->leave_type . ' leave types available'); ?></div>
    <div class="col-6 col-xl-3"><?php stat_card('Waiting for review', $data->status['pending'], '', $pct($data->status['pending']), 'warning'); ?></div>
    <div class="col-6 col-xl-3"><?php stat_card('Days taken in ' . $data->year, array_sum($data->months), $data->status['accepted'] . ' approved requests', null); ?></div>
    <div class="col-6 col-xl-3"><?php stat_card('Colleagues on leave today', count($data->away), $data->away ? implode(', ', array_column(array_slice($data->away, 0, 3), 'name')) : 'Your team is in'); ?></div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
      <div class="card h-100 rounded-4 shadow-sm">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
          <h6 class="fw-bold mb-1">Leave taken in <?= $data->year ?></h6>
          <small class="text-muted">Approved days by month</small>
        </div>
        <div class="card-body d-flex flex-column"><div class="chart-box chart-fill"><canvas id="monthChart"></canvas></div></div>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="card h-100 rounded-4 shadow-sm">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
          <h6 class="fw-bold mb-1">My requests</h6>
          <small class="text-muted">By status</small>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="statusChart"></canvas></div></div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
      <div class="card rounded-4 shadow-sm h-100">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
          <strong>Recent applications</strong>
          <a href="/employee/appliedleaves" class="small text-decoration-none">See all</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0 dash-table">
            <thead><tr><th>Type</th><th>From</th><th>To</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($data->recent as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['type']) ?></td>
                  <td><?= $row['from_date'] ?></td>
                  <td><?= $row['to_date'] ?></td>
                  <td><span class="badge <?= $badge[$row['status']] ?? 'bg-secondary' ?>"><?= \app\models\AppliedLeave::label($row['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$data->recent): ?><tr><td colspan="4" class="text-center text-muted py-3">You have not applied for leave yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-12 col-lg-4">
      <div class="card rounded-4 shadow-sm h-100">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
          <strong>Leave calendar</strong>
          <a href="/employee/applyleave" class="small text-decoration-none">Apply</a>
        </div>
        <div class="card-body"><div id="dashCalendar"></div></div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/chart.min.js"></script>
<script src="/assets/js/DonutChart.js"></script>
<script src="/assets/js/MiniCalendar.js"></script>
<script src="/assets/js/dashboard.js"></script>
