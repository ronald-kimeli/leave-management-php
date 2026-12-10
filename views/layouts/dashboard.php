<?php
/**
 * Shell for the admin and employee panels: top bar, sidebar, the page, footer, scripts.
 *
 * @var \app\Responses\View $viewResult  the response being rendered
 * @var string              $content     the page's markup (already rendered, see View::send)
 * @var string              $Title       page title
 * @var array               $shell       role, name, menu and bell counts, supplied by the controller
 */
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="session-idle-timeout" content="<?= \app\Middleware\SessionAuthMiddleware::IDLE_TIMEOUT ?>">
  <meta name="session-role" content="<?= htmlspecialchars($shell['role']) ?>">
  <script src="/assets/js/theme.js"></script>
  <?php require __DIR__ . '/../partials/head.php'; ?>

  <link href="/assets/css/styles.css" rel="stylesheet">
  <link href="/assets/css/sb-admin-2.css" rel="stylesheet">
  <link href="/assets/css/dashboard.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/css/theme.css" rel="stylesheet">
</head>

<body class="sb-nav-fixed">
  <?php require __DIR__ . '/../partials/dashboard/topbar.php'; ?>

  <div id="layoutSidenav">
    <?php require __DIR__ . '/../partials/dashboard/sidebar.php'; ?>

    <div id="layoutSidenav_content">
      <main id="main"><?= $content ?></main>
      <?php require __DIR__ . '/../partials/dashboard/footer.php'; ?>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/dashboard/scripts.php'; ?>
</body>

</html>
