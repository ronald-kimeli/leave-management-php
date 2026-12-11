(() => {
  const root = document.getElementById('dash');
  if (!root) return;
  const cfg = JSON.parse(root.dataset.config);

  // After in-page navigation the scripts arrive in any order, so wait for what this page draws with.
  const ready = () => typeof Chart !== 'undefined' && typeof DonutChart !== 'undefined' && (!cfg.events || typeof MiniCalendar !== 'undefined');
  let tries = 0;
  const start = () => {
    if (!ready()) return tries++ < 100 && setTimeout(start, 50);
    draw();
  };

  const draw = () => {
    const hour = new Date().getHours();
    const greet = document.getElementById('greetWord');
    if (greet) greet.textContent = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';

    const muted = () => getComputedStyle(document.documentElement).getPropertyValue('--bs-secondary-color').trim() || '#6c757d';
    Chart.defaults.color = muted();

    const months = document.getElementById('monthChart');
    if (months) {
      Chart.getChart(months)?.destroy();
      const line = new Chart(months, {
        type: 'line',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
          datasets: [{ label: 'Days', data: cfg.months, borderColor: '#4b6ed6', backgroundColor: 'rgba(75,110,214,.18)', fill: true, cubicInterpolationMode: 'monotone', pointRadius: 3 }],
        },
        options: {
          responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
          scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(127,127,127,.18)' } } },
        },
      });
      // the labels follow the theme switch, as the donut does
      const watch = new MutationObserver(() => {
        if (!document.body.contains(months)) return watch.disconnect();
        line.options.scales.x.ticks.color = line.options.scales.y.ticks.color = muted();
        line.update('none');
      });
      watch.observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
    }

    DonutChart.mount('#statusChart', { labels: ['Pending', 'Approved', 'Rejected'], data: cfg.status, colors: ['#f0ad4e', '#198754', '#dc3545'], center: 'Requests' });
    if (cfg.events) MiniCalendar.mount('#dashCalendar', { events: cfg.events });
  };

  start();
})();
