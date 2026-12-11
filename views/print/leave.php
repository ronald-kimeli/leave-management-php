<?php
/** @var array $doc  @var string $backUrl */
$e = fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES);
$nice = fn(string $ymd): string => date('j M Y', strtotime($ymd));
// A date the reader can pick on screen; the plain-text twin is what preview and paper show.
$date = fn(string $id, string $ymd): string => "<span class=dt><input type=date id=$id value=$ymd><span>{$nice($ymd)}</span></span>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($doc['title']) ?> <?= $e($doc['ref']) ?></title>
  <style>
    :root { --ink: #1f2937; --muted: #6b7280; --brand: #1e3a5f; --tint: #e9eef5; --ok: #2f6f55; --line: #374151; }
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e8ecf1; color: var(--ink); font: 9.5pt/1.4 Inter, system-ui, sans-serif; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    button, .btn { padding: .35rem .9rem; border: 1px solid #fff5; border-radius: .3rem; background: none; color: #fff; font: 500 .85rem Inter, sans-serif; text-decoration: none; cursor: pointer; }
    .bar { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: .5rem; padding: .55rem 1rem; background: var(--brand); color: #fff; font-size: .85rem; }
    .bar .mode { margin: 0 auto; display: flex; }
    .mode button:first-child { border-radius: .3rem 0 0 .3rem; } .mode button:last-child { border-radius: 0 .3rem .3rem 0; }
    .on { background: #fff; color: var(--brand); }
    .sheet { position: relative; display: flex; flex-direction: column; width: 210mm; min-height: 297mm; margin: 1rem auto; padding: 12mm 14mm 8mm; background: #fff; box-shadow: 0 2px 14px #0002; }
    .head { display: flex; align-items: center; gap: .7rem; padding-bottom: .6rem; border-bottom: 3px solid var(--brand); }
    .head img { width: 42px; }
    .head small, .sub { display: block; color: var(--muted); font-size: 8pt; }
    .head .r { margin-left: auto; text-align: right; }
    h1 { margin: .9rem 0 .1rem; color: var(--brand); font-size: 17pt; letter-spacing: 2px; text-align: center; text-transform: uppercase; }
    .stamp { position: absolute; top: 34mm; right: 14mm; padding: .1rem .6rem; border: 2px solid var(--ok); border-radius: .3rem; color: var(--ok); font-weight: 700; letter-spacing: 2px; transform: rotate(-7deg); }
    .intro { margin: 0 0 .7rem; color: var(--muted); text-align: center; }
    table { width: 100%; border-collapse: collapse; margin-bottom: .7rem; }
    th, td { padding: .3rem .55rem; border: 1px solid var(--line); text-align: left; vertical-align: top; }
    th { background: var(--tint); color: var(--brand); font-size: 8pt; letter-spacing: 1px; text-transform: uppercase; }
    td.l { width: 18%; background: #f6f8fb; font-weight: 600; }
    td.v { width: 32%; }
    .days { font-size: 13pt; font-weight: 700; color: var(--brand); }
    .sig td { width: 50%; padding: 0; }
    .sig .pad { height: 20mm; }
    .sig .who { padding: .3rem .55rem; border-top: 1px dotted var(--line); }
    .dt input { width: 100%; padding: 0; border: 0; border-bottom: 1px dotted var(--muted); background: none; color: inherit; font: inherit; cursor: pointer; }
    .dt input:focus { outline: 0; border-bottom: 1px solid var(--brand); }
    .dt > span { display: none; }
    body.preview .dt input, body.preview .only-edit { display: none; }
    body.preview .dt > span { display: inline; }
    .note { margin-top: auto; padding-top: .5rem; border-top: 1px solid #d5dbe3; color: var(--muted); font-size: 8pt; text-align: center; }
    @media print {
      body { background: #fff; }
      .bar, .only-edit { display: none; }
      .sheet { width: 210mm; height: 296mm; min-height: 0; margin: 0; box-shadow: none; overflow: hidden; }
      .dt input { display: none; } .dt > span { display: inline; }
    }
  </style>
</head>
<body>
  <div class="bar">
    <b><?= $e($doc['ref']) ?></b>
    <div class="mode"><button id="edit" class="on">Edit dates</button><button id="view">Preview</button></div>
    <button onclick="print()">Print</button>
    <a class="btn" href="<?= $e($backUrl) ?>">Back</a>
  </div>

  <main class="sheet">
    <header class="head">
      <img src="<?= $e($doc['logo']) ?>" alt="">
      <div>
        <b><?= $e($doc['org']) ?></b>
        <?php foreach ([$doc['tagline'], $doc['contact']] as $line): ?><?php if ($line): ?><small><?= $e($line) ?></small><?php endif; ?><?php endforeach; ?>
      </div>
      <div class="r">Ref <b><?= $e($doc['ref']) ?></b><small>Issued <?= $date('issued', $doc['issued']) ?></small></div>
    </header>

    <h1><?= $e($doc['title']) ?></h1>
    <p class="intro">The leave below was reviewed and approved. <span class="only-edit">Pick the dates, then switch to Preview.</span></p>
    <div class="stamp">APPROVED</div>

    <table>
      <tr><th colspan="4">Employee</th></tr>
      <tr><td class="l">Name</td><td class="v"><?= $e($doc['employee']) ?></td><td class="l">Department</td><td class="v"><?= $e($doc['department']) ?></td></tr>
      <tr><td class="l">Email</td><td class="v"><?= $e($doc['email']) ?></td><td class="l">Applied on</td><td class="v"><?= $nice($doc['applied_on']) ?></td></tr>
      <tr><th colspan="4">Leave</th></tr>
      <tr><td class="l">Leave type</td><td class="v"><?= $e($doc['type']) ?></td><td class="l">Total days</td><td class="v"><span class="days" id="days"><?= $doc['days'] ?></span></td></tr>
      <tr><td class="l">From</td><td class="v"><?= $date('from', $doc['from']) ?></td><td class="l">To</td><td class="v"><?= $date('to', $doc['to']) ?></td></tr>
      <tr><td class="l">Resume work on</td><td class="v"><?= $date('resume', $doc['resume']) ?></td><td class="l">Reason</td><td class="v"><?= nl2br($e($doc['reason'])) ?></td></tr>
      <tr><th colspan="4">Approval</th></tr>
      <tr><td class="l">Approved by</td><td class="v"><?= $e($doc['approver']) ?></td><td class="l">Approved on</td><td class="v"><?= $date('approved', $doc['approved_on']) ?></td></tr>
    </table>

    <table class="sig">
      <tr><th>Employee</th><th>Approved by</th></tr>
      <tr><td><div class="pad"></div></td><td><div class="pad"></div></td></tr>
      <tr>
        <td><div class="who"><b><?= $e($doc['employee']) ?></b><span class="sub">Signed on <?= $date('signed_e', $doc['issued']) ?></span></div></td>
        <td><div class="who"><b><?= $e($doc['approver']) ?></b><span class="sub">Signed on <?= $date('signed_a', $doc['approved_on']) ?></span></div></td>
      </tr>
    </table>

    <?php if ($doc['footer']): ?><p class="note"><?= $e($doc['footer']) ?></p><?php endif; ?>
  </main>

  <script>
    const $ = id => document.getElementById(id);
    const show = v => new Date(v).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
    const sync = () => document.querySelectorAll('.dt').forEach(d => d.lastChild.textContent = show(d.firstChild.value));

    function recalc() {
      const [from, to] = [$('from').value, $('to').value];
      $('to').min = from; $('from').max = to;
      const days = (new Date(to) - new Date(from)) / 864e5 + 1;
      $('days').textContent = days > 0 ? days : '—';
      $('days').animate([{ background: '#cfe8da' }, { background: 'none' }], 700);
      const next = new Date(to);
      do next.setUTCDate(next.getUTCDate() + 1); while ([0, 6].includes(next.getUTCDay()));
      $('resume').value = next.toISOString().slice(0, 10);
    }

    document.addEventListener('input', e => { if (e.target.matches('input[type=date]')) { if (/^(from|to)$/.test(e.target.id)) recalc(); sync(); } });
    document.addEventListener('click', e => e.target.matches('input[type=date]') && e.target.showPicker?.());
    const mode = preview => {
      document.body.classList.toggle('preview', preview);
      $('edit').classList.toggle('on', !preview); $('view').classList.toggle('on', preview);
    };
    $('edit').onclick = () => mode(false);
    $('view').onclick = () => mode(true);
  </script>
</body>
</html>
