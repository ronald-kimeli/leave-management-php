<?php /** @var array $doc  @var string $backUrl */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($doc['title'] . ' ' . $doc['ref']) ?></title>
  <style>
    @page { size: A4; margin: 16mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef1f5; color: #1f2937; font: 10pt/1.5 Inter, system-ui, sans-serif; }
    .bar { display: flex; gap: .5rem; justify-content: center; padding: .75rem; }
    .bar a, .bar button { padding: .4rem .9rem; border: 1px solid #1e3a5f; border-radius: .3rem; background: #1e3a5f; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
    .bar a { background: #fff; color: #1e3a5f; }
    .sheet { max-width: 210mm; min-height: 270mm; margin: 0 auto 1.5rem; padding: 16mm; background: #fff; box-shadow: 0 2px 12px rgba(0, 0, 0, .12); }
    .head { display: flex; align-items: center; gap: .75rem; padding-bottom: .75rem; border-bottom: 2px solid #1e3a5f; }
    .head img { width: 44px; }
    .head span { display: block; color: #6b7280; font-size: 8.5pt; }
    .head .ref { margin-left: auto; text-align: right; }
    h1 { margin: 1.4rem 0 .6rem; color: #1e3a5f; font-size: 18pt; letter-spacing: .5px; text-transform: uppercase; }
    .lead { font-size: 11pt; line-height: 1.7; }
    h2 { margin: 1.4rem 0 .5rem; padding-bottom: 3px; border-bottom: 1px solid #e5e7eb; color: #1e3a5f; font-size: 9pt; letter-spacing: .8px; text-transform: uppercase; }
    dl { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem 1.5rem; margin: 0; }
    dt { color: #6b7280; font-size: 7.5pt; letter-spacing: .6px; text-transform: uppercase; }
    dd { margin: 0; font-size: 10.5pt; font-weight: 600; }
    .note { margin-top: 1.2rem; padding: .5rem .8rem; border-left: 3px solid #1e3a5f; background: #f3f6fa; font-size: 9pt; }
    .sign { display: flex; gap: 4rem; margin-top: 3.5rem; }
    .sign div { flex: 1; padding-top: .4rem; border-top: 1px dotted #333; }
    .sign small { display: block; margin-top: 1.4rem; border-bottom: 1px dotted #333; color: #6b7280; }
    footer { margin-top: 2.5rem; color: #6b7280; font-size: 8pt; text-align: center; }
    @media print { body { background: #fff; } .bar { display: none; } .sheet { margin: 0; padding: 0; min-height: 0; box-shadow: none; } }
  </style>
</head>
<body>
  <div class="bar"><button onclick="window.print()">Print</button><a href="<?= htmlspecialchars($backUrl) ?>">Back</a></div>
  <main class="sheet">
    <header class="head">
      <img src="/assets/frontend/images/leave2-logo.webp" alt="">
      <div><b>Leave Management System</b><span>Shimmer Tech, Kenya</span></div>
      <div class="ref">Ref <b><?= $doc['ref'] ?></b><span>Issued <?= date('j M Y') ?></span></div>
    </header>

    <h1><?= htmlspecialchars($doc['title']) ?></h1>
    <p class="lead"><?= $doc['lead'] ?></p>

    <h2>Details</h2>
    <dl>
      <?php foreach ($doc['facts'] as $label => $value): ?>
        <div><dt><?= $label ?></dt><dd><?= htmlspecialchars((string) $value) ?></dd></div>
      <?php endforeach; ?>
      <div><dt>Status</dt><dd><?= htmlspecialchars($doc['status']) ?></dd></div>
    </dl>

    <h2>Reason</h2>
    <p><?= nl2br(htmlspecialchars((string) $doc['reason'])) ?></p>

    <p class="note">Printed from the leave portal. Please keep a copy for your records.</p>

    <div class="sign">
      <div><b>Employee</b><br><?= htmlspecialchars($doc['employee']) ?><small>Date:</small></div>
      <div><b>Approved by</b><br>&nbsp;<small>Date:</small></div>
    </div>

    <footer>Printed on <?= date('j M Y, H:i') ?></footer>
  </main>
</body>
</html>
