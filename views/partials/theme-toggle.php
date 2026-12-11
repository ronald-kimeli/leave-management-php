<?php
/**
 * Dark/light switch. Wired by public/assets/js/theme.js, which also remembers the choice.
 *
 * @var string $themeToggleClass optional extra classes (colour, spacing) from the including view
 */
?>
<div class="form-check form-switch theme-switch <?= $themeToggleClass ?? '' ?>">
  <input class="form-check-input" type="checkbox" role="switch" id="darkModeToggle" aria-label="Toggle dark mode">
  <label class="form-check-label" for="darkModeToggle">
    <i id="darkModeIcon" class="bi bi-brightness-high" aria-hidden="true"></i>
  </label>
</div>
