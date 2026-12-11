// Our delete controllers ignore a request that is not an XHR, which the library's DELETE is not.
window.fetchWithRetry = (url, options = {}) =>
  fetch(url, { credentials: 'same-origin', ...options, headers: { 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });

const tones = { accepted: 'success', verified: 'success', rejected: 'danger', disabled: 'danger' };

ShimmerDataTable.renderer('status-pill', (status) => {
  const tone = tones[status] ?? 'warning';
  return ShimmerDataTable.html`<span class="badge rounded-pill border bg-${tone}-subtle text-${tone}-emphasis border-${tone}-subtle text-capitalize">${status}</span>`;
});
