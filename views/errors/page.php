<div class="container-fluid px-4 py-5 my-5 text-center">
  <h1 class="display-3 fw-bold"><?= $data->code ?></h1>
  <p class="text-muted mb-4"><?= htmlspecialchars($data->text) ?></p>
  <a href="<?= htmlspecialchars($data->home) ?>" class="btn btn-danger" title="Back" aria-label="Back"><i class="bi bi-arrow-left-circle-fill"></i></a>
</div>
