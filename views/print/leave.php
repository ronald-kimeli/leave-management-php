<?php
/** @var array $doc  @var string $backUrl */
$e = fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES);
$nice = fn(string $ymd): string => date('j M Y', strtotime($ymd));
$long = fn(string $ymd): string => date('l, j F Y', strtotime($ymd));
$days = $doc['days'] . ($doc['days'] === 1 ? ' day' : ' days');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($doc['title']) ?> <?= $e($doc['ref']) ?></title>
  <style>
    :root { --ink: #1f2937; --muted: #6b7280; --brand: #1e3a5f; --ok: #2f6f55; --rule: #d5dbe3; --tint: #f4f6fa; }
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e8ecf1; color: var(--ink); font: 10pt/1.5 Inter, system-ui, sans-serif; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .bar { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: .5rem; padding: .55rem 1rem; background: var(--brand); color: #fff; font-size: .85rem; }
    .bar button, .bar a { margin-left: .25rem; padding: .35rem .9rem; border: 1px solid #fff5; border-radius: .3rem; background: none; color: #fff; font: 500 .85rem Inter, sans-serif; text-decoration: none; cursor: pointer; }
    .bar button { margin-left: auto; }
    .sheet { display: flex; flex-direction: column; width: 210mm; min-height: 297mm; margin: 1rem auto; padding: 16mm 18mm 12mm; border-top: 5mm solid var(--brand); background: #fff; box-shadow: 0 2px 14px #0002; }

    .head { display: flex; align-items: center; gap: .9rem; padding-bottom: .9rem; border-bottom: 1px solid var(--rule); }
    .head img { width: 46px; }
    .head b { font-size: 12pt; color: var(--brand); }
    .head small { display: block; color: var(--muted); font-size: 8pt; line-height: 1.4; }
    .head .r { margin-left: auto; text-align: right; }
    .head .r span { display: block; color: var(--muted); font-size: 7.5pt; letter-spacing: 1.5px; text-transform: uppercase; }
    .head .r b { font-size: 13pt; letter-spacing: 1px; }

    h1 { display: flex; align-items: center; gap: 1.2rem; margin: 1.6rem 0 1.3rem; color: var(--brand); font-size: 20pt; font-weight: 700; letter-spacing: 5px; text-transform: uppercase; }
    h1::before, h1::after { content: ""; flex: 1; border-top: 1px solid var(--rule); }

    .lede { margin: 0 0 1.5rem; padding: .9rem 1.1rem; border-left: 3px solid var(--brand); background: var(--tint); font-size: 10.5pt; line-height: 1.8; }
    .lede b { color: var(--brand); }

    .sec { display: flex; align-items: center; gap: .7rem; margin: 0 0 .7rem; color: var(--brand); font-size: 7.5pt; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase; }
    .sec::after { content: ""; flex: 1; border-top: 1px solid var(--rule); }
    dl { display: grid; grid-template-columns: repeat(3, 1fr); gap: .7rem 1.4rem; margin: 0 0 1.4rem; }
    dt { color: var(--muted); font-size: 7.5pt; letter-spacing: .8px; text-transform: uppercase; }
    dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
    dd.wide, dt.wide { grid-column: 1 / -1; }
    .ok { color: var(--ok); }

    .sign { display: grid; grid-template-columns: 1fr 32mm 1fr; align-items: end; gap: 1rem; margin-top: auto; padding-top: 1.6rem; }
    .sign .who { padding-top: .35rem; border-top: 1px solid var(--ink); }
    .sign .who b { display: block; }
    .sign .who span { display: block; color: var(--muted); font-size: 8pt; }
    .sign .pad { height: 20mm; }
    .seal { width: 28mm; margin: 0 auto; color: var(--ok); transform: rotate(-8deg); }

    .note { margin: 1.6rem 0 0; padding-top: .6rem; border-top: 1px solid var(--rule); color: var(--muted); font-size: 7.5pt; text-align: center; }
    .note b { color: var(--ink); }

    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { width: 210mm; height: 296mm; min-height: 0; margin: 0; box-shadow: none; overflow: hidden; }
    }
  </style>
</head>
<body>
  <div class="bar">
    <b><?= $e($doc['ref']) ?></b>
    <button onclick="print()">Print</button>
    <a href="<?= $e($backUrl) ?>">Back</a>
  </div>

  <main class="sheet">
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
      <svg class="seal" viewBox="0 0 100 100" role="img" aria-label="Approved">
        <circle cx="50" cy="50" r="46" fill="none" stroke="currentColor" stroke-width="2.5"/>
        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="1"/>
        <path d="M34 44l11 11 22-24" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        <text x="50" y="73" text-anchor="middle" font-size="9" font-weight="700" letter-spacing="1.5" fill="currentColor">APPROVED</text>
      </svg>
      <div>
        <div class="pad"></div>
        <div class="who"><b><?= $e($doc['approver']) ?></b><span>Approved by · signed <?= $nice($doc['approved_on']) ?></span></div>
      </div>
    </section>

    <p class="note"><?php if ($doc['footer']): ?><?= $e($doc['footer']) ?> · <?php endif; ?>Ref <b><?= $e($doc['ref']) ?></b> · Issued <?= $nice($doc['issued']) ?></p>
  </main>
</body>
</html>
