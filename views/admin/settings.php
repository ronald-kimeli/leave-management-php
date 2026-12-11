<?php
/** @var object $data */
$s = $data->settings;
$e = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES);
$field = fn(string $name, string $label, string $hint = '', string $type = 'text'): string =>
    "<div class=\"col-md-6 mb-3\"><label for=\"$name\">$label</label>"
    . "<input type=\"$type\" id=\"$name\" name=\"$name\" class=\"form-control\" value=\"{$e($s[$name])}\">"
    . ($hint ? "<small class=\"text-muted\">$hint</small>" : '') . '</div>';
?>
<div class="container-fluid px-4">
  <h4 class="mt-4">Settings</h4>
  <ol class="breadcrumb mb-4">
    <li class="breadcrumb-item">Dashboard</li>
    <li class="breadcrumb-item active">Settings</li>
  </ol>
  <?= app\messages\AlertMessage::display(); ?>
  <div id="alertMessage" class="alert alert-dismissible fade show" role="alert" style="display: none;"></div>

  <form action="/admin/settings" method="post" enctype="multipart/form-data">
    <div class="card mb-4">
      <div class="card-header"><h4>Letterhead</h4></div>
      <div class="card-body">
        <div class="row">
          <?= $field('org_name', 'Organisation name') ?>
          <?= $field('org_tagline', 'Tagline', 'Shown under the name, e.g. a city or motto') ?>
          <?= $field('org_address', 'Address') ?>
          <?= $field('org_email', 'Email', '', 'email') ?>
          <?= $field('org_phone', 'Phone') ?>
          <div class="col-md-6 mb-3">
            <label for="logo">Logo</label>
            <div class="d-flex align-items-center gap-3">
              <img src="<?= $e(app\Services\Settings::logoUrl()) ?>" alt="Current logo" height="44">
              <input type="file" id="logo" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
            </div>
            <small class="text-muted">PNG, JPG or WebP up to 1 MB.</small>
            <?php if ($s['logo']): ?>
              <div class="form-check mt-1"><input type="checkbox" id="remove_logo" name="remove_logo" class="form-check-input"><label for="remove_logo" class="form-check-label">Use the default logo</label></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header"><h4>Documents</h4></div>
      <div class="card-body">
        <div class="row">
          <?= $field('doc_title', 'Leave document title') ?>
          <?= $field('doc_footer', 'Footer note') ?>
          <?= $field('ref_prefix', 'Reference prefix', 'Letters or digits, up to 6') ?>
          <?= $field('ref_digits', 'Reference digits', 'Zero-padded length, 3 to 8', 'number') ?>
          <div class="col-12 mb-3">Reference preview: <b id="refPreview"></b></div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-4">
      <a href="/admin/dashboard" class="btn btn-outline-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary px-4">Update</button>
    </div>
  </form>
</div>

<script>
  (() => {
    const [prefix, digits, out] = ['ref_prefix', 'ref_digits', 'refPreview'].map(id => document.getElementById(id));
    const show = () => out.textContent = `${prefix.value.toUpperCase()}-${'42'.padStart(+digits.value || 5, '0')}`;
    prefix.oninput = digits.oninput = show;
    show();
  })();
</script>
