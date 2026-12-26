/* =========================================================
   وصلة دم | Unified Data Service Layer (Mock <-> Laravel API)
   ---------------------------------------------------------
   Keeps all UI controllers decoupled from storage/transport.
   - mode === 'mock': delegates to window.WD (localStorage demo)
   - mode === 'api' : performs fetch() calls against Laravel JSON routes
   ========================================================= */
(function (window) {
  'use strict';

  function cfg() { return window.WD_CONFIG || { mode: 'mock', apiBase: '/api', endpoints: {}, csrfToken: '' }; }

  function buildUrl(key, params, query) {
    var c = cfg();
    var tpl = (c.endpoints && c.endpoints[key]) || '';
    if (params) {
      Object.keys(params).forEach(function (k) {
        tpl = tpl.replace('{' + k + '}', encodeURIComponent(params[k]));
      });
    }
    var url = c.apiBase.replace(/\/$/, '') + tpl;
    if (query) {
      var qs = Object.keys(query).filter(function (k) {
        return query[k] !== undefined && query[k] !== null && query[k] !== '';
      }).map(function (k) {
        return encodeURIComponent(k) + '=' + encodeURIComponent(query[k]);
      }).join('&');
      if (qs) url += (url.indexOf('?') === -1 ? '?' : '&') + qs;
    }
    return url;
  }

  function apiFetch(method, url, body) {
    var c = cfg();
    var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (c.csrfToken) headers['X-CSRF-TOKEN'] = c.csrfToken;
    var opts = { method: method, headers: headers, credentials: 'same-origin' };
    if (body !== undefined) {
      if (typeof FormData !== 'undefined' && body instanceof FormData) {
        opts.body = body;
      } else {
        headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
    }
    return fetch(url, opts).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (json) {
        if (!res.ok) {
          var firstErr = (json && json.errors)
            ? Object.keys(json.errors).map(function (k) { return json.errors[k][0]; })[0]
            : null;
          return { error: firstErr || (json && json.message) || ('خطأ في الاتصال (' + res.status + ')'), status: res.status };
        }
        return json;
      });
    });
  }

  function asPromise(val) {
    return typeof Promise !== 'undefined' ? Promise.resolve(val) : { then: function (fn) { fn(val); } };
  }

  function isApi() { return cfg().mode === 'api'; }

  /* ---------- Client Portal Service ---------- */
  var client = {
    getBanks: function (query) {
      return isApi() ? apiFetch('GET', buildUrl('banksIndex', null, query)) : asPromise(WD.getBanks());
    },
    getBank: function (id) {
      return isApi() ? apiFetch('GET', buildUrl('bankShow', { id: id })) : asPromise(WD.getBank(id));
    },
    createBooking: function (payload) {
      return isApi() ? apiFetch('POST', buildUrl('bookingsStore'), payload) : asPromise(WD.addBooking(payload));
    },
    createRequest: function (payload) {
      return isApi() ? apiFetch('POST', buildUrl('requestsStore'), payload) : asPromise(WD.createRequest(payload));
    },
    getRequest: function (id) {
      return isApi() ? apiFetch('GET', buildUrl('requestShow', { id: id })) : asPromise(WD.getRequest(id));
    },
    selectOffer: function (reqId, bankId, selection) {
      return isApi()
        ? apiFetch('POST', buildUrl('requestSelect', { id: reqId }), { bank_id: bankId, tiers: selection })
        : asPromise(WD.selectOffer(reqId, bankId, selection));
    },
    cancelRequest: function (reqId) {
      return isApi()
        ? apiFetch('POST', buildUrl('requestCancel', { id: reqId }))
        : asPromise(WD.cancelRequest(reqId));
    },
    loginPatient: function (phone, password) {
      return isApi()
        ? apiFetch('POST', buildUrl('patientLogin'), { phone: phone, password: password })
        : asPromise(WD.loginPatient(phone, password));
    },
    registerPatient: function (payload) {
      return isApi()
        ? apiFetch('POST', buildUrl('patientRegister'), payload)
        : asPromise(WD.registerPatient(payload));
    },
    updatePatientProfile: function (id, mutatorOrPayload) {
      return isApi()
        ? apiFetch('PUT', buildUrl('patientProfile'), mutatorOrPayload)
        : asPromise(WD.updatePatient(id, mutatorOrPayload));
    }
  };

  /* ---------- Blood Bank Dashboard Service ---------- */
  var bank = {
    login: function (identifier, password) {
      return isApi()
        ? apiFetch('POST', buildUrl('bankLogin'), { identifier: identifier, password: password })
        : asPromise(WD.login(identifier, password));
    },
    logout: function () {
      return isApi() ? apiFetch('POST', buildUrl('bankLogout')) : asPromise(WD.logout());
    },
    getAnalytics: function (bankId, opts) {
      return isApi()
        ? apiFetch('GET', buildUrl('bankAnalytics', null, opts))
        : asPromise(WD.getBankAnalytics(bankId, opts));
    },
    updateStock: function (bankId, kind, type, delta) {
      return isApi()
        ? apiFetch('PATCH', buildUrl('bankStock'), { kind: kind, type: type, delta: delta })
        : asPromise(WD.updateStock(bankId, kind, type, delta));
    },
    setStock: function (bankId, kind, type, qty) {
      return isApi()
        ? apiFetch('PUT', buildUrl('bankStock'), { kind: kind, type: type, qty: qty })
        : asPromise(WD.setStock(bankId, kind, type, qty));
    },
    setBookingStatus: function (code, status) {
      return isApi()
        ? apiFetch('PATCH', buildUrl('bankBookingState', { code: code }), { status: status })
        : asPromise(WD.setBookingStatus(code, status));
    },
    sendOffer: function (reqId, bankId, opts) {
      return isApi()
        ? apiFetch('POST', buildUrl('bankOfferStore', { id: reqId }), opts)
        : asPromise(WD.sendOffer(reqId, bankId, opts));
    },
    withdrawOffer: function (reqId, bankId) {
      return isApi()
        ? apiFetch('POST', buildUrl('bankOfferWithdraw', { id: reqId }))
        : asPromise(WD.withdrawOffer(reqId, bankId));
    },
    declineRequest: function (reqId, bankId) {
      return isApi()
        ? apiFetch('POST', buildUrl('bankReqDecline', { id: reqId }))
        : asPromise(WD.declineRequest(reqId, bankId));
    },
    markNotifsRead: function (bankId) {
      return isApi()
        ? apiFetch('POST', buildUrl('bankNotifsRead'))
        : asPromise(WD.markNotifsRead('bank:' + bankId));
    }
  };

  window.WDService = {
    isApi: isApi,
    buildUrl: buildUrl,
    client: client,
    bank: bank
  };
})(window);
