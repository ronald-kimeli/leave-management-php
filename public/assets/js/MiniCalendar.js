/* A small month calendar for a sidebar slot. Shows leave days coloured by status and, on the apply form, the range being chosen.
 *   MiniCalendar.mount('#el', { events: [{from, to, status, label}], range: () => ({from, to}) })
 * Returns { refresh() } — call it when the chosen dates change. No dependencies. */
(function () {
  const pad = (n) => String(n).padStart(2, "0");
  const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const COLORS = { accepted: "#198754", pending: "#4b6ed6", rejected: "#dc3545" };

  function mount(target, opts = {}) {
    const el = typeof target === "string" ? document.querySelector(target) : target;
    if (!el) return null;
    const events = opts.events || [];
    const today = iso(new Date());
    let view = new Date();
    view.setDate(1);

    const paint = () => {
      const range = opts.range ? opts.range() || {} : {};
      const first = new Date(view);
      const offset = (first.getDay() + 6) % 7; // Monday first
      const days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
      let cells = "";
      for (let i = 0; i < offset; i++) cells += "<span></span>";
      for (let d = 1; d <= days; d++) {
        const day = `${view.getFullYear()}-${pad(view.getMonth() + 1)}-${pad(d)}`;
        const hit = events.find((e) => e.from <= day && day <= e.to);
        const picked = range.from && day >= range.from && day <= (range.to || range.from);
        const style = hit ? `background:${COLORS[hit.status] || "#6c757d"};color:#fff;` : picked ? "background:rgba(75,110,214,.25);" : "";
        const ring = day === today ? "box-shadow:inset 0 0 0 2px #4b6ed6;" : "";
        cells += `<span class="mc-day" title="${hit ? String(hit.label).replace(/"/g, "&quot;") : ""}" style="${style}${ring}">${d}</span>`;
      }
      el.innerHTML = `
        <div class="mc">
          <div class="mc-head"><button type="button" class="mc-nav" data-mc="-1" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button>
            <strong>${view.toLocaleString(undefined, { month: "long", year: "numeric" })}</strong>
            <button type="button" class="mc-nav" data-mc="1" aria-label="Next month"><i class="bi bi-chevron-right"></i></button></div>
          <div class="mc-grid mc-dow">${["M", "T", "W", "T", "F", "S", "S"].map((x) => `<span>${x}</span>`).join("")}</div>
          <div class="mc-grid">${cells}</div>
          <div class="mc-legend"><span><i style="background:${COLORS.accepted}"></i>Approved</span><span><i style="background:${COLORS.pending}"></i>Pending</span><span><i style="background:${COLORS.rejected}"></i>Rejected</span></div>
        </div>`;
    };

    if (!document.getElementById("mc-style")) {
      const style = document.createElement("style");
      style.id = "mc-style";
      style.textContent = `.mc{font-size:.85rem}.mc-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem}
        .mc-nav{border:0;background:none;color:inherit;padding:.15rem .4rem;border-radius:.4rem}.mc-nav:hover{background:rgba(127,127,127,.18)}
        .mc-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center}.mc-dow{opacity:.6;font-size:.72rem;margin-bottom:2px}
        .mc-day{padding:.3rem 0;border-radius:.4rem}.mc-legend{display:flex;gap:.8rem;flex-wrap:wrap;margin-top:.6rem;font-size:.72rem;opacity:.8}
        .mc-legend i{display:inline-block;width:.6rem;height:.6rem;border-radius:50%;margin-right:.3rem}`;
      document.head.appendChild(style);
    }
    el.addEventListener("click", (e) => {
      const b = e.target.closest("[data-mc]");
      if (!b) return;
      view.setMonth(view.getMonth() + Number(b.dataset.mc));
      paint();
    });
    paint();

    return { refresh: paint };
  }

  window.MiniCalendar = { mount };
})();
