window.ShimmerDataTable = (() => {
  // Read once per call rather than cached — the meta tag's content can
  // change (Csrf::regenerate()) without a full page reload in an SPA.
  const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.content ?? "";

  // ---- safe rendering ----------------------------------------------------------------------------------------------
  // A row's values come from the database and some of them were typed by users: they are TEXT, never markup. Every built-in
  // cell and every named renderer puts them on the page through esc(). A renderer that has to emit markup builds it with
  // html`...` (each interpolation is escaped unless it is wrapped in raw()); a plain string it returns is shown as text.
  const escapeHtml = (value) =>
    String(value ?? "").replace(/[&<>"']/g, (c) => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
    }[c]));
  const esc = escapeHtml;
  /** An id that may sit in an attribute or a URL segment: letters, digits and _ . : - only, otherwise empty. */
  const safeId = (value) => {
    const text = String(value ?? "");
    return /^[A-Za-z0-9_.:-]+$/.test(text) ? text : "";
  };
  /** A URL that may be linked or shown as an image: http(s), a path on this site, mailto/tel, or an inline image. Otherwise empty. */
  const safeUrl = (value) => {
    const text = String(value ?? "").trim();
    return /^(https?:\/\/|\/(?!\/)|mailto:|tel:|data:image\/(png|jpe?g|gif|webp);base64,)/i.test(text) ? text : "";
  };
  class Raw {
    constructor(markup) {
      this.html = String(markup);
    }
  }
  const raw = (markup) => new Raw(markup);
  const html = (strings, ...values) =>
    new Raw(strings.reduce((out, chunk, i) => out + chunk + (i < values.length ? (values[i] instanceof Raw ? values[i].html : escapeHtml(values[i])) : ""), ""));

  // ---- named renderers and parameter providers ------------------------------------------------------------------------
  // A column says `render: "money"` and the renderer registered under that name does the work: the view carries no code.
  // An app adds its own from a page script:  ShimmerDataTable.renderer("grade", (value, row, column) => html`<b>${value}</b>`);
  const renderers = Object.create(null);
  const providers = Object.create(null);
  const renderer = (name, fn) => {
    renderers[name] = fn;
  };
  const params = (name, fn) => {
    providers[name] = fn;
  };
  // ---- expanded rows -----------------------------------------------------------------------------------------------
  // A row's details open INLINE under the row, never in a dialog (the visitors page is the one dialog). A button with
  // data-action="expand" and data-id (and data-expand="<name>", or the table's `expandView` option) opens it through
  // Shimmer.expandRow (ExpandRow.js); the function registered under that name fills the new row's body:
  //   ShimmerDataTable.expand("package", async (row, body, ctx) => { const p = await ctx.fetchJson(`/x/${ctx.safeId(row.id)}`); body.append(...); });
  // `row` is the record as the endpoint sent it, `body` an empty element: fill it with textContent / Shimmer.el(), never with
  // markup built from the record.
  const expanders = Object.create(null);
  const expand = (name, fn) => {
    expanders[name] = fn;
  };
  const rowStore = new Map();
  let expandViewName = null;
  const fetchJson = (url) =>
    (window.fetchWithRetry || fetch)(url, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin" })
      .then((response) => response.json())
      .then((json) => json.data ?? json);

  const blank = (v) => v === null || v === undefined || v === "";
  renderer("text", (v) => v ?? "");
  renderer("dash-if-null", (v) => (blank(v) ? "—" : v));
  renderer("money", (v) => (blank(v) ? "—" : Number(v).toFixed(2)));
  renderer("number", (v) => (blank(v) ? "—" : Number(v).toLocaleString()));
  renderer("money-plain", (v) => Number(v).toFixed(2));
  renderer("nowrap", (v) => html`<span class="text-nowrap">${v}</span>`);
  /** approved -> green, rejected -> red, anything else (pending, in review...) -> amber: the plain status label used by the report tables. */
  renderer("status-badge", (v) => html`<span class="badge bg-${v === "approved" ? "success" : v === "rejected" ? "danger" : "warning"}">${v}</span>`);
  renderer("badge", (v) => raw(pillFor(v) || esc(v)));
  /** A link built from the column's `href` template: "/admin/employee/show/{id}" takes the row's id (URL-encoded). */
  renderer("link", (v, row, column) => {
    const href = safeUrl(String(column.href ?? "").replace(/\{([\w.]+)\}/g, (m, key) => encodeURIComponent(getValueFromNestedKey(row, key) ?? "")));
    return href ? html`<a href="${href}">${v}</a>` : v;
  });
  /** The row's Delete button: the shared delete handler asks to confirm, then sends DELETE with the CSRF token. Not shown on a group row. */
  renderer("delete-button", (id, row, column) => {
    if (row.group_count > 1 || (!row.entry_id && row.group_count !== undefined && row.group_count !== 1)) return "";
    return html`<button class="btn btn-sm btn-danger delete" data-action="delete" data-id="${safeId(row.entry_id ?? row.id)}" data-url="${column.url ?? ""}"><i class="bi bi-trash"></i> Delete</button>`;
  });

  /** What a renderer returned, as safe markup: raw() / html`` as is, a DOM node serialised, anything else shown as text. */
  const renderedMarkup = (out) => (out instanceof Raw ? out.html : out instanceof Node ? out.outerHTML : escapeHtml(out));
  /** The renderer a column asks for: a function (legacy, returns markup itself) or the name of a registered one. */
  const columnRenderer = (column) => {
    if (typeof column.render === "function") return { legacy: true, fn: column.render };
    if (typeof column.render === "string") {
      if (renderers[column.render]) return { legacy: false, fn: renderers[column.render] };
      console.warn(`ShimmerDataTable: no renderer named "${column.render}"`);
      return { legacy: false, fn: renderers.text };
    }
    return null;
  };
  const runRenderer = (r, ...args) => (r.legacy ? r.fn(...args) : renderedMarkup(r.fn(...args)));

  // ---- declarative filters -------------------------------------------------------------------------------------------
  // <input name="date_from" data-table-filter="careerTable"> is a filter of that table; its value is sent with every fetch
  // (URL-encoded by appendExtraParams). Buttons: data-table-apply="careerTable", data-table-reset="careerTable".
  const filterBox = (id) => (id ? Array.from(document.querySelectorAll("[data-table-filter]")).filter((el) => el.getAttribute("data-table-filter") === id) : []);
  const collectFilters = (id) => {
    const out = {};
    filterBox(id).forEach((el) => {
      const name = el.getAttribute("name");
      if (!name) return;
      if ((el.type === "checkbox" || el.type === "radio") && !el.checked) return;
      out[name] = el.value;
    });
    return out;
  };

  // Idempotent (element, eventType) rebind — mirrors jQuery's .off(evt).on(evt, fn)
  // so calling setupEventHandlers() more than once on the same DOM node (e.g. a
  // second ShimmerDataTable.init() without an intervening page swap) still only
  // ever has one listener attached, exactly like before.
  const boundHandlers = new WeakMap();
  const rebind = (el, eventType, handler) => {
    if (!el) return;
    let handlers = boundHandlers.get(el);
    if (!handlers) {
      handlers = {};
      boundHandlers.set(el, handlers);
    }
    if (handlers[eventType]) {
      el.removeEventListener(eventType, handlers[eventType]);
    }
    handlers[eventType] = handler;
    el.addEventListener(eventType, handler);
  };

  let apiUrl;
  let tableColumns;
  let currentPage = 1;
  let paginationInfo = {};
  let actions = [];
  let streamingMode = false;
  let exportExcelUrl = "/export/excel";
  let exportPdfUrl = "/export/pdf";
  let exportCheckUrl = "/export/check";
  let exportName = "";
  let infiniteMode = false;
  let infiniteObserver = null;
  let infiniteLoading = false;
  let trimmedPages = 0; // pages dropped from the top of an infinite list (their height is held by a spacer row)
  let restoringTop = false;
  let chunkSize = 100;

  // The page's top progress bar (TopProgress.js), when it has one. Every start() is paired with a done() in a finally.
  // Infinite mode: the cursor the server handed back with page N, to be sent with page N + 1 (it works on any server).
  let nextCursor = null;
  let cursorPage = 0;

  const progressStart = () => window.TopProgress?.start();
  const progressDone = () => window.TopProgress?.done();
  let currentPerPage = 25;
  let extraParamsFn = null;
  let tableId = null;
  let responseMode = "json";
  let selectable = false;
  let groupable = false;
  let groupInline = true;
  let sortKey = null;
  let sortDir = "asc";
  const selectedIds = new Set();

  /**
   * Initialize the table with the given configuration.
   * @param {string} apiUrlParam - The URL for fetching data.
   * @param {Array} columnsParam - An array of column definitions.
   * Each column can have:
   * - {string} key: The data key to display (supports dot notation like 'user.name').
   * - {string} label: The header label for the column.
   * - {string} [type='text']: How to render the cell. Options: 'text', 'badge', 'image', 'html'.
   * - {string} [style]: For 'badge' type, e.g., 'success', 'danger'.
   * - {string} [srcKey]: For 'image' type, the data key for the image source URL.
   * - {string} [altKey]: For 'image' type, the data key for the image alt text.
   * - {boolean} [truncate]: For 'text' type, if the content should be truncated.
   * - {number} [truncateLength=50]: For 'text' type with truncation, the length.
   * - {string} [htmlContent]: For 'html' type, a template string or key containing HTML.
   * - {function} [render]: A custom rendering function (cellValue, rowData, column) => string.
   * @param {Array} actionsParam - An array of action definitions (edit, delete, etc.).
   *   Each action is { label, class, url, action? }, where `label` is icon
   *   markup (e.g. '<i class="bi bi-pencil-square"></i>'). An optional
   *   `text` key gives its human-readable name for the mobile dropdown and
   *   the large-screen pill buttons; if omitted, it's derived from the last
   *   class token (e.g. class "btn btn-sm btn-warning edit" -> "Edit").
   * @param {Object} [optionsParam] - { streaming: bool, chunkSize: number, extraParams: function }.
   *   streaming mode loads the whole result set in sequential chunks
   *   (chunkSize rows each, default 100), appending each chunk to the
   *   table and yielding to the browser between chunks — for tables that
   *   may have thousands of rows, where fetching/rendering it all in one
   *   shot would freeze the UI. Reuses the same paginated endpoint (just
   *   walks through every page); no separate backend support needed.
   *   Regular discrete pagination (prev/next pages) is still the default.
   *   extraParams, if given, is called fresh on every fetch and its
   *   returned object is merged into the query string — e.g. a report
   *   page's own filter dropdowns (status, date range, ...) alongside the
   *   built-in page/perPage/search. Call ShimmerDataTable.refresh() after
   *   changing a filter to re-fetch page 1 with the new values.
   *   mode: 'json' (default) or 'view'. In 'json' mode the endpoint
   *   returns { data, pagination } and this file renders every row
   *   client-side from `columns`. In 'view' mode the endpoint has already
   *   rendered the rows to HTML server-side (see
   *   Shimmerphp\ShimmerDataTable\ShimmerDataTable::renderRows()) using
   *   that exact same `columns`/`actions` shape, sends it back as the
   *   response body with pagination numbers in an X-Shimmer-Pagination
   *   header, and this file just drops that HTML into the table body — no
   *   row data ever reaches the client as parseable JSON, only the
   *   already-decided markup, the same way the dashboard is rendered.
   *   Pick whichever suits the endpoint; both render identically.
   *   selectable: adds a checkbox per row plus a "select all" header
   *   checkbox (both rendered by the PHP template — see
   *   Shimmerphp\ShimmerDataTable\ShimmerDataTable::render()'s `selectable`
   *   option). Selection persists across pagination/search/sort; read it
   *   any time via ShimmerDataTable.getSelectedIds().
   *   groupable: adds a leading expand-toggle column (rendered by the PHP
   *   template — see ShimmerDataTable::render()'s `groupable` option) for
   *   rows the endpoint returns as an aggregate instead of one row per
   *   record — a row with a `group_count` > 1 and a `group_key` string
   *   gets a "N ▸" toggle; clicking it fetches
   *   `${apiUrl}?expand=${encodeURIComponent(group_key)}` and expands the
   *   individual rows inline under the group row (click again to collapse,
   *   see toggleGroupRow()). A row with no
   *   `group_count` (or a `group_count` of 1) — including every row
   *   fetched via `expand` — gets a blank cell instead, so the same
   *   `columns` config renders both the aggregate rows and their
   *   drill-down detail rows.
   *   A column with `sortable: true` in `columnsParam` becomes a clickable
   *   header that re-fetches with `sort`/`sortDir` query params — see
   *   Shimmerphp\ShimmerDataTable\ShimmerDataTable::resolveSort(), which a
   *   controller uses server-side to validate them.
   */
  const init = (apiUrlParam, columnsParam, actionsParam, optionsParam = {}) => {
    shown = { url: null, text: null }; // a new table (or the same one set up again) starts with nothing shown
    apiUrl = apiUrlParam;
    // show_index=false (PHP) / showIndex:false hides the leading row-number column (the one keyed `id`).
    tableColumns = optionsParam.showIndex === false ? columnsParam.filter((c) => c.key !== "id") : columnsParam;
    actions = actionsParam;
    streamingMode = !!optionsParam.streaming;
    // Where the Excel / PDF buttons post the filtered rows (see Shimmerphp\ShimmerDataTable\Export).
    exportExcelUrl = optionsParam.exportExcelUrl || "/export/excel";
    exportPdfUrl = optionsParam.exportPdfUrl || "/export/pdf";
    exportCheckUrl = optionsParam.exportCheckUrl || "/export/check";
    exportName = optionsParam.exportName || "";
    // infiniteScroll: rows arrive page by page as the reader scrolls (one page at a time, unlike
    // `streaming`, which pulls the whole result set in). Search, sort and filters restart from page 1.
    infiniteMode = !!optionsParam.infiniteScroll && !streamingMode;
    infiniteObserver?.disconnect();
    infiniteObserver = null;
    chunkSize = optionsParam.chunkSize || 100;
    tableId = optionsParam.tableId || null;
    // extraParams: a function (legacy), the name of a provider registered with ShimmerDataTable.params(), or nothing — in
    // which case the values come from the inputs that declare data-table-filter="<table id>".
    const custom = typeof optionsParam.extraParams === "function" ? optionsParam.extraParams : typeof optionsParam.extraParams === "string" ? providers[optionsParam.extraParams] : null;
    // options.params: query parameters the page fixes for this table (the view's own status/kind), sent with every fetch
    const fixed = optionsParam.params && typeof optionsParam.params === "object" ? optionsParam.params : null;
    extraParamsFn = tableId || custom || fixed ? () => ({ ...(fixed || {}), ...collectFilters(tableId), ...(custom ? custom() || {} : {}) }) : null;
    responseMode = optionsParam.mode === "view" ? "view" : "json";
    selectable = !!optionsParam.selectable;
    groupable = !!optionsParam.groupable;
    // Expanding a grouped row just expands the table (the detail rows open under it). A dialog is only used when a table asks for it with groupMode: "modal".
    groupInline = optionsParam.groupMode !== "modal";
    expandViewName = optionsParam.expandView ?? null;
    sortKey = null;
    sortDir = "asc";
    selectedIds.clear();

    bindDeleteHandlers();
    bindGroupToggleHandlers();
    clearModalsAndBackdrops();

    const savedPage = 1;
    const savedSearchQuery = "";

    if (savedPage) {
      currentPage = Number.parseInt(savedPage, 10);
    }


    if (savedSearchQuery) {
      const searchInput = document.querySelector("#searchInput");
      if (searchInput) searchInput.value = savedSearchQuery;
    }

    if (streamingMode) {
      streamAllData(savedSearchQuery || "");
    } else {
      fetchData(currentPage, savedSearchQuery || "");
    }

    setupEventHandlers();
    if (infiniteMode) setupInfiniteScroll();
  };

  // Only triggers after user stops typing for 400ms.
  // Every action's `url` ends in a consistent verb segment (show/update/
  // delete) across every existing table, unlike `class`, which sometimes
  // omits it (e.g. "btn btn-sm btn-info" with no trailing "view") — so the
  // URL, not the class, is what derivation should key off.
  const ACTION_VERB_LABELS = { show: "View", update: "Edit", delete: "Delete" };

  /** action.text if given, else derived from action.action/url's trailing verb segment (e.g. ".../update/" -> "Edit"). */
  const actionText = (action) => {
    if (action.text) {
      return action.text;
    }
    if (action.action === "delete") {
      return ACTION_VERB_LABELS.delete;
    }
    const segments = (action.url || "").split("/").filter(Boolean);
    const verb = segments[segments.length - 1] || "";
    return (
      ACTION_VERB_LABELS[verb] ||
      verb
        .split(/[-_]/)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(" ")
    );
  };

  /**
   * The action's own icon: its `label` is Bootstrap Icons markup written by the developer ('<i class="bi bi-eye"></i>').
   * Only the icon's class is taken from it, and only if it is a plain `bi bi-name`; the element is rebuilt here, so nothing
   * else in the label (and nothing from a row) ever reaches the page. No icon in the label -> no icon.
   */
  const actionIcon = (action) => {
    const m = /^\s*<i class="(bi bi-[a-z0-9-]+)"/.exec(String(action.label ?? ""));
    return m ? `<i class="${m[1]}" aria-hidden="true"></i> ` : "";
  };

  const debounce = (func, delay = 600) => {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => {
        func.apply(this, args);
      }, delay);
    };
  };

  const clearModalsAndBackdrops = () => {
    localStorage.removeItem("searchQuery");
    const backdrops = document.querySelectorAll(".modal-backdrop.fade.show");
    for (let i = 0; i < backdrops.length; i++) {
      backdrops[i].remove();
    }

    // init() runs synchronously/inline, which can be before bootstrap's own
    // (deferred) <script> has executed on a fresh full page load — there's
    // nothing to clean up yet in that case anyway (a stray open modal can
    // only exist from a page the user already interacted with, by which
    // point bootstrap has long since loaded), so skip rather than throw.
    if (typeof bootstrap === "undefined") return;

    const modals = document.querySelectorAll(".modal");
    for (let i = 0; i < modals.length; i++) {
      const bootstrapModalInstance = bootstrap.Modal.getInstance(modals[i]);
      if (bootstrapModalInstance) {
        bootstrapModalInstance.hide();
      }
    }
  };

  // Advanced — Can cancel stale requests
  let currentAbortController = null;

  const appendExtraParams = (url) => {
    if (!extraParamsFn) return url;
    const extra = extraParamsFn() || {};
    for (const [key, value] of Object.entries(extra)) {
      if (value === undefined || value === null || value === "") continue;
      url += `&${encodeURIComponent(key)}=${encodeURIComponent(value)}`;
    }
    return url;
  };

  const appendSortParams = (url) => {
    if (!sortKey) return url;
    return `${url}&sort=${encodeURIComponent(sortKey)}&sortDir=${sortDir}`;
  };


  /**
   * Keeps a very long infinite list light: only the newest MAX_PAGES pages stay in the page. Older rows are
   * removed and one spacer row holds their height, so the scroll bar and position do not jump. Scrolling back up
   * to the spacer loads those pages again (one at a time) and trims the far end instead.
   */
  const MAX_PAGES = 8;

  const spacerRow = (body) => {
    let spacer = body.querySelector("#shimmerTopSpacer");
    if (!spacer) {
      body.insertAdjacentHTML(
        "afterbegin",
        `<tr id="shimmerTopSpacer" aria-hidden="true"><td class="shimmer-top-spacer" colspan="${tableColumns.length + 1 + (selectable ? 1 : 0) + (groupable ? 1 : 0)}" style="height:0;padding:0;border:0"></td></tr>`,
      );
      spacer = body.querySelector("#shimmerTopSpacer");
      if (infiniteObserver && window.IntersectionObserver) {
        new IntersectionObserver(
          (entries) => {
            if (entries[0].isIntersecting) ensureTopWindow();
          },
          { root: infiniteRoot(), rootMargin: "800px 0px 0px 0px" },
        ).observe(spacer);
      }
    }
    return spacer;
  };

  const pagesInDom = (body) => [...new Set([...body.querySelectorAll("tr[data-pg]")].map((tr) => Number(tr.dataset.pg)))].sort((a, b) => a - b);

  const windowRows = (body, from) => {
    let pages = pagesInDom(body);
    while (pages.length > MAX_PAGES) {
      const page = from === "top" ? pages[0] : pages[pages.length - 1];
      const rows = [...body.querySelectorAll(`tr[data-pg="${page}"]`)];
      if (from === "top") {
        const height = rows.reduce((sum, tr) => sum + tr.offsetHeight, 0);
        const cell = spacerRow(body).firstElementChild;
        cell.style.height = (parseFloat(cell.style.height) || 0) + height + "px";
        trimmedPages = page;
      } else {
        // the far end goes instead: the next scroll to the bottom loads it again
        currentPage = page - 1;
        paginationInfo.has_more = true;
      }
      rows.forEach((tr) => tr.remove());
      pages = pagesInDom(body);
    }
  };

  /**
   * Keeps the rows the reader is looking at (or about to reach) loaded when older pages were trimmed away.
   * The spacer row stands for pages 1..trimmedPages. Near its bottom edge the next page above is restored, and again
   * while the spacer is still close (an IntersectionObserver alone fires once per entry, which left a tall blank gap
   * after a fast scroll up). When the viewport is deep inside the spacer (scroll bar dragged up) the window is
   * rebuilt at the page that position stands for, instead of crawling one page at a time through blank space.
   */
  const ensureTopWindow = () => {
    if (restoringTop || infiniteLoading || trimmedPages < 1) return;
    const body = document.querySelector("#dynamicTableBody");
    const spacer = body?.querySelector("#shimmerTopSpacer");
    const root = infiniteRoot();
    if (!spacer || !root) return;
    const view = root.getBoundingClientRect();
    const head = root.querySelector("thead th")?.getBoundingClientRect().bottom ?? view.top; // the th cells are the sticky part, the thead itself scrolls away
    const box = spacer.getBoundingClientRect();
    if (box.bottom < view.top - 800 || box.top > view.bottom) return; // the spacer is well above (or below) what is on screen
    const perPage = spacer.offsetHeight / trimmedPages;
    const depth = head - box.top; // how far the first visible row line is below the spacer's top
    const target = Math.min(trimmedPages, Math.max(1, Math.floor(Math.max(0, depth) / perPage) + 1));
    if (target < trimmedPages && box.bottom > head + perPage) jumpToPage(target, body, spacer);
    else restoreTopPage();
  };

  const jumpToPage = async (target, body, spacer) => {
    restoringTop = true;
    try {
      const perPage = spacer.offsetHeight / trimmedPages;
      body.querySelectorAll("tr[data-pg]").forEach((tr) => tr.remove());
      let tr = spacer.nextElementSibling;
      while (tr) {
        const next = tr.nextElementSibling;
        tr.remove();
        tr = next;
      }
      trimmedPages = target - 1;
      if (trimmedPages === 0) spacer.remove();
      else spacer.firstElementChild.style.height = perPage * trimmedPages + "px";
      paginationInfo.has_more = true;
      nextCursor = null;
      currentPage = target - 1;
    } finally {
      restoringTop = false;
    }
    await fetchData(target, document.querySelector("#searchInput")?.value ?? "");
    ensureTopWindow();
  };

  const restoreTopPage = async () => {
    if (restoringTop || trimmedPages < 1) return;
    const body = document.querySelector("#dynamicTableBody");
    if (!body) return;
    restoringTop = true;
    const page = trimmedPages;
    try {
      const search = document.querySelector("#searchInput")?.value ?? "";
      let url = `${apiUrl}?page=${page}&perPage=${currentPerPage}`;
      if (search.trim() !== "") url += `&search=${encodeURIComponent(search)}`;
      url = appendSortParams(appendExtraParams(url)) + "&infinite=1";
      const response = await (window.fetchWithRetry || fetch)(url, { headers: { Accept: "application/json" } });
      if (!response.ok) return;
      const { data } = await response.json();
      const spacer = spacerRow(body);
      const startId = (page - 1) * currentPerPage + 1;
      const html = (data || []).map((item, index) => buildDataRowHtml(item, index, startId, { detail: false })).join("");
      spacer.insertAdjacentHTML("afterend", html);
      let added = 0;
      for (let tr = spacer.nextElementSibling; tr && !tr.hasAttribute("data-pg"); tr = tr.nextElementSibling) {
        tr.setAttribute("data-pg", page);
        added += tr.offsetHeight;
      }
      const cell = spacer.firstElementChild;
      cell.style.height = Math.max(0, (parseFloat(cell.style.height) || 0) - added) + "px";
      trimmedPages = page - 1;
      if (trimmedPages === 0) spacer.remove();
      bindDeleteHandlers();
      windowRows(body, "bottom");
    } catch (e) {
      /* the rows simply stay as they were */
    } finally {
      restoringTop = false;
      if (trimmedPages > 0) requestAnimationFrame(ensureTopWindow);
    }
  };

  // What the table is showing, as the server sent it: the same URL answered with the same text changes nothing on screen, so it is not drawn
  // again (expanded rows, selection and scroll stay where they are, and the browser skips the layout work).
  let shown = { url: null, text: null };

  const fetchData = async (page, search = "") => {
    currentPage = page;
    const appending = infiniteMode && page > 1;
    infiniteLoading = true;
    if (!appending) {
      nextCursor = null;
      trimmedPages = 0;
      showLoadingOverlay();
      // A new search / sort / filter starts again from the top of the list.
      if (infiniteMode) {
        const box = infiniteRoot();
        if (box) box.scrollTop = 0;
      }
    }

    if (currentAbortController) {
      currentAbortController.abort();
    }

    currentAbortController = new AbortController();

    // New loads (first, search, sort, filter, page change) show the bar; an infinite-scroll chunk appended below does not,
    // or a long scroll would sweep it again every few hundred milliseconds.
    const tracked = !appending;
    if (tracked) progressStart();

    try {
      let url = `${apiUrl}?page=${page}&perPage=${currentPerPage}`;
      if (search && search.trim() !== "") {
        url += `&search=${encodeURIComponent(search)}`;
      }
      url = appendSortParams(appendExtraParams(url));
      // Asks the endpoint for BaseModel::paginate()'s infinite mode: no COUNT(*), just "is there more".
      if (infiniteMode) {
        url += "&infinite=1";
        if (page > 1 && nextCursor && cursorPage === page - 1) url += `&cursor=${encodeURIComponent(nextCursor)}`;
      }

      const response = await (window.fetchWithRetry || fetch)(url, {
        method: "GET",
        headers: {
          "Content-Type": "application/json",
          "Accept": responseMode === "view" ? "text/html" : "application/json"
        },
        signal: currentAbortController.signal
      });

      if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`HTTP error! Status: ${response.status} - ${errorText}`);
      }

      if (responseMode === "view") {
        const html = await response.text();
        const paginationHeader = response.headers.get("X-Shimmer-Pagination");
        paginationInfo = paginationHeader ? JSON.parse(paginationHeader) : {};
        const tableBody = document.querySelector("#dynamicTableBody");
        const same = !appending && shown.url === url && shown.text === html;
        shown = appending ? { url: null, text: null } : { url, text: html };
        if (same) {
          // identical to what is on screen: nothing to draw
        } else if (tableBody && appending) {
          tableBody.insertAdjacentHTML("beforeend", html);
        } else if (tableBody) {
          tableBody.innerHTML = html || `<tr><td colspan="${tableColumns.length}">No records found.</td></tr>`;
        }
      } else {
        const text = await response.text();
        const { data, pagination } = JSON.parse(text);
        paginationInfo = pagination;
        nextCursor = pagination?.next_cursor ?? null;
        cursorPage = page;
        const body = document.querySelector("#dynamicTableBody");
        const before = body ? body.children.length : 0;
        const same = !appending && shown.url === url && shown.text === text;
        shown = appending ? { url: null, text: null } : { url, text };
        if (!same) {
          populateTable(data, page, appending);
          if (infiniteMode && body) {
            [...body.children].slice(appending ? before : 0).forEach((tr) => tr.setAttribute("data-pg", page));
            windowRows(body, "top");
          }
        }
      }
      renderPaginationInfo();
      renderPaginationLinks();

    } catch (error) {
      if (error?.name === "AbortError") return; // a newer request (or leaving the page) replaced this one: nothing failed
      console.error("Error fetching data:", error);
      shown = { url: null, text: null }; // the error row replaces what was shown: the next answer must be drawn
      const tableBody = document.querySelector("#dynamicTableBody");
      if (tableBody) {
        tableBody.innerHTML = `<tr><td colspan="${tableColumns.length}">Error fetching data. Please try again.</td></tr>`;
      }
    } finally {
      if (tracked) progressDone();
      infiniteLoading = false;
      hideLoadingOverlay();
      // The new rows may still not fill the scroll area — let the sentinel ask for the next page.
      if (infiniteMode) requestAnimationFrame(checkInfiniteSentinel);
    }
  };

  /**
   * Infinite scroll: a 1px sentinel after the table; when it comes within 240px of the visible
   * area (of the table's own scroll box if it has one, else the page) the next page is fetched
   * and appended. Exposed through the `infinite_scroll` render option / `infiniteScroll` init option.
   */
  const infiniteRoot = () => document.querySelector(".shimmer-scroll");

  const hasMorePages = () =>
    paginationInfo.has_more !== undefined ? !!paginationInfo.has_more : currentPage < (paginationInfo.total_pages || 1);

  const checkInfiniteSentinel = () => {
    const sentinel = document.getElementById("shimmerInfiniteSentinel");
    if (!sentinel || infiniteLoading || !hasMorePages()) return;
    const root = infiniteRoot();
    const limit = (root ? root.getBoundingClientRect().bottom : window.innerHeight) + 600;
    if (sentinel.getBoundingClientRect().top <= limit) {
      fetchData(currentPage + 1, document.querySelector("#searchInput")?.value ?? "");
    }
  };

  const setupInfiniteScroll = () => {
    const table = document.querySelector("#dynamicTableBody")?.closest("table");
    if (!table) return;

    document.getElementById("shimmerInfiniteSentinel")?.remove();
    table.insertAdjacentHTML("afterend", '<div id="shimmerInfiniteSentinel" style="height:1px"></div>');
    document.querySelectorAll(".pagination-links").forEach((el) => (el.innerHTML = ""));

    infiniteObserver = new IntersectionObserver(checkInfiniteSentinel, {
      root: infiniteRoot(),
      rootMargin: "0px 0px 600px 0px",
    });
    infiniteObserver.observe(document.getElementById("shimmerInfiniteSentinel"));

    const box = infiniteRoot();
    if (box && !box.dataset.topWindow) {
      box.dataset.topWindow = "1";
      let queued = false;
      box.addEventListener(
        "scroll",
        () => {
          if (queued || trimmedPages < 1) return;
          queued = true;
          requestAnimationFrame(() => {
            queued = false;
            ensureTopWindow();
          });
        },
        { passive: true },
      );
    }
  };

  /**
   * Fetches every page of the result set in sequence, appending each chunk
   * to the table instead of replacing it, with a yield back to the browser
   * between chunks (via requestAnimationFrame) so painting/input aren't
   * blocked while a large dataset loads. Pagination links stay empty in
   * this mode — there's nothing to page through once everything streams in.
   */
  const streamAllData = async (search = "") => {
    shown = { url: null, text: null }; // the body is emptied and filled by chunks: a later page fetch must draw
    const tableBody = document.querySelector("#dynamicTableBody");
    if (tableBody) tableBody.innerHTML = "";
    document.querySelectorAll(".pagination-links").forEach((el) => (el.innerHTML = ""));
    showLoadingOverlay();

    let page = 1;
    let totalPages = 1;
    let totalItems = 0;
    let loaded = 0;

    progressStart();
    try {
      do {
        let url = `${apiUrl}?page=${page}&perPage=${chunkSize}`;
        if (search && search.trim() !== "") {
          url += `&search=${encodeURIComponent(search)}`;
        }
        url = appendSortParams(appendExtraParams(url));

        const response = await (window.fetchWithRetry || fetch)(url, {
          method: "GET",
          headers: { "Content-Type": "application/json", "Accept": "application/json" },
        });

        if (!response.ok) {
          const errorText = await response.text();
          throw new Error(`HTTP error! Status: ${response.status} - ${errorText}`);
        }

        const { data, pagination } = await response.json();
        paginationInfo = pagination;
        totalPages = pagination.total_pages || 1;
        totalItems = pagination.total_items || 0;

        populateTable(data, page, page > 1);
        loaded += data ? data.length : 0;

        const suffix = loaded < totalItems ? "…" : "";
        const info = document.querySelector("#paginationInfo");
        if (info) info.innerHTML = `Loaded ${loaded} of ${totalItems} entries${suffix}`;

        page++;

        if (page <= totalPages) {
          await new Promise((resolve) => requestAnimationFrame(resolve));
        }
      } while (page <= totalPages);
    } catch (error) {
      console.error("Error streaming data:", error);
    } finally {
      progressDone();
      hideLoadingOverlay();
    }
  };

  // A column's header and cells share one alignment class (PHP's alignClass() mirrors this).
  const alignClass = (column) =>
    column.key === "actions"
      ? "text-center"
      : { center: "text-center", right: "text-end", left: "text-start" }[column.align] || "";

  /**
   * Row windowing for very large pages (numbered-page mode only). Above WINDOW_MIN_ROWS rows the table keeps only the rows
   * near the viewport in the DOM; a spacer row above and one below hold the height of the rest, so the scroll bar and the
   * position stay true. Small pages are not touched. It needs a scroll box: a table without one gets a 70vh box wrapped around
   * it, taken away again when a small page loads. Rows are rebuilt from the data by buildDataRowHtml(), so every row keeps its
   * number, its selection state and its actions; the row height is measured once (an average over the first rows).
   * Not used in infinite, streaming, grouped or server-rendered ("view") mode, which have their own ways of staying light.
   */
  const WINDOW_MIN_ROWS = 200;
  const WINDOW_OVERSCAN = 20;
  let windowState = null;

  const windowing = () => !infiniteMode && !streamingMode && !groupable && responseMode !== "view";

  const vSpacer = (cls, px, cols) =>
    `<tr class="shimmer-vspacer ${cls}" aria-hidden="true"><td colspan="${cols}" style="height:${px}px;padding:0;border:0"></td></tr>`;

  const windowRowsHtml = (from, to) => {
    let html = "";
    for (let i = from; i < to; i++) {
      html += buildDataRowHtml(windowState.data[i], i, windowState.startId, { detail: false }).replace("<tr ", `<tr aria-rowindex="${i + 2}" `);
    }
    return html;
  };

  // Long text is cut to one line to give the table room; the full text is one hover away.
  const decorateRows = (body) => {
    body.querySelectorAll("td:not([title])").forEach((td) => {
      const text = td.textContent.trim();
      if (text.length > 40 && !td.querySelector("button, a, input")) td.title = text;
    });
    bindDeleteHandlers();
  };

  const paintWindow = (force = false) => {
    const w = windowState;
    const body = document.querySelector("#dynamicTableBody");
    if (!w || !body) return;
    const n = w.data.length;
    const head = w.table.tHead ? w.table.tHead.offsetHeight : 0;
    const top = Math.max(0, w.scroller.scrollTop - head);
    const visible = Math.ceil(w.scroller.clientHeight / w.rowH) + 1;
    const vTop = Math.floor(top / w.rowH);
    // still inside what is rendered, with a few rows to spare at each end (or at the very start / end of the data)? nothing to do
    if (!force && w.first >= 0 && (vTop - 4 >= w.first || w.first === 0) && (vTop + visible + 4 <= w.last || w.last === n)) return;
    let first = Math.max(0, vTop - WINDOW_OVERSCAN);
    first -= first % 2; // an even first row keeps the zebra stripes on the same rows however far it scrolls
    const last = Math.min(n, first + visible + 2 * WINDOW_OVERSCAN);
    body.innerHTML = vSpacer("shimmer-vtop", first * w.rowH, w.cols) + windowRowsHtml(first, last) + vSpacer("shimmer-vbottom", (n - last) * w.rowH, w.cols);
    w.first = first;
    w.last = last;
    decorateRows(body);
  };

  const teardownWindow = () => {
    const w = windowState;
    if (!w) return;
    windowState = null;
    w.scroller.removeEventListener("scroll", w.onScroll);
    w.table.removeAttribute("aria-rowcount");
    if (w.wrapped && w.scroller.parentNode) {
      w.scroller.parentNode.insertBefore(w.table, w.scroller);
      w.scroller.remove();
    }
  };

  const startWindow = (data, startId, body) => {
    teardownWindow();
    const table = body.closest("table");
    let scroller = table.parentElement.classList.contains("shimmer-scroll") ? table.parentElement : null;
    let wrapped = false;
    if (!scroller) {
      scroller = document.createElement("div");
      scroller.className = "shimmer-scroll";
      scroller.style.maxHeight = "70vh";
      scroller.style.maxHeight = "70dvh"; // follows the phone's address bar; an older browser keeps the line above
      table.parentNode.insertBefore(scroller, table);
      scroller.appendChild(table);
      wrapped = true;
    }
    const cols = tableColumns.length + 1 + (selectable ? 1 : 0) + (groupable ? 1 : 0);
    const state = { data, startId, table, scroller, wrapped, cols, rowH: 0, first: -1, last: -1, raf: 0 };
    state.onScroll = () => {
      if (state.raf) return;
      state.raf = requestAnimationFrame(() => {
        state.raf = 0;
        paintWindow();
      });
    };
    windowState = state;
    // measure the real row height once, on the first rows
    const probe = Math.min(30, data.length);
    body.innerHTML = windowRowsHtml(0, probe);
    const rows = [...body.querySelectorAll("tr")];
    state.rowH = Math.max(20, rows.reduce((sum, tr) => sum + tr.getBoundingClientRect().height, 0) / Math.max(1, rows.length));
    scroller.scrollTop = 0;
    table.setAttribute("aria-rowcount", String(data.length + 1));
    scroller.addEventListener("scroll", state.onScroll, { passive: true });
    paintWindow(true);
  };

  window.addEventListener("resize", () => paintWindow(true));

  const populateTable = (data, page, append = false) => {
    const tableBody = document.querySelector("#dynamicTableBody");
    if (!tableBody) return;
    if (!append) {
      tableBody.innerHTML = "";
      rowStore.clear();
    }

    const startId = (page - 1) * (paginationInfo.items_per_page || 0) + 1;

    if (!data || data.length < 1) {
      if (!append) {
        tableBody.innerHTML = `<tr><td colspan="${tableColumns.length + 1 + (selectable ? 1 : 0) + (groupable ? 1 : 0)}">No records found.</td></tr>`;
        const info = document.querySelector("#paginationInfo");
        if (info) info.innerHTML = "Showing 0 entries";
        document.querySelectorAll(".pagination-links").forEach((el) => (el.innerHTML = ""));
      }
      return;
    }

    if (!append && windowing() && data.length > WINDOW_MIN_ROWS) {
      startWindow(data, startId, tableBody);
      return;
    }
    teardownWindow();

    // one HTML string and one insertion: a row at a time would make the browser lay the table out again for each
    let rowsHtml = "";
    for (let index = 0; index < data.length; index++) {
      rowsHtml += buildDataRowHtml(data[index], index, startId, { detail: false });
    }
    tableBody.insertAdjacentHTML("beforeend", rowsHtml);

    // Long text is cut to one line to give the table room; the full text is one hover away.
    tableBody.querySelectorAll("td:not([title])").forEach((td) => {
      const text = td.textContent.trim();
      if (text.length > 40 && !td.querySelector("button, a, input")) td.title = text;
    });

    bindDeleteHandlers();
  };

  /**
   * Builds one <tr>...</tr> for a data row — shared between a table's
   * normal rows (populateTable) and a group row's inline drill-down rows
   * (toggleGroupRow), so both render identically from the same `columns`
   * config. `opts.detail` marks a drill-down row (indented, no expand
   * toggle of its own, tagged with data-group-detail-for so it can be
   * collapsed again later).
   */
  const buildDataRowHtml = (item, index, startId, opts = {}) => {
    rowStore.set(String(item.entry_id ?? item.id ?? ""), item);
    const isDetail = !!opts.detail;
    const rowClass = isDetail ? "text-muted group-detail-row" : "text-muted";
    const groupAttr = isDetail && opts.groupKey ? ` data-group-detail-for="${escapeHtml(String(opts.groupKey))}"` : "";
    const rowNoAttr = isDetail ? "" : ` data-row-no="${startId + index}"`;
    let row = `<tr class="${rowClass}"${groupAttr}${rowNoAttr}>`;

    if (selectable) {
      const checked = selectedIds.has(String(item.id)) ? " checked" : "";
      row += `<td><input type="checkbox" class="form-check-input row-select-checkbox" value="${esc(safeId(item.id))}"${checked}></td>`;
    }

    if (groupable) {
      row += buildGroupToggleCell(item, isDetail);
    }

    for (let colIndex = 0; colIndex < tableColumns.length; colIndex++) {
        const column = tableColumns[colIndex];

        const customRenderer = column.key === "actions" ? columnRenderer(column) : null;
        if (customRenderer) {
          row += `<td class="text-center align-middle">${runRenderer(customRenderer, item.id, item, column)}</td>`;
        } else if (column.key === "actions") {
          // An action with a `permission` slug (see helpers.php's can(),
          // mirrored client-side in Permissions.js) is dropped from the
          // row entirely rather than shown disabled — this is UI/UX only,
          // hiding a button nobody without the permission could actually
          // use; the endpoint it points at still enforces the real check
          // server-side regardless of what this filters out.
          const visibleActions = (Array.isArray(actions) ? actions : []).filter(
            (action) => !action.permission || typeof window.can !== "function" || window.can(action.permission)
          );

          if (groupable && !isDetail && item.group_count > 1) {
            row += `<td></td>`;
          } else if (visibleActions.length > 0) {
            row += `
          <td class="text-center align-middle sdt-actions">
            <div class="d-flex flex-wrap justify-content-center gap-1">
              ${visibleActions.map(action => {
              const text = actionText(action);
              if (action.action === "delete") {
                return `
                      <button
                        class="${esc(action.class)} delete" data-action="delete"
                        data-id="${esc(safeId(item.id))}"
                        data-url="${esc(action.url)}"
                      >${actionIcon(action)}${esc(text)}</button>
                    `;
              } else {
                const url = esc(safeUrl(action.url + encodeURIComponent(item.id ?? "")));
                return `
                      <a href="${url}" class="${esc(action.class)}">${actionIcon(action)}${esc(text)}</a>
                    `;
              }
            }).join("")}
            </div>
          </td>`;
          }
        } else {
          // Determine the raw cell content based on column key or concatenation
          let rawCellContent = "";

          if (column.key1 && column.key2 && column.concat !== undefined) {
            const value1 = getValueFromNestedKey(item, column.key1) ?? '';
            const value2 = getValueFromNestedKey(item, column.key2) ?? '';

            const concat = typeof column.concat === 'string' ? column.concat : ' ';

            rawCellContent = `${value1}${concat}${value2}`;
          } else if (column.key) {
            rawCellContent = getValueFromNestedKey(item, column.key);
          }

          // Special handling for 'id' column to show row number
          if (column.key === "id") {
            rawCellContent = isDetail && opts.rowPrefix ? `${opts.rowPrefix}.${index + 1}` : startId + index;
          }

          // Render the cell content using the flexible rendering function
          row += renderCellContent(column, rawCellContent, item);
        }
    }

    row += "</tr>";
    return row;
  };

  /**
   * The leading expand-toggle <td> for a groupable table — a badge with the
   * row's group_count and a chevron when it's an aggregate row (group_count
   * > 1), otherwise blank. A drill-down/detail row (isDetail) never gets a
   * toggle of its own, and neither does a group of exactly 1 (nothing to
   * expand into).
   */
  const buildGroupToggleCell = (item, isDetail) => {
    if (isDetail || !item.group_count || item.group_count <= 1 || !item.group_key) {
      return `<td></td>`;
    }
    const key = escapeHtml(String(item.group_key));
    // text-nowrap — without it, this cell's own narrow column width (see
    // ShimmerDataTable::render()'s "width: 1%" on its <th>) wrapped the
    // chevron onto its own line above the badge, stretching every row's
    // height to fit that instead of sitting inline on one row.
    return `
      <td class="text-center text-nowrap sdt-group-cell">
        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none group-expand-toggle d-inline-flex align-items-center gap-1"
          data-group-key="${key}" aria-expanded="false" title="Show all ${Number(item.group_count) || 0} entries">
          <i class="bi bi-chevron-right"></i><span class="badge bg-secondary">${Number(item.group_count) || 0}</span>
        </button>
      </td>`;
  };

  /**
   * Lazily builds the one shared "group detail" modal (search box + a
   * scrollable, striped table) — created once on first use and reused for
   * every dialog-mode group row on the page, so no per-page markup is needed.
   */
  const ensureGroupDetailModal = () => {
    let modal = document.getElementById("shimmerGroupDetailModal");
    if (modal) return modal;

    document.body.insertAdjacentHTML(
      "beforeend",
      `
      <div class="modal fade" id="shimmerGroupDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="shimmerGroupDetailTitle">Entries</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <input type="text" class="form-control form-control-sm mb-2" id="shimmerGroupDetailSearch" placeholder="Search these entries...">
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead>
                    <tr id="shimmerGroupDetailHeadRow"></tr>
                  </thead>
                  <tbody id="shimmerGroupDetailBody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>`,
    );
    modal = document.getElementById("shimmerGroupDetailModal");

    // Filtering what's already loaded in the modal is client-side only: the
    // fetch is capped at paginate()'s own 500-row ceiling.
    modal.querySelector("#shimmerGroupDetailSearch").addEventListener("input", (event) => {
      const term = event.target.value.trim().toLowerCase();
      modal.querySelectorAll("#shimmerGroupDetailBody > tr").forEach((tr) => {
        tr.style.display = !term || tr.textContent.toLowerCase().includes(term) ? "" : "none";
      });
    });

    return modal;
  };

  /**
   * Opens the group detail modal for a clicked expand-toggle button —
   * fetches every raw row the group collapses (`expand=` on the same
   * endpoint the table already uses) into a searchable table in the modal.
   */
  const openGroupDetailModal = async (button) => {
    const groupKey = button.dataset.groupKey;
    const row = button.closest("tr");
    if (!groupKey || !row || typeof bootstrap === "undefined") return;

    const modal = ensureGroupDetailModal();
    const title = modal.querySelector("#shimmerGroupDetailTitle");
    const headRow = modal.querySelector("#shimmerGroupDetailHeadRow");
    const body = modal.querySelector("#shimmerGroupDetailBody");
    const searchInput = modal.querySelector("#shimmerGroupDetailSearch");
    const colspan = tableColumns.length + (groupable ? 1 : 0) + (selectable ? 1 : 0);
    searchInput.value = "";

    const leadingBlankHeaders = "<th></th>".repeat((groupable ? 1 : 0) + (selectable ? 1 : 0));
    headRow.innerHTML = leadingBlankHeaders + tableColumns.map((c) => `<th>${escapeHtml(c.label ?? "")}</th>`).join("");

    const cells = Array.from(row.querySelectorAll("td")).slice(groupable ? 1 : 0);
    title.textContent = cells.map((td) => td.textContent.trim()).filter(Boolean).join(" · ") || "Entries";

    body.innerHTML = `<tr><td colspan="${colspan}" class="text-center text-muted p-4">Loading…</td></tr>`;
    bootstrap.Modal.getOrCreateInstance(modal).show();

    try {
      const url = appendExtraParams(`${apiUrl}?expand=${encodeURIComponent(groupKey)}&perPage=500`);
      const response = await (window.fetchWithRetry || fetch)(url, {
        method: "GET",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
      });
      if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

      const { data, pagination } = await response.json();
      const rows = data || [];
      body.innerHTML = rows.length
        ? rows.map((item, idx) => buildDataRowHtml(item, idx, 1, { detail: true, rowPrefix: row.dataset.rowNo })).join("")
        : `<tr><td colspan="${colspan}" class="text-center text-muted p-4">No entries found.</td></tr>`;

      if (pagination?.total_items > rows.length) {
        body.insertAdjacentHTML(
          "beforeend",
          `<tr><td colspan="${colspan}" class="text-center text-muted small">Showing the first ${rows.length} of ${pagination.total_items} — use the search box above to narrow further.</td></tr>`,
        );
      }
    } catch (error) {
      console.error("Error loading group detail:", error);
      body.innerHTML = `<tr><td colspan="${colspan}" class="text-center text-danger p-4">Error loading entries. Please try again.</td></tr>`;
    }
  };

  /**
   * Expands or collapses a group row in place: the raw rows the group
   * collapses (`expand=` on the same endpoint the table already uses — see
   * AuditLogController::logs()/VisitorController's grouped query for what a
   * group_key means) are fetched once and inserted right under the group
   * row, tagged with data-group-detail-for so a second click removes them.
   */
  const toggleGroupRow = async (button) => {
    const groupKey = button.dataset.groupKey;
    const row = button.closest("tr");
    if (!groupKey || !row) return;

    const icon = button.querySelector("i");
    const detailRows = () => Array.from(document.querySelectorAll("tr[data-group-detail-for]")).filter((tr) => tr.dataset.groupDetailFor === groupKey);

    // Open is whatever the page shows: the button says so, or its rows are there (a redraw can reset the button and leave the rows).
    // A click always closes an open group at once, also while its rows are still on their way: that answer is then thrown away.
    if (button.getAttribute("aria-expanded") === "true" || button.dataset.loading === "1" || detailRows().length > 0) {
      button.dataset.loadToken = ""; // an answer still on its way no longer belongs to anything
      delete button.dataset.loading;
      detailRows().forEach((tr) => tr.remove());
      button.setAttribute("aria-expanded", "false");
      button.title = button.dataset.showTitle || button.title;
      icon?.classList.replace("bi-chevron-down", "bi-chevron-right");
      row.classList.remove("group-open");
      return;
    }

    const colspan = tableColumns.length + (groupable ? 1 : 0) + (selectable ? 1 : 0);
    const token = String(Date.now()) + Math.random();
    button.dataset.loadToken = token;
    button.dataset.loading = "1";
    button.dataset.showTitle = button.title;
    button.title = "Hide these entries";
    button.setAttribute("aria-expanded", "true");
    icon?.classList.replace("bi-chevron-right", "bi-chevron-down");
    row.classList.add("group-open");
    row.insertAdjacentHTML("afterend", `<tr class="group-detail-row" data-group-detail-for="${escapeHtml(groupKey)}"><td colspan="${colspan}" class="text-center text-muted small">Loading…</td></tr>`);

    try {
      // Same extra filters as the main table's own fetches, so a group's
      // rows follow whatever the page's filter card has active.
      const url = appendExtraParams(`${apiUrl}?expand=${encodeURIComponent(groupKey)}&perPage=500`);
      const response = await (window.fetchWithRetry || fetch)(url, { method: "GET", headers: { "Content-Type": "application/json", "Accept": "application/json" } });
      if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);

      const { data, pagination } = await response.json();
      if (button.dataset.loadToken !== token) return; // closed (or reopened) while this was loading
      const rows = data || [];
      let html = rows.map((item, idx) => buildDataRowHtml(item, idx, 1, { detail: true, groupKey, rowPrefix: row.dataset.rowNo })).join("");
      if (!rows.length) html = `<tr class="group-detail-row" data-group-detail-for="${escapeHtml(groupKey)}"><td colspan="${colspan}" class="text-center text-muted small">No entries found.</td></tr>`;
      else if (pagination?.total_items > rows.length) html += `<tr class="group-detail-row" data-group-detail-for="${escapeHtml(groupKey)}"><td colspan="${colspan}" class="text-center text-muted small">Showing the first ${rows.length} of ${pagination.total_items} entries.</td></tr>`;
      // A long group pushes its own arrow off the screen, so the last line closes it too.
      if (rows.length > 5) html += `<tr class="group-detail-row group-detail-end" data-group-detail-for="${escapeHtml(groupKey)}"><td colspan="${colspan}" class="text-center small"><button type="button" class="btn btn-sm btn-link text-decoration-none group-collapse" data-group-key="${escapeHtml(groupKey)}"><i class="bi bi-chevron-up"></i> Hide these ${rows.length} entries</button></td></tr>`;
      detailRows().forEach((tr) => tr.remove());
      row.insertAdjacentHTML("afterend", html);
    } catch (error) {
      if (button.dataset.loadToken !== token) return;
      console.error("Error loading group detail:", error);
      detailRows().forEach((tr) => tr.remove());
      row.insertAdjacentHTML("afterend", `<tr class="group-detail-row" data-group-detail-for="${escapeHtml(groupKey)}"><td colspan="${colspan}" class="text-center text-danger small">Error loading entries. Click the row's arrow to retry.</td></tr>`);
      button.setAttribute("aria-expanded", "false");
      icon?.classList.replace("bi-chevron-down", "bi-chevron-right");
      row.classList.remove("group-open");
    } finally {
      if (button.dataset.loadToken === token) delete button.dataset.loading;
    }
  };

  // Delegated on document (one listener, bound exactly once — see
  // deleteHandlersBound below), so one binding covers rows however they got
  // into the table — client-rendered by populateTable() (json mode) or
  // dropped in as server-rendered HTML (view mode, see fetchData) — and
  // survives every future re-render without rebinding. Called once from
  // init(); populateTable() also calls it (harmless, guarded by the bound
  // flag) since that's an existing, tested path.
  let deleteHandlersBound = false;

  const bindDeleteHandlers = () => {
    if (deleteHandlersBound) return;
    deleteHandlersBound = true;

    document.addEventListener("click", function (event) {
      const deleteBtn = event.target.closest(".delete");
      if (deleteBtn) {
        const id = deleteBtn.dataset.id;
        const url = deleteBtn.dataset.url + id;

        const confirmBtn = document.querySelector("#confirmDeleteButton");
        if (confirmBtn) confirmBtn.dataset.url = url;

        document.querySelectorAll(".modal-backdrop").forEach((el) => el.remove());

        const deleteModal = new bootstrap.Modal(
          document.getElementById("deleteConfirmationModal")
        );
        deleteModal.show();
        return;
      }

      const confirmBtn = event.target.closest("#deleteConfirmationModal #confirmDeleteButton");
      if (confirmBtn) {
        const url = confirmBtn.dataset.url;
        deleteItem(url);

        const deleteModal = bootstrap.Modal.getInstance(
          document.getElementById("deleteConfirmationModal")
        );
        deleteModal?.hide();
        return;
      }

      const cancelBtn = event.target.closest("#deleteConfirmationModal .btn-secondary");
      if (cancelBtn) {
        const deleteModal = bootstrap.Modal.getInstance(
          document.getElementById("deleteConfirmationModal")
        );
        deleteModal?.hide();
      }
    });
  };

  if (typeof window.bindLinkHandler === 'function') {
    window.bindLinkHandler();
  }

  // Delegated the same way bindDeleteHandlers() is — one document listener,
  // bound exactly once, so it keeps working across every re-render
  // (populateTable rebuilds the whole tbody on every fetch/page/search).
  let groupToggleHandlersBound = false;

  const bindGroupToggleHandlers = () => {
    // The table on the page now is the one that answers a group's arrow (its endpoint, its columns). This script can run again when
    // a page arrives by in-page navigation; each run used to add its own document listener, so one click was handled twice (opened,
    // then closed at once: "expanding sometimes does nothing"), the older one with the previous page's table. Now there is one
    // listener for the whole app, it asks the latest table, and a click is handled once.
    window.__sdtGroup = {
      toggle: (button) => (groupInline ? toggleGroupRow(button) : openGroupDetailModal(button)),
      toggleRow: (button) => toggleGroupRow(button),
    };
    if (groupToggleHandlersBound || window.__sdtGroupBound) return;
    groupToggleHandlersBound = true;
    window.__sdtGroupBound = true;

    document.addEventListener("click", (event) => {
      if (event.__sdtGroupHandled) return;
      // "Hide these entries" under an open group closes it and brings its row back into view.
      const closer = event.target.closest(".group-collapse");
      if (closer) {
        event.__sdtGroupHandled = true;
        const owner = Array.from(document.querySelectorAll(".group-expand-toggle")).find((b) => b.dataset.groupKey === closer.dataset.groupKey);
        if (owner) {
          window.__sdtGroup?.toggleRow(owner);
          owner.closest("tr")?.scrollIntoView({ block: "nearest", behavior: "smooth" });
          owner.focus({ preventScroll: true });
        }
        return;
      }
      // The arrow is small, so its whole cell opens and closes the group, not only the arrow itself.
      const button = event.target.closest(".group-expand-toggle") || event.target.closest("td.sdt-group-cell")?.querySelector(".group-expand-toggle");
      if (!button) return;
      event.__sdtGroupHandled = true;
      window.__sdtGroup?.toggle(button);
    });
  };

  /**
   * Renders the content of a table cell based on its column definition type or custom render function.
   * @param {Object} column - The column definition object.
   * @param {any} cellValue - The raw value for the cell.
   * @param {Object} rowData - The full data object for the current row (useful for dynamic content).
   * @returns {string} The HTML string for the table cell (<td>...</td>).
   */
  // Priority and status columns read at a glance: a coloured pill per value.
  const PILLS = {
    success: ["approved", "completed", "complete", "active", "verified", "resolved", "paid", "settled", "success", "done", "low"],
    warning: ["pending", "in-progress", "in progress", "in_review", "medium", "waiting", "normal", "part_paid", "part_settled"],
    danger: ["rejected", "cancelled", "disabled", "failed", "overdue", "high", "urgent", "suspended", "inactive"],
    info: ["open", "new", "not started", "draft", "sent"],
  };
  const pillFor = (value) => {
    const v = String(value ?? "").trim().toLowerCase();
    if (!v) return "";
    const tone = Object.keys(PILLS).find((t) => PILLS[t].includes(v)) || "secondary";
    const solid = v === "urgent" ? " fw-bold" : "";
    const label = (v.charAt(0).toUpperCase() + v.slice(1)).replace(/_/g, " ");
    return `<span class="badge rounded-pill text-bg-${tone}${solid}">${escapeHtml(label)}</span>`;
  };

  const renderCellContent = (column, cellValue, rowData) => {
    // A named renderer (render: "money") or, for older tables, a function that returns markup itself.
    const customRenderer = columnRenderer(column);
    if (customRenderer) {
      return `<td class="text-muted ${alignClass(column)}">${runRenderer(customRenderer, cellValue, rowData, column)}</td>`;
    }

    let content = cellValue;
    let cellHtml = "";

    switch (column.type) {
      case "badge":
        const statusClassMap = {
          'approved': 'success',
          'pending': 'warning',
          'rejected': 'danger',
        };
        const badgeStyle = statusClassMap[String(cellValue).toLowerCase()] || 'secondary';
        cellHtml = `<span class="badge badge-pill badge-${badgeStyle} text-muted">${esc(content)}</span>`;
        break;
      case "image":
        const imgSrc = getValueFromNestedKey(rowData, column.srcKey);
        const imgAlt = getValueFromNestedKey(rowData, column.altKey) || content;
        cellHtml = `<img src="${esc(safeUrl(imgSrc))}" alt="${esc(imgAlt)}" class="${esc(column.class || "")
          }" style="max-width: ${esc(column.width || "50px")}; max-height: ${esc(column.height || "50px")
          };">`;
        break;
      case "html":
        const customHtml = column.htmlContent
          ? column.htmlContent.replace(/{{\s*(\w+\.?\w*)\s*}}/g, (match, key) =>
            esc(getValueFromNestedKey(rowData, key))
          )
          : content;
        cellHtml = customHtml;
        break;
      case "text":
      default:
        if (column.pill || column.key === "priority" || column.key === "status") {
          const pill = pillFor(cellValue);
          if (pill) {
            cellHtml = pill;
            break;
          }
        }
        if (column.truncate) {
          // Cut by the cell's width in CSS (one line, ellipsis), never at a fixed number of characters: the old cut left
          // a wide column mostly empty. The whole text is the tooltip, and a click opens it in a small popover.
          const full = String(content ?? "");
          cellHtml = full.trim() === "" ? "" : `<span class="sdt-trim" tabindex="0" role="button" aria-haspopup="dialog" title="${escapeHtml(full)}" data-full="${escapeHtml(full)}">${escapeHtml(full)}</span>`;
          break;
        }
        cellHtml = esc(content);
        break;
    }
    return `<td class="text-muted ${alignClass(column)}">${cellHtml}</td>`; // Wrap the content in <td>
  };

  const getValueFromNestedKey = (obj, key) => {
    if (!obj || !key) return "";
    let value = obj;
    const splitted = key.split(".");
    for (let i = 0; i < splitted.length; i++) {
      const subKey = splitted[i];
      value = value && value.hasOwnProperty(subKey) ? value[subKey] : "";
    }
    return value;
  };

  const truncateString = (string, width = 50) => {
    if (typeof string !== "string") return "";
    return string.length > width ? string.substring(0, width) + "..." : string;
  };

  const renderPaginationInfo = () => {
    const {
      total_items = 0,
      current_page = 1,
      items_per_page = 10,
    } = paginationInfo;
    const startItem = (current_page - 1) * items_per_page + 1;
    const endItem = Math.min(current_page * items_per_page, total_items);

    // A total the server stopped counting (very large lists) reads "50,000+", never a number that is wrong.
    const plus = paginationInfo.total_exact === false ? "+" : "";
    const shownTotal = `${Number(total_items).toLocaleString()}${plus}`;

    const info = document.querySelector("#paginationInfo");
    if (info) {
      if (paginationInfo.limit_reached) {
        info.innerHTML = "That is as far as this list goes — use the search or the filters to narrow it down.";
      } else if (infiniteMode && paginationInfo.total_items == null) {
        const shown = document.querySelectorAll("#dynamicTableBody tr").length;
        info.innerHTML = `Showing ${shown} entries${paginationInfo.has_more ? " — scroll for more" : ""}`;
      } else {
        info.innerHTML = infiniteMode
          ? `Showing ${Math.min(endItem, total_items)} of ${shownTotal} entries${endItem < total_items ? " — scroll for more" : ""}`
          : Number(total_items) === 0 ? "No entries" : `Showing ${startItem} to ${endItem} of ${shownTotal} entries`;
      }
    }
  };

  function renderPaginationLinks() {
    const paginationSection = document.querySelector(".pagination-links");
    if (!paginationSection) return;
    paginationSection.innerHTML = "";
    if (infiniteMode) return;

    const {
      total_pages = 1,
      current_page = 1,
      next_page,
      previous_page,
    } = paginationInfo;

    // One page (or none): there is nowhere to go, so no links are drawn; "Showing x to y" says it all.
    if ((Number(total_pages) || 1) <= 1) return;

    const ul = document.createElement("ul");
    ul.classList.add("pagination");

    const createPageItem = (label, page, disabled = false, active = false) => {
      const li = document.createElement("li");
      li.classList.add("page-item");
      if (active) li.classList.add("active");
      if (disabled) li.classList.add("disabled");

      const btn = document.createElement("button");
      btn.classList.add("page-link");
      btn.innerHTML = label;
      if (typeof label === "string" && label.includes("visually-hidden")) li.classList.add("pg-nav"); // first / previous / next / last
      btn.disabled = disabled;
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        if (!disabled && page !== current_page) {
          fetchData(page, document.querySelector("#searchInput")?.value ?? "");
        }
      });

      li.appendChild(btn);
      return li;
    };

    // First and Previous (first is a triple chevron, previous a double one)
    ul.appendChild(createPageItem('<span class="pg-far" aria-hidden="true">‹‹</span><span class="visually-hidden">First page</span>', 1, current_page === 1));
    ul.appendChild(createPageItem('<span class="pg-far" aria-hidden="true">‹</span><span class="visually-hidden">Previous page</span>', previous_page || 1, current_page === 1));

    // Numbers: four pages in a row around the current one, and one page at the far end so the reader sees where the list stops.
    // From the start through the middle that is  4 5 6 7 … 59 ; once the four reach the end they sit on the right and page 1
    // stands on the left:  1 … 56 57 58 59.
    const last = Number(total_pages) || 1;
    let from = Math.max(1, current_page - 1);
    let to = Math.min(last, from + 3);
    if (to >= last - 1) to = last; // one short of the end: slide onto it, never "… 59" after a 58
    from = Math.max(1, to - 3);
    const atEnd = to === last;
    const pages = [];
    for (let i = from; i <= to; i++) pages.push(i);
    const lone = atEnd ? (from > 1 ? 1 : null) : last; // the single page across the gap
    if (lone !== null) atEnd ? pages.unshift(lone) : pages.push(lone);
    // a phone shows the three nearest the current page only
    const nearFrom = Math.max(from, Math.min(current_page - 1, to - 2));
    let prev = 0;
    pages.forEach((n) => {
      if (prev && n - prev > 1) {
        const gap = createPageItem("…", current_page, true); // one "…" before the far page; a cell like the others
        gap.classList.add("pg-gap");
        ul.appendChild(gap);
      }
      const item = createPageItem(n, n, false, current_page === n);
      if (n === lone || n < nearFrom || n > nearFrom + 2) item.classList.add("pg-tail");
      ul.appendChild(item);
      prev = n;
    });

    // Next and Last
    ul.appendChild(createPageItem('<span class="pg-far" aria-hidden="true">›</span><span class="visually-hidden">Next page</span>', next_page || last, current_page === last));
    ul.appendChild(createPageItem('<span class="pg-far" aria-hidden="true">››</span><span class="visually-hidden">Last page</span>', last, current_page === last));

    paginationSection.appendChild(ul);
  }

  // The overlay element (#overlay) is already part of the markup
  // ShimmerDataTable.php renders, inside .shimmer-datatable-wrapper — it
  // dims only this table, not the page, and a request only actually shows
  // it once it's been pending longer than SHOW_DELAY_MS. Most local
  // fetches finish well under that, so the overlay never appears at all
  // for them: no flash on every search keystroke or pagination click.
  const SHOW_DELAY_MS = 200;
  let showTimer = null;

  const showLoadingOverlay = () => {
    clearTimeout(showTimer);
    showTimer = setTimeout(() => {
      document.querySelector("#overlay")?.classList.add("show");
    }, SHOW_DELAY_MS);
  };

  const hideLoadingOverlay = () => {
    clearTimeout(showTimer);
    document.querySelector("#overlay")?.classList.remove("show");
  };

  // ---- Export (CSV / Excel / PDF) ----------------------------------------
  // Exports the whole result set matching the current search, not just the
  // page currently on screen — walks every page of the same endpoint (like
  // streamAllData) to collect all matching rows first.

  const exportableColumns = () =>
    tableColumns.filter((column) => column.key !== "actions");

  const rowExportValues = (row) =>
    exportableColumns().map((column) => {
      if (column.key1 && column.key2 && column.concat !== undefined) {
        const value1 = getValueFromNestedKey(row, column.key1) ?? "";
        const value2 = getValueFromNestedKey(row, column.key2) ?? "";
        const concat = typeof column.concat === "string" ? column.concat : " ";
        return `${value1}${concat}${value2}`;
      }
      return column.key ? (getValueFromNestedKey(row, column.key) ?? "") : "";
    });

  // How the whole filtered result set is gathered: page by page, one request at a time, at the biggest page size the table offers, never above 500 rows —
  // the same requests as paging through the table by hand, so a large export never asks the server for more than one page at once.
  // Nothing is posted until the server has said this person may export this format and that a table this size fits (see /export/check).
  const exportPageSize = () =>
    Math.min(Number.parseInt(document.querySelector("#perPageSelect")?.dataset.maxPerPage, 10) || 100, 500);

  const exportTitle = () => {
    if (exportName) return exportName;
    const heading = document.querySelector("main h1, .page-title, h1")?.textContent?.trim();
    // "Employees | Shimmer" -> "Employees"
    return heading || (document.title || "").split(/\s[|–—-]\s/)[0].trim() || "export";
  };

  const notify = (status, message) =>
    typeof window.showToast === "function" ? window.showToast(status, message) : window.alert(message);

  const exportHeaders = () => ({ "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrfToken() });

  const fetchExportPage = async (page, search) => {
    let url = `${apiUrl}?page=${page}&perPage=${exportPageSize()}`;
    if (search && search.trim() !== "") url += `&search=${encodeURIComponent(search)}`;
    url = appendSortParams(appendExtraParams(url));
    const response = await (window.fetchWithRetry || fetch)(url, { method: "GET", headers: { "Content-Type": "application/json", "Accept": "application/json" } });
    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
    const { data, pagination } = await response.json();
    return { rows: data || [], totalPages: pagination?.total_pages || 1, totalItems: pagination?.total_items ?? null };
  };

  // Asks the server: may this person export this format, and does a table this size fit? Answers with the file name.
  const askToExport = async (format, rowCount) => {
    const response = await (window.fetchWithRetry || fetch)(exportCheckUrl, {
      method: "POST",
      headers: exportHeaders(),
      body: JSON.stringify({ format, rows: rowCount, columns: exportableColumns().length, name: exportTitle(), source: apiUrl }),
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok || body.status === "error") {
      notify(response.status === 413 ? "warning" : "danger", body.message || "This export is not available.");
      return null;
    }
    return body; // { filename, limit, warn }
  };

  // Walks every page and hands each one to onPage (so CSV can write as it goes and never holds the whole table as objects).
  // Stops with the server's own message the moment a limited format outgrows its limit.
  const collectPages = async (format, search, onPage) => {
    const first = await fetchExportPage(1, search);
    const permit = await askToExport(format, first.totalItems ?? first.rows.length);
    if (!permit) return null;
    if (permit.warn) notify("info", "This is a large export. Keep this tab open while it is gathered; the download starts when it is ready.");
    let count = 0;
    const take = async (rows) => {
      count += rows.length;
      if (permit.limit && count > permit.limit) {
        await askToExport(format, count); // the server words the refusal
        return false;
      }
      await onPage(rows);
      return true;
    };
    if (!(await take(first.rows))) return null;
    // The remaining pages are fetched four at a time and handed on in page order: the wait is mostly the round trip, not the
    // server, so a long table arrives about four times sooner (most noticeable over a phone or a slow connection).
    const together = 4;
    for (let page = 2; page <= first.totalPages; page += together) {
      const wanted = [];
      for (let p = page; p < page + together && p <= first.totalPages; p++) wanted.push(fetchExportPage(p, search));
      for (const next of await Promise.all(wanted)) {
        if (!(await take(next.rows))) return null;
      }
    }
    return { permit, count };
  };

  const downloadBlob = (blob, filename) => {
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = filename;
    // Without this, app.js's global SPA link handler (a:not([data-no-ajax]))
    // intercepts this synthetic click, preventDefault()s the real download,
    // and tries to AJAX-fetch the blob: URL as if it were a page.
    a.setAttribute("data-no-ajax", "true");
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  };

  const withExportButton = async (buttonId, action) => {
    const btn = document.getElementById(buttonId);
    const originalHtml = btn ? btn.innerHTML : "";
    if (btn) {
      btn.disabled = true;
      btn.classList.add("opacity-50");
    }
    try {
      await action();
    } catch (error) {
      console.error("Export error:", error);
      notify("danger", "The export could not be completed. Please try again.");
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        btn.classList.remove("opacity-50");
      }
    }
  };

  // A cell that starts with = + @ (or a tab/return) would run as a formula when the file is opened in a spreadsheet; a leading ' makes it text.
  const csvCell = (value) => {
    let text = String(value ?? "");
    if (/^[=+@\t\r]/.test(text) || /^-(?![\d.,]+$)/.test(text)) text = "'" + text;
    return `"${text.replace(/"/g, '""')}"`;
  };

  const serverExport = async (format, url, extra, ext) => {
    const search = document.querySelector("#searchInput")?.value ?? "";
    const rows = [];
    const done = await collectPages(format, search, (page) => {
      for (const row of page) rows.push(rowExportValues(row));
    });
    if (!done) return;
    const response = await (window.fetchWithRetry || fetch)(url, {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrfToken() },
      body: JSON.stringify({ columns: exportableColumns().map((c) => c.label), rows, name: exportTitle(), title: exportTitle(), source: apiUrl, ...extra }),
    });
    if (!response.ok) {
      const body = await response.json().catch(() => ({}));
      notify(response.status === 413 ? "warning" : "danger", body.message || `The ${format} export failed.`);
      return;
    }
    downloadBlob(await response.blob(), done.permit.filename || `export.${ext}`);
  };

  // CSV has no row limit: the browser writes the text itself, page by page, so the server only ever serves ordinary list pages.
  const exportCsv = () =>
    withExportButton("exportCsvBtn", async () => {
      const search = document.querySelector("#searchInput")?.value ?? "";
      // Leading BOM so Excel opens the file as UTF-8 instead of guessing the system codepage and mangling any non-ASCII name.
      const parts = ["﻿" + exportableColumns().map((c) => csvCell(c.label)).join(",") + "\r\n"];
      const done = await collectPages("csv", search, (page) => {
        parts.push(page.map((row) => rowExportValues(row).map(csvCell).join(",")).join("\r\n") + "\r\n");
      });
      if (!done) return;
      downloadBlob(new Blob(parts, { type: "text/csv;charset=utf-8;" }), done.permit.filename || "export.csv");
    });

  const exportExcel = () => withExportButton("exportExcelBtn", () => serverExport("excel", exportExcelUrl, {}, "xlsx"));

  const exportPdf = () =>
    withExportButton("exportPdfBtn", () =>
      serverExport("pdf", exportPdfUrl, {
        paperSize: document.querySelector("#exportPdfPaperSize")?.value ?? "A4",
        orientation: document.querySelector("#exportPdfOrientation")?.value ?? "L",
      }, "pdf"));

  const setupEventHandlers = () => {
    // lastSearchedQuery guards against firing a request the debounce timer
    // already fired for — e.g. typing then deleting back to the same
    // text, or an "input" event repeating without the value changing. The
    // 400ms debounce alone only spaces requests out; this stops identical
    // ones outright, so a search can never turn into a runaway hammering
    // of the server no matter how the input event fires.
    let lastSearchedQuery = null;
    const debouncedSearch = debounce((query) => {
      if (query === lastSearchedQuery) return;
      lastSearchedQuery = query;

      if (streamingMode) {
        streamAllData(query);
      } else {
        fetchData(1, query);
      }
    }, 600);

    const searchInput = document.querySelector("#searchInput");
    rebind(searchInput, "input", function () {
      debouncedSearch(this.value);
    });

    // Page-size selection doesn't apply in streaming mode (it always loads
    // everything, chunkSize is a separate setting) — hide it there instead
    // of leaving a control that would look like it does something.
    const perPageSelect = document.querySelector("#perPageSelect");
    if (streamingMode) {
      const wrapper = perPageSelect?.closest(".d-flex");
      if (wrapper) wrapper.style.display = "none";
    } else if (perPageSelect) {
      // the page-size ceiling the server rendered into the dropdown (PageSize::max); the server clamps too, this just keeps the script honest
      const maxPerPage = Number.parseInt(perPageSelect.dataset.maxPerPage, 10) || 500;
      currentPerPage = Math.min(currentPerPage, maxPerPage);
      perPageSelect.value = currentPerPage;
      rebind(perPageSelect, "change", function () {
        currentPerPage = Math.min(Number.parseInt(this.value, 10) || 25, maxPerPage);
        fetchData(1, document.querySelector("#searchInput")?.value ?? "");
      });
    }

    document.querySelector("#logoutButton")?.addEventListener("click", () => {
      localStorage.removeItem("currentPage");
      localStorage.removeItem("searchQuery");
    });

    rebind(document.querySelector("#exportCsvBtn"), "click", exportCsv);
    rebind(document.querySelector("#exportExcelBtn"), "click", exportExcel);
    rebind(document.querySelector("#exportPdfBtn"), "click", () => {
      exportPdf();
      const toggle = document.getElementById("exportPdfToggle");
      if (toggle && window.bootstrap) bootstrap.Dropdown.getInstance(toggle)?.hide();
    });

    // The PDF options open right under the PDF button, their right edge on the button's right edge. The place is set in CSS
    // (data-bs-display="static"), not worked out by Popper: inside a glass card (backdrop-filter) Popper's "fixed" strategy measures
    // from the card instead of the screen, which dropped the panel into the middle of the table.
    const pdfToggle = document.getElementById("exportPdfToggle");
    if (pdfToggle && window.bootstrap) {
      bootstrap.Dropdown.getInstance(pdfToggle)?.dispose();
      bootstrap.Dropdown.getOrCreateInstance(pdfToggle, { display: "static" });
    }

    // Clearable search — shown only once #searchInput actually has a value.
    const searchClear = document.querySelector("#searchClear");
    const toggleSearchClear = () => {
      if (searchClear) searchClear.style.display = searchInput?.value ? "" : "none";
    };
    rebind(searchInput, "keyup", toggleSearchClear);
    toggleSearchClear();
    rebind(searchClear, "click", () => {
      if (!searchInput) return;
      searchInput.value = "";
      toggleSearchClear();
      lastSearchedQuery = "";
      if (streamingMode) {
        streamAllData("");
      } else {
        fetchData(1, "");
      }
    });

    // Sortable column headers — rendered once by the PHP template, so a
    // plain rebind() per header (not delegation) is enough; they aren't
    // re-rendered on every fetch the way rows are.
    document.querySelectorAll(".sortable-column").forEach((th) => {
      rebind(th, "click", () => {
        const key = th.dataset.sortKey;
        sortDir = sortKey === key && sortDir === "asc" ? "desc" : "asc";
        sortKey = key;

        document.querySelectorAll(".sortable-column .sort-icon").forEach((icon) => {
          icon.className = "bi bi-arrow-down-up small text-muted sort-icon";
        });
        const icon = th.querySelector(".sort-icon");
        if (icon) {
          icon.className = `bi bi-arrow-${sortDir === "asc" ? "up" : "down"} small sort-icon`;
        }

        fetchData(1, document.querySelector("#searchInput")?.value ?? "");
      });
    });

    // Row selection — header "select all" toggles every row currently
    // rendered; individual checkboxes are delegated (rows are re-rendered
    // on every fetch, unlike the static header).
    const selectAll = document.querySelector("#selectAllRows");
    if (selectAll) {
      rebind(selectAll, "change", () => {
        document.querySelectorAll("#dynamicTableBody .row-select-checkbox").forEach((cb) => {
          cb.checked = selectAll.checked;
          if (selectAll.checked) {
            selectedIds.add(cb.value);
          } else {
            selectedIds.delete(cb.value);
          }
        });
      });
    }

    if (selectable && !rowSelectionBound) {
      rowSelectionBound = true;
      // data-table-live="400": refetch as the person types (debounced), for a free-text filter
    let liveTimer = null;
    document.addEventListener("input", (event) => {
      const el = event.target.closest?.("[data-table-filter][data-table-live]");
      if (!el || resetting) return;
      clearTimeout(liveTimer);
      liveTimer = setTimeout(refresh, Number(el.getAttribute("data-table-live")) || 400);
    });
    document.addEventListener("change", (event) => {
        const checkbox = event.target.closest(".row-select-checkbox");
        if (!checkbox) return;
        if (checkbox.checked) {
          selectedIds.add(checkbox.value);
        } else {
          selectedIds.delete(checkbox.value);
          const selectAllCb = document.querySelector("#selectAllRows");
          if (selectAllCb) selectAllCb.checked = false;
        }
      });
    }
  };

  // Guards the delegated row-checkbox listener above the same way
  // deleteHandlersBound guards bindDeleteHandlers() — one document-level
  // listener total, regardless of how many times init()/setupEventHandlers()
  // runs across page swaps.
  let rowSelectionBound = false;

  /** Ids (as strings) of every currently-selected row, across pages/searches. */
  const getSelectedIds = () => Array.from(selectedIds);

  const deleteItem = async (url) => {
    const confirmBtn = document.querySelector("#confirmDeleteButton");
    if (confirmBtn) confirmBtn.disabled = true;
    try {
      const res = await (window.fetchWithRetry || fetch)(url, {
        method: "DELETE",
        headers: { "X-CSRF-TOKEN": csrfToken() },
      });
      if (!res.ok) throw new Error(await res.text());
      fetchData(currentPage, document.querySelector("#searchInput")?.value ?? "");
    } catch (err) {
      console.error("Delete error:", err);
    } finally {
      if (confirmBtn) confirmBtn.disabled = false;
      bootstrap.Modal.getInstance(document.getElementById("deleteConfirmationModal"))?.hide();
      document.querySelectorAll(".modal-backdrop").forEach(el => el.remove());
    }
  };

  // Re-fetch page 1 with current search + extraParams() — call this after
  // changing a report page's own filter controls (status, date range, ...).
  const refresh = () => {
    const search = document.querySelector("#searchInput")?.value ?? "";
    if (streamingMode) {
      streamAllData(search);
    } else {
      fetchData(1, search);
    }
  };

  /** Starts the table an element declares: <div hidden data-shimmer-table data-config='{"apiUrl":...,"columns":[...],"actions":[...],"options":{...}}'>. */
  const mountElement = (el) => {
    if (el.__shimmerTable) return;
    el.__shimmerTable = true;
    let config;
    try {
      config = JSON.parse(el.getAttribute("data-config") || "{}");
    } catch (error) {
      console.error("ShimmerDataTable: unreadable data-config", error);
      return;
    }
    init(config.apiUrl, config.columns || [], config.actions || [], config.options || {});
  };

  // Filter buttons and live filters, declared in the markup (bound once for the page; they act on whichever table has that id).
  let resetting = false;
  if (!window.__shimmerTableUi) {
    window.__shimmerTableUi = true;
    document.addEventListener("click", (event) => {
      if (event.target.closest("[data-table-apply]")) {
        refresh();
        return;
      }
      const reset = event.target.closest("[data-table-reset]");
      if (reset) {
        let changed = false;
        resetting = true; // clearing a filter fires its change event: that must not refetch once per filter
        filterBox(reset.getAttribute("data-table-reset")).forEach((el) => {
          if (el.type === "checkbox" || el.type === "radio") {
            if (el.checked) {
              el.checked = false;
              changed = true;
            }
          } else {
            // reset = back to how the page opened: data-default is that value (a date range that starts at the 1st of the month, say), else empty
            const want = el.getAttribute("data-default") ?? "";
            if (el.value !== want) {
              if (el.tomselect) {
                if (want === "") el.tomselect.clear(); // the searchable dropdown keeps its own display
                else el.tomselect.setValue(want, true);
              } else {
                el.value = want;
              }
              changed = true;
            }
          }
        });
        resetting = false;
        if (changed) refresh(); // nothing to reset = nothing to re-fetch
      }
    });
    document.addEventListener("change", (event) => {
      if (!resetting && event.target.closest?.("[data-table-filter][data-table-auto]")) refresh();
    });
  }

  document.addEventListener("click", (event) => {
    const button = event.target.closest?.('[data-action="expand"]');
    if (!button || !button.closest(".shimmer-datatable-wrapper")) return;
    event.preventDefault();
    const name = button.dataset.expand || expandViewName;
    const fill = expanders[name];
    if (!fill) {
      console.warn(`ShimmerDataTable: no expand renderer named "${name}"`);
      return;
    }
    if (!window.Shimmer?.expandRow) return;
    const row = rowStore.get(String(button.dataset.id ?? "")) ?? { id: button.dataset.id };
    window.Shimmer.expandRow(button, (body) => fill(row, body, { esc, html, raw, safeId, safeUrl, fetchJson, el: window.Shimmer.el }));
  });

  return {
    init,
    refresh,
    expand,
    getSelectedIds,
    mountElement,
    renderer,
    params,
    esc,
    html,
    raw,
    safeId,
    safeUrl,
  };
})();

// Clears this table's rendered state. deleteHandlersBound (inside the IIFE
// above) intentionally stays bound forever — it's a single delegated
// document listener that already only matches elements actually present in
// the DOM, so there's nothing to unbind when the table's own content is
// cleared, unlike jQuery's per-element .off() calls this used to make.
ShimmerDataTable.cleanup = function () {
  const tableBody = document.querySelector('#dynamicTableBody');
  if (tableBody) tableBody.innerHTML = '';
  document.querySelectorAll('.pagination-links').forEach((el) => (el.innerHTML = ''));
  const info = document.querySelector('#paginationInfo');
  if (info) info.innerHTML = '';
};

// A row's action menu inside a scrolling table opens on the page, not clipped by the table's edge (the last row's
// menu used to be cut off). Capture phase: the menu's own settings must exist before Bootstrap opens it.
if (!window.__rowMenusFixed) {
  window.__rowMenusFixed = true;
  document.addEventListener(
    "click",
    (event) => {
      const toggle = event.target.closest?.('.table-responsive [data-bs-toggle="dropdown"]');
      if (toggle && window.bootstrap) {
        bootstrap.Dropdown.getOrCreateInstance(toggle, { popperConfig: (config) => ({ ...config, strategy: "fixed" }) });
      }
    },
    true,
  );
}

// Trimmed cells (.sdt-trim, from a column's `truncate` option): when the text is cut short by the cell's width, a click,
// Enter or Space opens the full text in a small popover; outside click, Escape or scrolling closes it. One delegated set of
// listeners for the whole page, so rows added later (infinite scroll, new pages) need nothing.
if (!window.__trimPopoverBound) {
  window.__trimPopoverBound = true;
  let pop = null;
  let owner = null;
  const closePop = () => {
    pop?.remove();
    owner?.removeAttribute("aria-expanded");
    pop = owner = null;
  };
  const clipped = (el) => el.scrollWidth > el.clientWidth + 1;
  const openPop = (el) => {
    if (owner === el) return closePop();
    closePop();
    if (!clipped(el)) return;
    pop = document.createElement("div");
    pop.className = "sdt-trim-pop";
    pop.setAttribute("role", "dialog");
    pop.textContent = el.dataset.full || el.textContent;
    document.body.appendChild(pop);
    const r = el.getBoundingClientRect();
    const w = pop.offsetWidth;
    const left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8));
    const below = r.bottom + 6 + pop.offsetHeight <= window.innerHeight || r.top < pop.offsetHeight + 12;
    pop.style.left = left + "px";
    pop.style.top = (below ? r.bottom + 6 : r.top - pop.offsetHeight - 6) + "px";
    owner = el;
    el.setAttribute("aria-expanded", "true");
  };
  document.addEventListener("mouseover", (e) => {
    const el = e.target.closest?.(".sdt-trim");
    if (el) el.classList.toggle("is-clipped", clipped(el));
  });
  document.addEventListener("click", (e) => {
    const el = e.target.closest?.(".sdt-trim");
    if (el) return openPop(el);
    if (pop && !pop.contains(e.target)) closePop();
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && pop) {
      const was = owner;
      closePop();
      was?.focus();
    } else if ((e.key === "Enter" || e.key === " ") && e.target.classList?.contains("sdt-trim")) {
      e.preventDefault();
      openPop(e.target);
    }
  });
  window.addEventListener("scroll", closePop, true);
  window.addEventListener("resize", closePop);
}
