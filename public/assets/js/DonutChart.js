/**
 * The doughnut every chart in the app uses (the look of the dashboard's "Department Distribution"): rounded, spaced
 * segments in the brand blues and greens, the total in the middle, round legend dots, tooltips with percentages, and
 * colours that follow the light/dark theme. Needs Chart.js on the page.
 *
 *   DonutChart.mount("#statusChart", { labels: ["Pending", "Approved"], data: [3, 9], center: "Total" })
 *
 * Options: colors (default brand palette), center ("Total"), max (categories shown before the rest become "Others", 8),
 * format (how the middle number is written; by default whole numbers, and millions/billions as "3.2 m" / "7.95 bn").
 */
(function () {
  const PALETTE = ["#4b6ed6", "#198754", "#7f98e6", "#5cb88c", "#c0392b", "#2f4aa8", "#8fd1b0", "#e07a6f"];
  const live = new Set();

  const theme = () => {
    const css = getComputedStyle(document.documentElement);
    const body = getComputedStyle(document.body);
    const text = (css.getPropertyValue("--bs-body-color") || "").trim() || body.color || "#212529";
    const muted = (css.getPropertyValue("--bs-secondary-color") || "").trim() || text;
    const card = (css.getPropertyValue("--bs-card-bg") || "").trim() || (css.getPropertyValue("--bs-body-bg") || "").trim() || "#ffffff";
    const m = card.match(/\d+/g);
    const dark = m && m.length >= 3 ? (0.2126 * m[0] + 0.7152 * m[1] + 0.0722 * m[2]) / 255 < 0.45 : card.toLowerCase() !== "#ffffff";
    return { text, muted, card, tooltipBg: dark ? "#f8f9fa" : "#212529", tooltipText: dark ? "#212529" : "#f8f9fa" };
  };

  const paint = (chart, t) => {
    chart.data.datasets[0].borderColor = t.card;
    chart.options.plugins.legend.labels.color = t.muted;
    chart.options.plugins.tooltip.backgroundColor = t.tooltipBg;
    chart.options.plugins.tooltip.titleColor = t.tooltipText;
    chart.options.plugins.tooltip.bodyColor = t.tooltipText;
  };

  let raf = null;
  const refreshAll = () => {
    if (raf) return;
    raf = requestAnimationFrame(() => {
      raf = null;
      const t = theme();
      live.forEach((chart) => {
        if (!chart.canvas || !document.body.contains(chart.canvas)) {
          live.delete(chart);
          return;
        }
        paint(chart, t);
        chart.update("none");
      });
    });
  };
  if (!window.__donutObserver) {
    window.__donutObserver = new MutationObserver(refreshAll);
    window.__donutObserver.observe(document.documentElement, { attributes: true, attributeFilter: ["data-bs-theme", "class"] });
    window.__donutObserver.observe(document.body, { attributes: true, attributeFilter: ["data-bs-theme", "class"] });
  }

  const mount = (target, options = {}) => {
    const canvas = typeof target === "string" ? document.querySelector(target) : target;
    if (!canvas || typeof Chart === "undefined") return null;
    const previous = Chart.getChart ? Chart.getChart(canvas) : null;
    if (previous) previous.destroy(); // SPA revisits must not pile up charts

    let labels = (options.labels || []).slice();
    let data = (options.data || []).map(Number);
    const max = options.max || 8;
    if (labels.length > max) {
      const pairs = labels.map((l, i) => [l, data[i] || 0]).sort((a, b) => b[1] - a[1]);
      const rest = pairs.slice(max - 1).reduce((s, p) => s + p[1], 0);
      const top = pairs.slice(0, max - 1);
      top.push(["Others", rest]);
      labels = top.map((p) => p[0]);
      data = top.map((p) => p[1]);
    }
    const total = data.reduce((s, n) => s + (n || 0), 0);
    const t = theme();
    const colors = options.colors || PALETTE;
    // Big totals are written compactly (7.95 bn) so they always fit the hole; the exact figure goes in the canvas tooltip.
    const compact = (n) => {
      const abs = Math.abs(n);
      const unit = abs >= 1e9 ? [1e9, " bn"] : abs >= 1e6 ? [1e6, " m"] : null;
      return unit ? (n / unit[0]).toLocaleString(undefined, { maximumFractionDigits: 2 }) + unit[1] : Math.round(n).toLocaleString();
    };
    const format = options.format || compact;
    canvas.title = (options.center || "Total") + ": " + Math.round(total).toLocaleString();

    const center = {
      id: "centerText",
      afterDraw(chart) {
        const meta = chart.getDatasetMeta(0);
        if (!meta.data.length) return;
        const a = meta.data[0], c = chart.ctx, now = theme();
        c.save();
        c.textAlign = "center";
        c.textBaseline = "middle";
        c.fillStyle = now.muted;
        // the text must fit inside the hole: start at 24px and shrink until it is no wider than 80% of the hole's diameter
        const room = (a.innerRadius || 60) * 2 * 0.8;
        let size = 24;
        const family = Chart.defaults.font.family;
        const figure = format(total);
        c.font = "700 " + size + "px " + family;
        while (size > 11 && c.measureText(figure).width > room) {
          size -= 1;
          c.font = "700 " + size + "px " + family;
        }
        c.fillText(figure, a.x, a.y - size / 3);
        c.font = Math.max(10, Math.min(12, size - 6)) + "px " + family;
        c.fillText(options.center || "Total", a.x, a.y + size / 2 + 3);
        c.restore();
      },
    };

    const chart = new Chart(canvas, {
      type: "doughnut",
      data: { labels, datasets: [{ data, backgroundColor: labels.map((_, i) => colors[i % colors.length]), borderColor: t.card, borderWidth: 2, hoverOffset: 10, borderRadius: 4 }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "68%",
        animation: { animateRotate: true, animateScale: true, duration: 900, easing: "easeOutQuart", delay: (c) => c.dataIndex * 70 },
        plugins: {
          legend: { position: "bottom", labels: { usePointStyle: true, pointStyle: "circle", boxWidth: 8, boxHeight: 8, padding: 12, color: t.muted } },
          tooltip: {
            backgroundColor: t.tooltipBg, titleColor: t.tooltipText, bodyColor: t.tooltipText, padding: 10, cornerRadius: 8,
            callbacks: { label: (i) => " " + i.label + ": " + i.parsed + " (" + (total ? Math.round((i.parsed / total) * 100) : 0) + "%)" },
          },
        },
      },
      plugins: [center],
    });
    live.add(chart);

    return chart;
  };

  window.DonutChart = { mount };
})();
