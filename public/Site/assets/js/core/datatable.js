/* =========================================================
   وصلة دم | Reusable RTL Arabic DataTable Component (WDDataTable)
   ---------------------------------------------------------
   Features:
   - Instant debounced search without losing input focus
   - Clickable sortable column headers (raw numeric/date sortValue)
   - Page-size selector (10 / 25 / 50 / الكل) + RTL pagination
   - Automatic print expansion (beforeprint renders ALL filtered rows,
     afterprint restores active page — zero clipped/hidden print rows)
   - State preserved across live localStorage / API refreshes
   ========================================================= */
(function (window, $) {
  'use strict';

  var registry = [];

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function create(opts) {
    var $root = $(opts.container);
    if (!$root.length) return null;

    var columns = opts.columns || [];
    var state = {
      rows: [],
      q: '',
      sortKey: (opts.defaultSort && opts.defaultSort.key) || '',
      sortDir: (opts.defaultSort && opts.defaultSort.dir) || 'desc',
      page: 1,
      pageSize: opts.pageSize || 10,
      printing: false
    };

    var uid = 'dt_' + Math.random().toString(36).slice(2, 8);
    var searchTimer = null;

    // Build static skeleton once so search input never loses focus!
    var headCells = columns.map(function (col) {
      var cls = (col.className ? col.className + ' ' : '') + (col.sortable ? 'wd-dt-sort' : '');
      var attr = col.sortable ? ' data-key="' + escHtml(col.key) + '"' : '';
      var icon = col.sortable ? ' <i class="bi bi-arrow-down-up wd-sort-ic"></i>' : '';
      return '<th' + (cls ? ' class="' + $.trim(cls) + '"' : '') + attr + '>' + escHtml(col.label) + icon + '</th>';
    }).join('');

    $root.html(
      '<div class="wd-dt-bar no-print">' +
        '<div class="wd-dt-search">' +
          '<i class="bi bi-search"></i>' +
          '<input type="search" class="form-control form-control-sm js-dt-q" id="' + uid + '_q" placeholder="' + escHtml(opts.searchPlaceholder || 'بحث سريع...') + '">' +
        '</div>' +
        '<div class="d-flex flex-wrap align-items-center gap-2">' +
          '<span class="wd-chip py-1 px-2 small js-dt-badge">0 سجل</span>' +
          '<div class="d-flex align-items-center gap-1">' +
            '<label class="small text-muted fw-bold text-nowrap" for="' + uid + '_ps">عرض</label>' +
            '<select class="form-select form-select-sm js-dt-ps wd-dt-ps" id="' + uid + '_ps">' +
              '<option value="10"' + (state.pageSize === 10 ? ' selected' : '') + '>10</option>' +
              '<option value="25"' + (state.pageSize === 25 ? ' selected' : '') + '>25</option>' +
              '<option value="50"' + (state.pageSize === 50 ? ' selected' : '') + '>50</option>' +
              '<option value="all"' + (state.pageSize === 'all' ? ' selected' : '') + '>الكل</option>' +
            '</select>' +
          '</div>' +
        '</div>' +
      '</div>' +
      '<div class="table-responsive">' +
        '<table class="table table-wd table-hover align-middle mb-0">' +
          '<thead><tr>' + headCells + '</tr></thead>' +
          '<tbody class="js-dt-body"></tbody>' +
        '</table>' +
      '</div>' +
      '<div class="wd-dt-foot no-print">' +
        '<div class="small text-muted fw-bold js-dt-info"></div>' +
        '<div class="wd-dt-pages js-dt-pages"></div>' +
      '</div>'
    );

    var $tbody = $root.find('.js-dt-body');
    var $info = $root.find('.js-dt-info');
    var $pages = $root.find('.js-dt-pages');
    var $badge = $root.find('.js-dt-badge');
    var $thead = $root.find('thead');

    function getFilteredAndSorted() {
      var q = $.trim(state.q).toLowerCase();
      var list = state.rows.filter(function (row) {
        if (!q) return true;
        if (opts.searchMatch) return opts.searchMatch(row, q);
        return JSON.stringify(row).toLowerCase().indexOf(q) !== -1;
      });

      if (state.sortKey) {
        var col = columns.filter(function (c) { return c.key === state.sortKey; })[0];
        if (col && col.sortable) {
          var dir = state.sortDir === 'asc' ? 1 : -1;
          list = list.slice().sort(function (a, b) {
            var va = col.sortValue ? col.sortValue(a) : a[col.key];
            var vb = col.sortValue ? col.sortValue(b) : b[col.key];
            if (va == null) va = '';
            if (vb == null) vb = '';
            if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * dir;
            return String(va).localeCompare(String(vb), 'ar') * dir;
          });
        }
      }
      return list;
    }

    function updateSortIcons() {
      $thead.find('th.wd-dt-sort').each(function () {
        var $th = $(this);
        var key = $th.data('key');
        var $ic = $th.find('.wd-sort-ic');
        $th.toggleClass('is-sorted', key === state.sortKey);
        if (key !== state.sortKey) {
          $ic.attr('class', 'bi bi-arrow-down-up wd-sort-ic');
        } else {
          $ic.attr('class', 'bi ' + (state.sortDir === 'asc' ? 'bi-sort-up' : 'bi-sort-down') + ' wd-sort-ic');
        }
      });
    }

    function renderBody() {
      var filtered = getFilteredAndSorted();
      var total = filtered.length;
      $badge.text(total + ' سجل');
      updateSortIcons();

      if (!total) {
        $tbody.html('<tr><td colspan="' + columns.length + '" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1 opacity-50"></i>' + escHtml(opts.emptyText || 'لا توجد سجلات مطابقة') + '</td></tr>');
        $info.text('0 سجل');
        $pages.empty();
        return;
      }

      var showAll = state.printing || state.pageSize === 'all';
      var ps = showAll ? total : (parseInt(state.pageSize, 10) || 10);
      var totalPages = Math.max(1, Math.ceil(total / ps));
      if (state.page > totalPages) state.page = totalPages;
      if (state.page < 1) state.page = 1;

      var startIdx = showAll ? 0 : (state.page - 1) * ps;
      var endIdx = showAll ? total : Math.min(total, startIdx + ps);
      var slice = filtered.slice(startIdx, endIdx);

      $tbody.html(slice.map(function (row, i) {
        var globalIdx = startIdx + i;
        var tds = columns.map(function (col) {
          var cls = col.tdClass ? ' class="' + col.tdClass + '"' : '';
          return '<td' + cls + '>' + col.render(row, globalIdx) + '</td>';
        }).join('');
        return '<tr>' + tds + '</tr>';
      }).join(''));

      $info.text('عرض ' + (startIdx + 1) + '–' + endIdx + ' من ' + total + ' سجل');

      if (showAll || totalPages <= 1) {
        $pages.empty();
        return;
      }

      var btns = [];
      btns.push('<button type="button" class="btn btn-sm btn-light border js-dt-p" data-p="' + (state.page - 1) + '"' + (state.page <= 1 ? ' disabled' : '') + '>السابق</button>');
      for (var p = 1; p <= totalPages; p++) {
        if (totalPages > 7 && p !== 1 && p !== totalPages && Math.abs(p - state.page) > 1) {
          if (btns[btns.length - 1] !== '<span class="px-1 text-muted">…</span>') {
            btns.push('<span class="px-1 text-muted">…</span>');
          }
          continue;
        }
        btns.push('<button type="button" class="btn btn-sm ' + (p === state.page ? 'btn-wd' : 'btn-light border') + ' js-dt-p" data-p="' + p + '">' + p + '</button>');
      }
      btns.push('<button type="button" class="btn btn-sm btn-light border js-dt-p" data-p="' + (state.page + 1) + '"' + (state.page >= totalPages ? ' disabled' : '') + '>التالي</button>');
      $pages.html(btns.join(''));
    }

    $root.on('input', '.js-dt-q', function () {
      var val = this.value;
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        state.q = val;
        state.page = 1;
        renderBody();
      }, 120);
    });

    $root.on('change', '.js-dt-ps', function () {
      state.pageSize = this.value === 'all' ? 'all' : (parseInt(this.value, 10) || 10);
      state.page = 1;
      renderBody();
    });

    $thead.on('click', 'th.wd-dt-sort', function () {
      var key = $(this).data('key');
      if (state.sortKey === key) {
        state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
      } else {
        state.sortKey = key;
        state.sortDir = 'desc';
      }
      state.page = 1;
      renderBody();
    });

    $pages.on('click', '.js-dt-p', function () {
      var p = parseInt($(this).data('p'), 10);
      if (!isNaN(p)) { state.page = p; renderBody(); }
    });

    var instance = {
      setData: function (rows) {
        state.rows = rows || [];
        renderBody();
      },
      refresh: renderBody,
      getFilteredRows: getFilteredAndSorted,
      setPrintMode: function (flag) {
        state.printing = !!flag;
        renderBody();
      }
    };

    registry.push(instance);
    return instance;
  }

  if (typeof window.addEventListener === 'function') {
    window.addEventListener('beforeprint', function () {
      registry.forEach(function (dt) { dt.setPrintMode(true); });
    });
    window.addEventListener('afterprint', function () {
      registry.forEach(function (dt) { dt.setPrintMode(false); });
    });
  }

  window.WDDataTable = { create: create };
})(window, jQuery);
