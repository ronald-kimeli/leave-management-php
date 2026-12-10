// Light/dark mode. Loaded in <head> so the saved theme is applied before first paint,
// then wires the #darkModeToggle switch (views/partials/theme-toggle.php).
(function () {
  var KEY = 'bsTheme';
  var root = document.documentElement;

  function stored() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }

  function preferred() {
    return stored() || (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }

  function apply(theme) {
    root.setAttribute('data-bs-theme', theme);

    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#1d2c4a' : '#243a63');

    var toggle = document.getElementById('darkModeToggle');
    var icon = document.getElementById('darkModeIcon');
    if (toggle) toggle.checked = theme === 'dark';
    if (icon) icon.className = theme === 'dark' ? 'bi bi-cloud-moon-fill' : 'bi bi-brightness-high';
  }

  apply(preferred());

  document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.getElementById('darkModeToggle');
    apply(root.getAttribute('data-bs-theme')); // the switch exists now: sync it
    if (!toggle) return;

    toggle.addEventListener('change', function () {
      var next = toggle.checked ? 'dark' : 'light';
      try { localStorage.setItem(KEY, next); } catch (e) { /* storage unavailable: theme lasts for this page only */ }
      apply(next);
    });
  });
})();
