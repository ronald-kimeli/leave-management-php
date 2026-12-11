<?php
/**
 * Shell for the sign-in pages (login, register, forgot and reset password): just the page on the public styles.
 *
 * @var string $content the page's markup (already rendered, see View::send)
 */
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="/assets/js/theme.js"></script>
  <?php require __DIR__ . '/../partials/head.php'; ?>
  <?php require __DIR__ . '/../partials/public/styles.php'; ?>
</head>

<body>
  <?php require __DIR__ . '/../partials/flash.php'; ?>
  <div class="position-absolute top-0 end-0 m-3" style="z-index: 1030;">
    <?php $themeToggleClass = ''; require __DIR__ . '/../partials/theme-toggle.php'; ?>
  </div>
  <?= $content ?>

  <?php require __DIR__ . '/../partials/public/scripts.php'; ?>
</body>

</html>
