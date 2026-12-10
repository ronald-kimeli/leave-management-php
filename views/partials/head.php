<?php
/**
 * Page title, description and favicons: the same in every layout. Included inside <head>.
 *
 * @var string $Title       page title
 * @var string $description meta description
 */
?>
  <title><?= $Title !== '' ? htmlspecialchars($Title) : 'Leave management' ?></title>
  <meta name="description" content="<?= htmlspecialchars($description !== '' ? $description : 'Leave management') ?>">

  <!-- Favicon -->
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/frontend/apple-touch-icon.png">
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/frontend/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="16x16" href="/assets/frontend/favicon-16x16.png">
  <link rel="mask-icon" href="/assets/frontend/safari-pinned-tab.svg" color="#5bbad5">
  <meta name="msapplication-TileColor" content="#da532c">
  <meta name="theme-color" content="#243a63">
