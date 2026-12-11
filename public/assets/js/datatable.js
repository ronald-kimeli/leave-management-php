// Our delete controllers ignore a request that is not an XHR, which the library's DELETE is not.
window.fetchWithRetry = (url, options = {}) =>
  fetch(url, { credentials: 'same-origin', ...options, headers: { 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });

const tones = { accepted: 'ok', verified: 'ok', rejected: 'bad', disabled: 'bad' };

ShimmerDataTable.renderer('status-pill', (status) =>
  ShimmerDataTable.html`<span class="status-pill status-pill-${tones[status] ?? 'wait'}">${status}</span>`);
