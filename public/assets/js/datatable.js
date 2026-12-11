// Our delete controllers ignore a request that is not an XHR, which the library's DELETE is not.
window.fetchWithRetry = (url, options = {}) =>
  fetch(url, { credentials: 'same-origin', ...options, headers: { 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });

ShimmerDataTable.renderer('leave-status', (status) => {
  const tone = { accepted: 'success', rejected: 'danger' }[status] ?? 'warning';
  return ShimmerDataTable.html`<span class="badge rounded-pill text-bg-${tone} text-capitalize">${status}</span>`;
});
