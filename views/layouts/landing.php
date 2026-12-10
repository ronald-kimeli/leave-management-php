<?php
/**
 * Shell for the public landing page: header, the page, footer.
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
  <?php require __DIR__ . '/../partials/landing/header.php'; ?>
  <?= $content ?>
  <?php require __DIR__ . '/../partials/landing/footer.php'; ?>

  <?php require __DIR__ . '/../partials/public/scripts.php'; ?>
</body>

</html>
