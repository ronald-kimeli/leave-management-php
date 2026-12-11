// Our delete controllers ignore a request that is not an XHR, which the library's DELETE is not.
window.fetchWithRetry = (url, options = {}) =>
  fetch(url, { credentials: 'same-origin', ...options, headers: { 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });

{
  const { html, raw } = ShimmerDataTable;
  const tones = { accepted: 'ok', verified: 'ok', rejected: 'bad', disabled: 'bad' };
  const words = { accepted: 'approved' };

  ShimmerDataTable.renderer('status-pill', (status) =>
    html`<span class="status-pill status-pill-${tones[status] ?? 'wait'}">${words[status] ?? status}</span>`);

  // A button list per row; a button with `only` is drawn just for rows that match, e.g. Print for approved leaves.
  ShimmerDataTable.renderer('row-actions', (id, row, column) => {
    const shown = column.buttons.filter(({ only = {} }) => Object.entries(only).every(([key, value]) => row[key] === value));
    const buttons = shown.map(({ icon, tone, text, url }) =>
      html`<a href="${url + encodeURIComponent(id)}" class="btn btn-sm btn-${tone}"><i class="bi bi-${icon}" aria-hidden="true"></i> ${text}</a>`.html);
    return raw(`<div class="d-flex flex-wrap justify-content-center gap-1">${buttons.join('')}</div>`);
  });
}
