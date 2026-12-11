<?php
/** A list page fed by a JSON endpoint; $table: title, api, columns, links (row button => url), add. */
$icons = ['show' => ['bi-eye', 'btn-info'], 'update' => ['bi-pencil-square', 'btn-warning'], 'delete' => ['bi-trash', 'btn-danger']];
$links = $table['links'] ?? [];
$columns = $links ? [...$table['columns'], ['key' => 'actions', 'label' => 'Actions']] : $table['columns'];
$actions = array_map(fn($kind, $url) => [
    'label' => "<i class=\"bi {$icons[$kind][0]}\"></i>",
    'class' => "btn btn-sm {$icons[$kind][1]}",
    'url' => $url,
    ...($kind === 'delete' ? ['action' => 'delete'] : []),
], array_keys($links), $links);
$json = fn($value) => json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

if (isset($links['delete'])) {
    require __DIR__ . '/confirm-delete-modal.php';
}
?>
<div class="container-fluid px-4">
  <h4 class="mt-4"><?= htmlspecialchars($table['title']) ?></h4>
  <ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Dashboard</li>
    <li class="breadcrumb-item"><?= htmlspecialchars($table['title']) ?></li>
  </ol>
  <?= app\messages\AlertMessage::display(); ?>
  <div class="card">
    <div class="card-body table-responsive shimmer-datatable-wrapper">
      <div class="search-container">
        <div class="left">
          <div class="d-flex align-items-center gap-2 shimmer-perpage">
            <label for="perPageSelect" class="small text-muted mb-0">Show</label>
            <select id="perPageSelect" class="form-select form-select-sm w-auto" data-no-enhance data-max-per-page="100">
              <?php foreach ([10, 25, 50, 100] as $size): ?>
                <option value="<?= $size ?>" <?= $size === 25 ? 'selected' : '' ?>><?= $size ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="position-relative shimmer-search">
            <input type="text" id="searchInput" class="form-control" placeholder="Search..." aria-label="Search">
            <button type="button" id="searchClear" class="btn-close position-absolute top-50 end-0 translate-middle-y me-2" style="display:none;" aria-label="Clear search"></button>
          </div>
          <i id="searchButton" class="bi bi-search btn btn-primary ms-2" aria-hidden="true"></i>
        </div>
        <?php if (!empty($table['add'])): ?>
          <div class="right">
            <a class="btn btn-primary" href="<?= htmlspecialchars($table['add']) ?>" title="Add" aria-label="Add"><i class="bi bi-plus-lg"></i></a>
          </div>
        <?php endif; ?>
      </div>

      <div class="loading-overlay" id="overlay">
        <div class="spinner"></div>
      </div>

      <table class="table table-bordered table-striped" id="dynamicTable">
        <thead class="thead-light">
          <tr>
            <?php foreach ($columns as $column): ?>
              <th<?= ($column['key'] ?? '') === 'actions' ? ' class="text-center"' : '' ?>><?= htmlspecialchars($column['label']) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody id="dynamicTableBody"></tbody>
      </table>

      <div class="pagination" id="paginationSection">
        <p id="paginationInfo" class="m-0 small"></p>
        <div class="pagination-links small"></div>
      </div>
    </div>
  </div>
</div>

<script>
  (() => {
    // On a full load the footer scripts are not there yet
    const start = () => ShimmerDataTable.init(<?= $json($table['api']) ?>, <?= $json($columns) ?>, <?= $json($actions) ?>);
    document.readyState === 'loading' ? addEventListener('DOMContentLoaded', start) : start();
  })();
</script>
