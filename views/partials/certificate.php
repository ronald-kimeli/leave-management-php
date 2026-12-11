<?php
/** @var object $data doc: the certificate figures (LeaveDocument); backUrl: where Back goes */
$doc = $data->doc;
$backUrl = $data->backUrl;
$e = fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES);
$nice = fn(string $ymd): string => date('j M Y', strtotime($ymd));
$long = fn(string $ymd): string => date('l, j F Y', strtotime($ymd));
$days = $doc['days'] . ($doc['days'] === 1 ? ' day' : ' days');

// A rubber-stamp look: white nicks and scratches cut into the ink, the same for a given reference every time it is printed.
$rng = new Random\Randomizer(new Random\Engine\Mt19937(crc32($doc['ref'])));
$nicks = '';
for ($i = 0; $i < 150; $i++) {
    $edge = $i % 3 === 0;
    [$x, $y] = $edge
        ? ($rng->getInt(0, 1) ? [$rng->getInt(40, 1960) / 10, $rng->getInt(0, 1) ? 4 : 60] : [$rng->getInt(0, 1) ? 4 : 196, $rng->getInt(60, 580) / 10])
        : [$rng->getInt(0, 2000) / 10, $rng->getInt(0, 640) / 10];
    $nicks .= sprintf('<ellipse cx="%.1f" cy="%.1f" rx="%.1f" ry="%.1f"/>', $x, $y, $rng->getInt(3, $edge ? 30 : 12) / 10, $rng->getInt(3, $edge ? 18 : 9) / 10);
}
$scratches = '';
for ($i = 0; $i < 8; $i++) {
    $scratches .= sprintf('<path d="M%d %d l%d %d" stroke-width="%.1f"/>', $rng->getInt(0, 200), $rng->getInt(0, 64), $rng->getInt(-45, 45), $rng->getInt(-10, 10), $rng->getInt(4, 10) / 10);
}
?>
<div class="container-fluid px-4 cert-page">
  <h4 class="mt-4">Leave Certificate</h4>
  <ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Dashboard</li>
    <li class="breadcrumb-item">Applied Leave</li>
    <li class="breadcrumb-item"><?= $e($doc['ref']) ?></li>
  </ol>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header">
          <h4><?= $e($doc['ref']) ?>
            <a href="<?= $e($backUrl) ?>" class="btn btn-danger btn-back float-end" title="Back" aria-label="Back"><i class="bi bi-arrow-left"></i></a>
            <button type="button" class="btn btn-secondary float-end me-1" data-print title="Print"><i class="bi bi-printer"></i></button>
          </h4>
        </div>
        <div class="card-body cert-stage">
        <article class="cert">
          <header class="head">
            <img src="<?= $e($doc['logo']) ?>" alt="">
            <div>
              <b><?= $e($doc['org']) ?></b>
              <?php foreach ([$doc['tagline'], $doc['contact']] as $line): ?><?php if ($line): ?><small><?= $e($line) ?></small><?php endif; ?><?php endforeach; ?>
            </div>
            <div class="r"><span>Certificate no.</span><b><?= $e($doc['ref']) ?></b><small>Issued <?= $nice($doc['issued']) ?></small></div>
          </header>

          <h1><?= $e($doc['title']) ?></h1>

          <p class="lede">
            This is to certify that <b><?= $e($doc['employee']) ?></b><?php if ($doc['department']): ?> of the <b><?= $e($doc['department']) ?></b> department<?php endif; ?>
            was granted <b><?= $days ?></b> of <b><?= $e($doc['type']) ?></b> leave, from <b><?= $long($doc['from']) ?></b> to <b><?= $long($doc['to']) ?></b>,
            and resumes work on <b><?= $long($doc['resume']) ?></b>. The leave was reviewed and approved by <b><?= $e($doc['approver']) ?></b> on <b><?= $nice($doc['approved_on']) ?></b>.
          </p>

          <div class="sec">Employee</div>
          <dl>
            <div><dt>Name</dt><dd><?= $e($doc['employee']) ?></dd></div>
            <div><dt>Email</dt><dd><?= $e($doc['email']) ?></dd></div>
            <div><dt>Department</dt><dd><?= $e($doc['department'] ?: '—') ?></dd></div>
          </dl>

          <div class="sec">Leave</div>
          <dl>
            <div><dt>Leave type</dt><dd><?= $e($doc['type']) ?></dd></div>
            <div><dt>Total days</dt><dd><?= $doc['days'] ?></dd></div>
            <div><dt>Applied on</dt><dd><?= $nice($doc['applied_on']) ?></dd></div>
            <div><dt>From</dt><dd><?= $nice($doc['from']) ?></dd></div>
            <div><dt>To</dt><dd><?= $nice($doc['to']) ?></dd></div>
            <div><dt>Resume work on</dt><dd><?= $nice($doc['resume']) ?></dd></div>
            <div class="wide"><dt>Reason</dt><dd><?= nl2br($e($doc['reason'])) ?></dd></div>
          </dl>

          <div class="sec">Approval</div>
          <dl>
            <div><dt>Approved by</dt><dd><?= $e($doc['approver']) ?></dd></div>
            <div><dt>Approved on</dt><dd><?= $nice($doc['approved_on']) ?></dd></div>
            <div><dt>Status</dt><dd class="ok">Approved</dd></div>
          </dl>

          <section class="sign">
            <div>
              <div class="pad"></div>
              <div class="who"><b><?= $e($doc['employee']) ?></b><span>Employee · signed <?= $nice($doc['issued']) ?></span></div>
            </div>
            <svg class="stamp" viewBox="0 0 200 64" role="img" aria-label="Approved">
              <g fill="none" stroke="currentColor">
                <rect x="4" y="4" width="192" height="56" rx="3" stroke-width="3.2"/>
                <rect x="10" y="10" width="180" height="44" rx="1.5" stroke-width="1.2"/>
              </g>
              <text x="100" y="42.5" text-anchor="middle" textLength="160" lengthAdjust="spacingAndGlyphs" font-size="27" font-weight="800" font-family="Inter, system-ui, sans-serif" fill="currentColor">APPROVED</text>
              <g fill="#fff"><?= $nicks ?></g>
              <g fill="none" stroke="#fff"><?= $scratches ?></g>
            </svg>
            <div>
              <div class="pad"></div>
              <div class="who"><b><?= $e($doc['approver']) ?></b><span>Approved by · signed <?= $nice($doc['approved_on']) ?></span></div>
            </div>
          </section>

          <p class="note"><?php if ($doc['footer']): ?><?= $e($doc['footer']) ?> · <?php endif; ?>Ref <b><?= $e($doc['ref']) ?></b> · Issued <?= $nice($doc['issued']) ?></p>
          </article>
        </div>
      </div>
    </div>
  </div>
</div>
