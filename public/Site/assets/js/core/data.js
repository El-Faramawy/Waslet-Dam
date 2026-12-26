/* =========================================================
   وصلة دم | Waslet Dam — Mock data layer
   Persists to localStorage so changes made in one tab (patient /
   blood-bank dashboard) appear instantly in the others.
   ---------------------------------------------------------
   Modules:
   - Products (blood, plasma, cryo, platelets...) & stock
   - Banks (tiers, terms, prices, service coverage area)
   - Bookings (direct booking from a specific bank)
   - Broadcast requests (Uber-like: one request → many banks → offers)
   - Notifications (bank:<id> / req:<id>)
   - Patients (optional accounts) + de-duplicated documents store
   ========================================================= */
(function (window) {
  'use strict';

  var STORE_KEY = 'waslet_dam_banks_v1';
  var BOOK_KEY = 'waslet_dam_bookings_v1';
  var SESSION_KEY = 'waslet_dam_session';
  var DOCS_KEY = 'waslet_dam_docs_v1';
  var PATIENTS_KEY = 'waslet_dam_patients_v1';
  var PATIENT_SESSION_KEY = 'waslet_dam_patient_session';
  var REQ_KEY = 'waslet_dam_requests_v1';
  var NOTIF_KEY = 'waslet_dam_notifs_v1';
  var MYREQ_KEY = 'waslet_dam_my_requests';
  var SCHEMA = 3;

  var TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

  /* ---------- Products ---------- */
  var PRODUCTS = [
    { id: 'blood', label: 'دم كامل', short: 'دم', en: 'Whole Blood', icon: 'bi-droplet-fill', unit: 'كيس', group: 'blood', seedFactor: 1, basePrice: 350 },
    { id: 'plasma', label: 'بلازما', short: 'بلازما', en: 'Fresh Frozen Plasma', icon: 'bi-moisture', unit: 'كيس', group: 'plasma', seedFactor: 0.45, basePrice: 450 },
    { id: 'cryo', label: 'كرايو', short: 'كرايو', en: 'Cryoprecipitate (Cryo)', icon: 'bi-snow', unit: 'كيس', group: 'cryo', seedFactor: 0.35, basePrice: 600 },
    { id: 'plt_sd6', label: 'صفائح متبرع واحد 6 وحدات', short: 'صفائح 6 وحدات', en: 'Platelets single donor 6 units', icon: 'bi-hexagon-half', unit: 'كيس', group: 'platelets', seedFactor: 0.3, basePrice: 1800 },
    { id: 'plt_sd12', label: 'صفائح متبرع واحد 12 وحدة', short: 'صفائح 12 وحدة', en: 'Platelets single donor 12 units', icon: 'bi-hexagon-half', unit: 'كيس', group: 'platelets', seedFactor: 0.2, basePrice: 3200 },
    { id: 'plt_sd24', label: 'صفائح متبرع واحد 24 وحدة', short: 'صفائح 24 وحدة', en: 'Platelets single donor 24 units', icon: 'bi-hexagon-half', unit: 'كيس', group: 'platelets', seedFactor: 0.12, basePrice: 5800 },
    { id: 'plt_md', label: 'صفائح متعددة المتبرعين', short: 'صفائح متعددة', en: 'Platelets multi donor', icon: 'bi-hexagon-fill', unit: 'وحدة', group: 'platelets', seedFactor: 0.5, basePrice: 900 }
  ];
  var KIND_IDS = PRODUCTS.map(function (p) { return p.id; });

  function product(id) { return PRODUCTS.filter(function (p) { return p.id === id; })[0] || PRODUCTS[0]; }
  function kindLabel(id) { return product(id).label; }
  function kindShort(id) { return product(id).short; }
  function isKind(id) { return KIND_IDS.indexOf(id) !== -1; }

  /* ---------- Governorates (with capital city & centre coordinates) ---------- */
  var GOV_INFO = [
    { name: 'القاهرة', city: 'القاهرة', lat: 30.0444, lng: 31.2357 },
    { name: 'الجيزة', city: 'الجيزة', lat: 30.0131, lng: 31.2089 },
    { name: 'الإسكندرية', city: 'الإسكندرية', lat: 31.2001, lng: 29.9187 },
    { name: 'القليوبية', city: 'بنها', lat: 30.4660, lng: 31.1858 },
    { name: 'الدقهلية', city: 'المنصورة', lat: 31.0409, lng: 31.3785 },
    { name: 'الشرقية', city: 'الزقازيق', lat: 30.5877, lng: 31.5020 },
    { name: 'الغربية', city: 'طنطا', lat: 30.7865, lng: 31.0004 },
    { name: 'المنوفية', city: 'شبين الكوم', lat: 30.5590, lng: 31.0100 },
    { name: 'البحيرة', city: 'دمنهور', lat: 31.0341, lng: 30.4682 },
    { name: 'كفر الشيخ', city: 'كفر الشيخ', lat: 31.1107, lng: 30.9388 },
    { name: 'دمياط', city: 'دمياط', lat: 31.4165, lng: 31.8133 },
    { name: 'بورسعيد', city: 'بورسعيد', lat: 31.2653, lng: 32.3019 },
    { name: 'الإسماعيلية', city: 'الإسماعيلية', lat: 30.5965, lng: 32.2715 },
    { name: 'السويس', city: 'السويس', lat: 29.9668, lng: 32.5498 },
    { name: 'الفيوم', city: 'الفيوم', lat: 29.3084, lng: 30.8428 },
    { name: 'بني سويف', city: 'بني سويف', lat: 29.0661, lng: 31.0994 },
    { name: 'المنيا', city: 'المنيا', lat: 28.1099, lng: 30.7503 },
    { name: 'أسيوط', city: 'أسيوط', lat: 27.1783, lng: 31.1859 },
    { name: 'سوهاج', city: 'سوهاج', lat: 26.5591, lng: 31.6957 },
    { name: 'قنا', city: 'قنا', lat: 26.1551, lng: 32.7160 },
    { name: 'الأقصر', city: 'الأقصر', lat: 25.6872, lng: 32.6396 },
    { name: 'أسوان', city: 'أسوان', lat: 24.0889, lng: 32.8998 },
    { name: 'البحر الأحمر', city: 'الغردقة', lat: 27.2579, lng: 33.8116 },
    { name: 'مطروح', city: 'مرسى مطروح', lat: 31.3543, lng: 27.2373 },
    { name: 'شمال سيناء', city: 'العريش', lat: 31.1316, lng: 33.7984 },
    { name: 'جنوب سيناء', city: 'الطور', lat: 28.2416, lng: 33.6222 },
    { name: 'الوادي الجديد', city: 'الخارجة', lat: 25.4390, lng: 30.5586 }
  ];
  var GOVS = GOV_INFO.map(function (g) { return g.name; });

  function govInfo(name) { return GOV_INFO.filter(function (g) { return g.name === name; })[0] || null; }
  function govLabel(name) {
    var g = govInfo(name);
    if (!g) return name || '';
    return g.city && g.city !== g.name ? g.name + ' (' + g.city + ')' : g.name;
  }

  var KIND_LABELS = { hospital: 'مستشفى', bank: 'بنك دم', center: 'مركز نقل دم' };

  var CHRONIC = [
    { id: 'thalassemia', label: 'أنيميا البحر المتوسط (الثلاسيميا)' },
    { id: 'sickle', label: 'الأنيميا المنجلية' },
    { id: 'hemophilia', label: 'الهيموفيليا (سيولة الدم)' },
    { id: 'ckd', label: 'الفشل الكلوي / الغسيل الكلوي' },
    { id: 'cancer', label: 'الأورام / سرطان الدم (علاج كيماوي)' },
    { id: 'aplastic', label: 'الأنيميا اللاتنسجية / فشل النخاع' },
    { id: 'itp', label: 'نقص الصفائح المناعي (ITP)' },
    { id: 'liver', label: 'أمراض الكبد المزمنة' },
    { id: 'other', label: 'مرض مزمن آخر' }
  ];
  function chronicLabel(id) { var c = CHRONIC.filter(function (x) { return x.id === id; })[0]; return c ? c.label : id; }

  var DEFAULT_LOCATION = { lat: 30.0444, lng: 31.2357, label: 'وسط القاهرة (موقع افتراضي)' };

  // Build a stock object from an array ordered like TYPES
  function s(arr) { var o = {}; TYPES.forEach(function (t, i) { o[t] = arr[i]; }); return o; }

  function smallHash(str) {
    var h = 0;
    for (var i = 0; i < str.length; i++) { h = ((h << 5) - h + str.charCodeAt(i)) | 0; }
    return Math.abs(h);
  }

  /* ---------- Tiers / terms / prices ---------- */
  function defaultTiers(noDonorPrice, withDonorPrice, anyDonors, sameDonors) {
    return [
      { id: 'no_donor', title: 'دفع كامل بدون متبرعين', badge: 'الأسرع', pricePerBag: noDonorPrice || 5000, donorsPerBag: 0, donorScope: 'none', donorDesc: 'بدون متبرعين' },
      { id: 'any_donor', title: 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', badge: 'مرن', pricePerBag: withDonorPrice || 1000, donorsPerBag: anyDonors || 4, donorScope: 'any', donorDesc: 'أي فصيلة / عام' },
      { id: 'same_donor', title: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', badge: 'الأوفر في المتبرعين', pricePerBag: withDonorPrice || 1000, donorsPerBag: sameDonors || 2, donorScope: 'same', donorDesc: 'نفس الفصيلة' }
    ];
  }

  function defaultProductTiers(kind, bloodTiers) {
    if (kind === 'blood') return clone(bloodTiers && bloodTiers.length ? bloodTiers : defaultTiers(5000, 1000, 4, 2));
    var presets = {
      plasma:   [1400, 450, 2, 1],
      cryo:     [1600, 600, 2, 1],
      plt_sd6:  [3600, 1800, 2, 1],
      plt_sd12: [5800, 3200, 2, 1],
      plt_sd24: [9500, 5800, 2, 1],
      plt_md:   [2200, 900, 2, 1]
    };
    var cfg = presets[kind] || [2000, 800, 2, 1];
    return defaultTiers(cfg[0], cfg[1], cfg[2], cfg[3]);
  }

  function getBankTiers(bank, kind) {
    var k = kind || 'blood';
    if (bank && bank.productTiers && bank.productTiers[k] && bank.productTiers[k].length) {
      return bank.productTiers[k];
    }
    if (bank && bank.tiers && bank.tiers.length && k === 'blood') return bank.tiers;
    return defaultProductTiers(k, bank && bank.tiers);
  }

  function formatDonorsCount(n) {
    if (n <= 0) return 'بدون متبرعين';
    if (n === 1) return 'متبرع واحد';
    if (n === 2) return '2 متبرعين';
    if (n <= 10) return n + ' متبرعين';
    return n + ' متبرع';
  }

  function formatDonorReq(tier, bags) {
    var mult = bags || 1;
    var n = ((tier && tier.donorsPerBag) || 0) * mult;
    if (!tier || n <= 0 || tier.donorScope === 'none') return 'بدون متبرعين';
    var scopeTxt = tier.donorScope === 'same' ? ' من نفس الفصيلة' : (tier.donorScope === 'any' ? ' من أي فصيلة' : '');
    return formatDonorsCount(n) + scopeTxt;
  }

  function productBasePrice(kind, bank) {
    if (kind === 'blood') return (bank && bank.price && bank.price.blood) || 350;
    if (kind === 'plasma') return (bank && bank.price && bank.price.plasma) || 450;
    return product(kind).basePrice;
  }

  function defaultTypePricesFor(kind, bank) {
    var o = {}, base = productBasePrice(kind, bank);
    TYPES.forEach(function (t) { o[t] = base + (t.indexOf('-') !== -1 ? 100 : 0); });
    return o;
  }

  function defaultTermPresets() {
    return [
      { id: 'p_std', name: 'شروط الفصائل الشائعة', text: 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية للمريض أو المرافق عند الاستلام.' },
      { id: 'p_rare', name: 'شروط الفصائل النادرة (السالبة)', text: 'فصيلة نادرة — الأولوية للحالات الطارئة والحرجة، ويفضّل اصطحاب متبرعين من نفس الفصيلة.' },
      { id: 'p_plasma', name: 'شروط البلازما', text: 'تُجهّز وحدات البلازما المجمدة فور حضور المرافق، ويُفضّل إحضار حافظة تبريد عند النقل لمستشفى آخر.' },
      presetPlt()
    ];
  }
  function presetPlt() {
    return { id: 'p_plt', name: 'شروط الصفائح والكرايو', text: 'صلاحية الصفائح قصيرة — يجب الاستلام خلال ساعتين من التأكيد، وتُنقل في درجة حرارة الغرفة (لا توضع في الثلاجة). الكرايو يُجهّز عند الحضور.' };
  }

  function defaultRuleFor(kind, type, tiers) {
    var rare = type.indexOf('-') !== -1;
    var preset = kind === 'blood' ? (rare ? 'p_rare' : 'p_std') : (kind === 'plasma' ? 'p_plasma' : 'p_plt');
    return { tierIds: tiers.map(function (t) { return t.id; }), presetId: preset, customTerm: '' };
  }

  function defaultTypeRulesFor(kind, tiers) {
    var o = {};
    TYPES.forEach(function (t) { o[t] = defaultRuleFor(kind, t, tiers); });
    return o;
  }

  function seedStockFor(bank, kind) {
    var p = product(kind), blood = (bank.stock && bank.stock.blood) || {};
    var o = {};
    TYPES.forEach(function (t) {
      var base = (blood[t] || 0) * p.seedFactor;
      var jitter = (smallHash(bank.id + kind + t) % 3) - 1;
      o[t] = Math.max(0, Math.round(base + (base > 0 ? jitter : 0)));
    });
    return o;
  }

  function defaultCoverage(b) { return { mode: 'gov', govs: [b.gov], radiusKm: 50 }; }

  function normalizeBank(b) {
    if (!b.email) b.email = b.username + '@wasletdam.eg';
    if (!b.hospitalName) b.hospitalName = b.name.replace(/^بنك الدم\s*-\s*|^بنك دم\s*/, '');
    if (typeof b.phoneAlt === 'undefined') b.phoneAlt = '';
    if (!b.tiers || !b.tiers.length) b.tiers = defaultTiers(5000, 1000, 4, 2);
    if (!b.productTiers) b.productTiers = {};
    KIND_IDS.forEach(function (k) {
      if (!b.productTiers[k] || !b.productTiers[k].length) {
        b.productTiers[k] = defaultProductTiers(k, b.tiers);
      }
    });
    b.tiers = b.productTiers.blood;
    if (!b.price) b.price = { blood: 350, plasma: 450 };
    if (!b.stock) b.stock = {};
    if (!b.stock.blood) b.stock.blood = s([0, 0, 0, 0, 0, 0, 0, 0]);
    KIND_IDS.forEach(function (k) { if (!b.stock[k]) b.stock[k] = seedStockFor(b, k); });

    if (!b.typePrices) b.typePrices = {};
    KIND_IDS.forEach(function (k) { if (!b.typePrices[k]) b.typePrices[k] = defaultTypePricesFor(k, b); });

    if (!b.termPresets || !b.termPresets.length) b.termPresets = defaultTermPresets();
    if ((b.schema || 1) < 2 && !b.termPresets.some(function (p) { return p.id === 'p_plt'; })) b.termPresets.push(presetPlt());

    if (!b.typeRules) b.typeRules = {};
    KIND_IDS.forEach(function (k) { if (!b.typeRules[k]) b.typeRules[k] = defaultTypeRulesFor(k, b.productTiers[k]); });

    if (typeof b.termsText === 'undefined') {
      b.termsText = 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية للمريض أو المرافق عند الاستلام. صلاحية الحجز 4 ساعات من وقت التأكيد.';
    }
    if (!b.coverage || !b.coverage.mode) b.coverage = defaultCoverage(b);
    if (!b.coverage.govs || !b.coverage.govs.length) b.coverage.govs = [b.gov];
    if (!b.coverage.radiusKm) b.coverage.radiusKm = 50;
    b.schema = SCHEMA;
    return b;
  }

  function typePriceDiff(bank, kind, type) {
    if (!bank || !bank.typePrices || !bank.typePrices[kind]) return 0;
    var map = bank.typePrices[kind];
    var minVal = Infinity;
    TYPES.forEach(function (t) {
      var v = parseInt(map[t], 10);
      if (isFinite(v) && v < minVal) minVal = v;
    });
    if (!isFinite(minVal)) return 0;
    var cur = parseInt(map[type], 10);
    return isFinite(cur) ? Math.max(0, cur - minVal) : 0;
  }

  function getRulesForProduct(bank, kind, type) {
    var tiers = getBankTiers(bank, kind);
    var presets = (bank && bank.termPresets) ? bank.termPresets : defaultTermPresets();
    var rule = (bank && bank.typeRules && bank.typeRules[kind] && bank.typeRules[kind][type])
      ? bank.typeRules[kind][type]
      : { tierIds: tiers.map(function (t) { return t.id; }), presetId: '', customTerm: '' };

    var allowedTiers = tiers.filter(function (t) {
      return !rule.tierIds || !rule.tierIds.length || rule.tierIds.indexOf(t.id) !== -1;
    });
    if (!allowedTiers.length) allowedTiers = tiers;

    // Apply per-type price differential (e.g. rare Rh- surcharge) to each tier
    var diff = typePriceDiff(bank, kind, type);
    var resolvedTiers = allowedTiers.map(function (t) {
      return $extend({}, t, { pricePerBag: Math.max(0, (t.pricePerBag || 0) + diff) });
    });

    var preset = presets.filter(function (p) { return p.id === rule.presetId; })[0] || null;
    var parts = [];
    if (preset && preset.text) parts.push(preset.text);
    if (rule.customTerm) parts.push(rule.customTerm);

    return {
      rule: rule,
      tiers: resolvedTiers,
      presetName: preset ? preset.name : '',
      termText: parts.join(' — ') || (bank && bank.termsText) || ''
    };
  }

  function groupDonorsFromItems(resolvedItems) {
    var sameMap = {};
    var anyCount = 0;
    (resolvedItems || []).forEach(function (it) {
      var n = parseInt(it.donorsRequired, 10) || 0;
      if (n <= 0 || it.donorScope === 'none') return;
      if (it.donorScope === 'same') {
        sameMap[it.type] = (sameMap[it.type] || 0) + n;
      } else {
        anyCount += n;
      }
    });
    var groups = [];
    Object.keys(sameMap).forEach(function (t) {
      groups.push({ scope: 'same', type: t, count: sameMap[t], label: formatDonorsCount(sameMap[t]) + ' من نفس فصيلة ' + t });
    });
    if (anyCount > 0) {
      groups.push({ scope: 'any', type: null, count: anyCount, label: formatDonorsCount(anyCount) + ' من أي فصيلة' });
    }
    return groups;
  }

  function formatDonorGroups(groups) {
    if (!groups || !groups.length) return 'بدون متبرعين';
    return groups.map(function (g) { return g.label; }).join(' + ');
  }

  /**
   * Resolve a mixed order (each row has { kind, type, bags, tierId? }) into
   * itemized prices, donors, terms, and grand totals.
   */
  function summarizeOrder(bank, rows) {
    var items = (rows || []).map(function (r) {
      var bags = Math.max(1, parseInt(r.bags, 10) || 1);
      var info = getRulesForProduct(bank, r.kind, r.type);
      var tier = info.tiers.filter(function (t) { return t.id === r.tierId; })[0] || info.tiers[0];
      var unitPrice = tier ? (tier.pricePerBag || 0) : 0;
      var donorsPerBag = tier ? (tier.donorsPerBag || 0) : 0;
      return {
        kind: r.kind,
        type: r.type,
        bags: bags,
        tierId: tier ? tier.id : '',
        tierTitle: tier ? tier.title : '',
        unitPrice: unitPrice,
        subtotal: unitPrice * bags,
        donorsPerBag: donorsPerBag,
        donorsRequired: donorsPerBag * bags,
        donorScope: tier ? tier.donorScope : 'none',
        donorDesc: tier ? tier.donorDesc : 'بدون متبرعين',
        presetName: info.presetName,
        termText: info.termText
      };
    });
    var totalBags = items.reduce(function (s2, it) { return s2 + it.bags; }, 0);
    var totalPrice = items.reduce(function (s2, it) { return s2 + it.subtotal; }, 0);
    var totalDonors = items.reduce(function (s2, it) { return s2 + it.donorsRequired; }, 0);
    var donorGroups = groupDonorsFromItems(items);
    return {
      items: items,
      totalBags: totalBags,
      totalPrice: totalPrice,
      totalDonors: totalDonors,
      donorGroups: donorGroups,
      donorSummary: formatDonorGroups(donorGroups)
    };
  }

  function getEffectiveTiersForItems(bank, items) {
    var allTiers = getBankTiers(bank, items && items[0] ? items[0].kind : 'blood');
    if (!items || !items.length) return { tiers: allTiers, itemTerms: [] };

    var perItem = items.map(function (it) {
      var info = getRulesForProduct(bank, it.kind, it.type);
      return { kind: it.kind, type: it.type, tiers: info.tiers, tierIds: info.tiers.map(function (t) { return t.id; }), presetName: info.presetName, termText: info.termText };
    });

    var common = allTiers.filter(function (t) {
      return perItem.every(function (pi) { return pi.tierIds.indexOf(t.id) !== -1; });
    });
    if (!common.length) {
      common = allTiers.filter(function (t) {
        return perItem.some(function (pi) { return pi.tierIds.indexOf(t.id) !== -1; });
      });
    }
    return { tiers: common.length ? common : allTiers, itemTerms: perItem };
  }

  function getDemoDocImage(docType, patient) {
    var title = docType === 'letter' ? 'جواب مستشفى رسمي — طلب دم' : 'بطاقة الرقم القومي (نموذج تجريبي)';
    var sub = docType === 'letter' ? 'المريض: ' + (patient || 'مريض') : 'الاسم: ' + (patient || 'مريض');
    var accent = docType === 'letter' ? '#C62828' : '#1565C0';
    var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="520" height="320" viewBox="0 0 520 320">' +
      '<rect width="520" height="320" rx="16" fill="#F8F9FA" stroke="' + accent + '" stroke-width="4"/>' +
      '<rect x="0" y="0" width="520" height="62" rx="14" fill="' + accent + '"/>' +
      '<text x="260" y="39" text-anchor="middle" fill="#fff" font-family="Cairo, Arial, sans-serif" font-size="20" font-weight="bold">' + title + '</text>' +
      '<text x="480" y="110" text-anchor="end" fill="#1F2933" font-family="Cairo, Arial, sans-serif" font-size="18" font-weight="bold">' + esc(sub) + '</text>' +
      '<rect x="40" y="135" width="440" height="14" rx="7" fill="#E2E8F0"/>' +
      '<rect x="120" y="165" width="360" height="14" rx="7" fill="#E2E8F0"/>' +
      '<rect x="180" y="195" width="300" height="14" rx="7" fill="#E2E8F0"/>' +
      '<circle cx="95" cy="255" r="34" fill="none" stroke="' + accent + '" stroke-width="3" stroke-dasharray="6 4"/>' +
      '<text x="95" y="260" text-anchor="middle" fill="' + accent + '" font-family="Cairo, Arial, sans-serif" font-size="13" font-weight="bold">ختم رسمي</text>' +
      '<text x="480" y="275" text-anchor="end" fill="#6B7280" font-family="Cairo, Arial, sans-serif" font-size="13">مستند تجريبي للمعاينة — منصة وصلة دم</text>' +
      '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
  }

  function stockOf(bank, kind, type) {
    return (bank && bank.stock && bank.stock[kind] && bank.stock[kind][type]) ? bank.stock[kind][type] : 0;
  }

  function getAvailableProducts(bank) {
    var list = [];
    if (!bank || !bank.stock) return list;
    KIND_IDS.forEach(function (kind) {
      TYPES.forEach(function (t) {
        var qty = stockOf(bank, kind, t);
        if (qty > 0) list.push({ kind: kind, type: t, qty: qty });
      });
    });
    return list;
  }

  var now = Date.now();
  var MIN = 60 * 1000;

  var SEED = [
    { id: 'b1', username: 'kasr', name: 'بنك الدم - مستشفى القصر العيني', kind: 'hospital', gov: 'القاهرة', address: 'شارع القصر العيني، المنيل', lat: 30.0310, lng: 31.2290, phone: '0223654060', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 350, plasma: 450 },
      tiers: defaultTiers(5000, 1000, 4, 2), coverage: { mode: 'gov', govs: ['القاهرة', 'الجيزة'], radiusKm: 50 },
      stock: { blood: s([14, 3, 9, 0, 4, 1, 18, 2]), plasma: s([6, 0, 4, 1, 2, 0, 7, 0]) }, updatedAt: now - 12 * MIN },
    { id: 'b2', username: 'nbts', name: 'المركز القومي لخدمات نقل الدم', kind: 'center', gov: 'الجيزة', address: 'العجوزة، شارع النيل', lat: 30.0590, lng: 31.2080, phone: '0233021666', hours: '8 ص - 10 م', verified: true, price: { blood: 300, plasma: 400 },
      tiers: defaultTiers(4500, 800, 4, 2), coverage: { mode: 'gov', govs: ['الجيزة', 'القاهرة', 'القليوبية'], radiusKm: 50 },
      stock: { blood: s([22, 6, 17, 4, 8, 2, 30, 5]), plasma: s([10, 2, 8, 1, 3, 1, 12, 2]) }, updatedAt: now - 5 * MIN },
    { id: 'b3', username: 'demerdash', name: 'بنك دم مستشفى الدمرداش الجامعي', kind: 'hospital', gov: 'القاهرة', address: 'العباسية، شارع رمسيس', lat: 30.0770, lng: 31.2760, phone: '0226831660', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 320, plasma: 420 },
      tiers: defaultTiers(5000, 1000, 4, 2), coverage: { mode: 'gov', govs: ['القاهرة'], radiusKm: 50 },
      stock: { blood: s([5, 0, 7, 1, 0, 0, 9, 1]), plasma: s([3, 0, 2, 0, 1, 0, 4, 0]) }, updatedAt: now - 40 * MIN },
    { id: 'b4', username: 'redcrescent', name: 'بنك دم الهلال الأحمر المصري', kind: 'bank', gov: 'القاهرة', address: 'شارع رمسيس، وسط البلد', lat: 30.0560, lng: 31.2400, phone: '0225750558', hours: '9 ص - 9 م', verified: true, price: { blood: 280, plasma: 380 },
      tiers: defaultTiers(4000, 750, 3, 2), coverage: { mode: 'radius', govs: ['القاهرة'], radiusKm: 100 },
      stock: { blood: s([11, 2, 6, 2, 3, 1, 15, 3]), plasma: s([5, 1, 3, 0, 2, 0, 6, 1]) }, updatedAt: now - 22 * MIN },
    { id: 'b5', username: 'maadi', name: 'بنك الدم - مستشفى المعادي', kind: 'hospital', gov: 'القاهرة', address: 'كورنيش المعادي', lat: 29.9600, lng: 31.2569, phone: '0225252111', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 450, plasma: 600 },
      coverage: { mode: 'radius', govs: ['القاهرة'], radiusKm: 30 },
      stock: { blood: s([4, 1, 2, 0, 1, 0, 6, 0]), plasma: s([2, 0, 1, 0, 0, 0, 3, 0]) }, updatedAt: now - 75 * MIN },
    { id: 'b6', username: 'zayed', name: 'بنك دم مستشفى الشيخ زايد التخصصي', kind: 'hospital', gov: 'الجيزة', address: 'الحي الأول، الشيخ زايد', lat: 30.0200, lng: 30.9800, phone: '0238500111', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 400, plasma: 520 },
      coverage: { mode: 'radius', govs: ['الجيزة'], radiusKm: 40 },
      stock: { blood: s([8, 2, 5, 1, 2, 1, 10, 1]), plasma: s([4, 1, 2, 0, 1, 0, 5, 0]) }, updatedAt: now - 18 * MIN },
    { id: 'b7', username: 'alex', name: 'بنك الدم الإقليمي بالإسكندرية', kind: 'center', gov: 'الإسكندرية', address: 'سموحة، طريق 14 مايو', lat: 31.2001, lng: 29.9187, phone: '034282505', hours: '8 ص - 11 م', verified: true, price: { blood: 300, plasma: 400 },
      coverage: { mode: 'gov', govs: ['الإسكندرية', 'البحيرة'], radiusKm: 50 },
      stock: { blood: s([19, 4, 12, 2, 6, 1, 24, 4]), plasma: s([8, 1, 5, 1, 2, 0, 9, 1]) }, updatedAt: now - 9 * MIN },
    { id: 'b8', username: 'mansoura', name: 'بنك دم مستشفى المنصورة الجامعي', kind: 'hospital', gov: 'الدقهلية', address: 'شارع جيهان، المنصورة', lat: 31.0409, lng: 31.3785, phone: '0502267000', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 },
      stock: { blood: s([12, 1, 8, 0, 3, 0, 16, 2]), plasma: s([5, 0, 3, 0, 1, 0, 6, 1]) }, updatedAt: now - 30 * MIN },
    { id: 'b9', username: 'tanta', name: 'بنك دم مستشفى طنطا الجامعي', kind: 'hospital', gov: 'الغربية', address: 'شارع الجيش، طنطا', lat: 30.7865, lng: 31.0004, phone: '0403331577', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 },
      stock: { blood: s([7, 0, 4, 1, 2, 0, 9, 0]), plasma: s([2, 0, 2, 0, 0, 0, 3, 0]) }, updatedAt: now - 55 * MIN },
    { id: 'b10', username: 'zagazig', name: 'بنك دم مستشفى الزقازيق الجامعي', kind: 'hospital', gov: 'الشرقية', address: 'حي الزهور، الزقازيق', lat: 30.5877, lng: 31.5020, phone: '0552309000', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 280, plasma: 380 },
      stock: { blood: s([9, 2, 6, 0, 2, 0, 11, 1]), plasma: s([3, 0, 2, 0, 1, 0, 4, 0]) }, updatedAt: now - 26 * MIN },
    { id: 'b11', username: 'benha', name: 'بنك دم مستشفى بنها التعليمي', kind: 'hospital', gov: 'القليوبية', address: 'شارع فريد ندا، بنها', lat: 30.4660, lng: 31.1858, phone: '0133227000', hours: '8 ص - 8 م', verified: false, price: { blood: 260, plasma: 360 },
      stock: { blood: s([6, 1, 3, 0, 1, 0, 7, 0]), plasma: s([2, 0, 1, 0, 0, 0, 2, 0]) }, updatedAt: now - 95 * MIN },
    { id: 'b12', username: 'suez', name: 'بنك دم مستشفى السويس العام', kind: 'hospital', gov: 'السويس', address: 'حي الأربعين، السويس', lat: 29.9668, lng: 32.5498, phone: '0623333000', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 },
      stock: { blood: s([5, 1, 4, 1, 1, 0, 8, 1]), plasma: s([2, 0, 2, 0, 1, 0, 3, 0]) }, updatedAt: now - 33 * MIN },
    { id: 'b13', username: 'assiut', name: 'بنك الدم الإقليمي بأسيوط', kind: 'center', gov: 'أسيوط', address: 'شارع الجمهورية، أسيوط', lat: 27.1783, lng: 31.1859, phone: '0882333200', hours: '8 ص - 10 م', verified: true, price: { blood: 250, plasma: 350 },
      coverage: { mode: 'radius', govs: ['أسيوط'], radiusKm: 150 },
      stock: { blood: s([13, 3, 10, 1, 4, 1, 17, 2]), plasma: s([6, 1, 4, 0, 2, 0, 7, 1]) }, updatedAt: now - 14 * MIN },
    { id: 'b14', username: 'aswan', name: 'بنك دم مستشفى أسوان الجامعي', kind: 'hospital', gov: 'أسوان', address: 'كورنيش النيل، أسوان', lat: 24.0889, lng: 32.8998, phone: '0972300100', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 250, plasma: 350 },
      stock: { blood: s([4, 0, 3, 0, 1, 0, 5, 1]), plasma: s([1, 0, 1, 0, 0, 0, 2, 0]) }, updatedAt: now - 120 * MIN }
  ];

  var DAY = 24 * 60 * MIN;
  var SEED_PATIENTS = [
    { id: 'p1', name: 'أحمد محمود', phone: '01000000000', password: '123456', nationalId: '', bloodType: 'B+', gov: 'القاهرة', address: 'مدينة نصر', hospital: 'مستشفى القصر العيني — أمراض الدم', chronic: ['thalassemia'], chronicOther: '', needs: ['blood'], idDoc: null, reportDoc: null, createdAt: now - 180 * DAY },
    { id: 'p2', name: 'سارة إبراهيم', phone: '01198765432', password: '123456', nationalId: '', bloodType: 'A+', gov: 'القاهرة', address: 'المنيل', hospital: 'القصر العيني — وحدة الكلى', chronic: ['ckd'], chronicOther: '', needs: ['blood', 'plasma'], idDoc: null, reportDoc: null, createdAt: now - 160 * DAY },
    { id: 'p3', name: 'كريم عبد الرحمن', phone: '01022334455', password: '123456', nationalId: '', bloodType: 'O+', gov: 'القاهرة', address: 'المعادي', hospital: 'معهد الأورام القومي', chronic: ['cancer'], chronicOther: '', needs: ['plt_sd6', 'blood'], idDoc: null, reportDoc: null, createdAt: now - 150 * DAY },
    { id: 'p4', name: 'مريم حسن', phone: '01144556677', password: '123456', nationalId: '', bloodType: 'A-', gov: 'الجيزة', address: 'الدقي', hospital: 'القصر العيني — الهيموفيليا', chronic: ['hemophilia'], chronicOther: '', needs: ['cryo', 'plasma'], idDoc: null, reportDoc: null, createdAt: now - 140 * DAY },
    { id: 'p5', name: 'عمر طارق', phone: '01277889900', password: '123456', nationalId: '', bloodType: 'O+', gov: 'القاهرة', address: 'مصر الجديدة', hospital: 'مستشفى الدمرداش', chronic: ['thalassemia'], chronicOther: '', needs: ['blood'], idDoc: null, reportDoc: null, createdAt: now - 130 * DAY },
    { id: 'p6', name: 'نورهان عادل', phone: '01555667788', password: '123456', nationalId: '', bloodType: 'AB+', gov: 'الجيزة', address: 'المهندسين', hospital: 'معهد الأورام', chronic: ['itp'], chronicOther: '', needs: ['plt_sd12', 'plt_md'], idDoc: null, reportDoc: null, createdAt: now - 120 * DAY },
    { id: 'p7', name: 'مصطفى سعيد', phone: '01066778899', password: '123456', nationalId: '', bloodType: 'B-', gov: 'القاهرة', address: 'حلوان', hospital: 'القصر العيني — الكبد', chronic: ['liver'], chronicOther: '', needs: ['plasma', 'cryo'], idDoc: null, reportDoc: null, createdAt: now - 110 * DAY },
    { id: 'p8', name: 'هدير محمد', phone: '01188990011', password: '123456', nationalId: '', bloodType: 'A+', gov: 'القاهرة', address: 'شبرا', hospital: 'مستشفى القصر العيني', chronic: ['sickle'], chronicOther: '', needs: ['blood'], idDoc: null, reportDoc: null, createdAt: now - 100 * DAY },
    { id: 'p9', name: 'يوسف أشرف', phone: '01233445566', password: '123456', nationalId: '', bloodType: 'O-', gov: 'الجيزة', address: 'الهرم', hospital: 'القصر العيني — النخاع', chronic: ['aplastic'], chronicOther: '', needs: ['blood', 'plt_sd6'], idDoc: null, reportDoc: null, createdAt: now - 95 * DAY },
    { id: 'p10', name: 'دينا شريف', phone: '01099001122', password: '123456', nationalId: '', bloodType: 'B+', gov: 'القاهرة', address: 'الزمالك', hospital: 'القصر العيني — أمراض الدم', chronic: ['thalassemia'], chronicOther: '', needs: ['blood'], idDoc: null, reportDoc: null, createdAt: now - 90 * DAY },
    { id: 'p11', name: 'خالد وليد', phone: '01122113344', password: '123456', nationalId: '', bloodType: 'O+', gov: 'القاهرة', address: 'العباسية', hospital: 'القصر العيني', chronic: ['ckd'], chronicOther: '', needs: ['blood', 'plasma'], idDoc: null, reportDoc: null, createdAt: now - 80 * DAY },
    { id: 'p12', name: 'إيمان جمال', phone: '01511223344', password: '123456', nationalId: '', bloodType: 'A+', gov: 'الجيزة', address: 'العجوزة', hospital: 'مستشفى العجوزة', chronic: ['hemophilia'], chronicOther: '', needs: ['cryo'], idDoc: null, reportDoc: null, createdAt: now - 70 * DAY }
  ];

  function mkBk(code, bankId, pId, name, phone, items, opt, tierTitle, donors, scope, total, status, ageMs, source) {
    var bags = items.reduce(function (acc, it) { return acc + it.bags; }, 0);
    return {
      code: code, bankId: bankId, patientId: pId || null, patient: name, phone: phone,
      items: items, kind: items[0].kind, type: items[0].type, bags: bags,
      option: opt, tierTitle: tierTitle, donorsRequired: donors, donorScope: scope,
      total: total, status: status, createdAt: now - ageMs, source: source || 'direct'
    };
  }

  var SEED_BOOKINGS = [
    // Today (b1)
    mkBk('WD-48217', 'b1', null, 'محمود عبد الله', '01012345678', [{ kind: 'blood', type: 'O+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 2000, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 2000, 'pending', 25 * MIN, 'direct'),
    mkBk('WD-48190', 'b1', 'p2', 'سارة إبراهيم', '01198765432', [{ kind: 'plasma', type: 'A+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 450, subtotal: 900, donorsRequired: 2, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 2, 'نفس الفصيلة', 900, 'done', 95 * MIN, 'direct'),
    mkBk('WD-48175', 'b1', 'p1', 'أحمد محمود', '01000000000', [{ kind: 'blood', type: 'B+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 2000, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 2000, 'done', 3 * 60 * MIN, 'request'),
    mkBk('WD-48160', 'b1', 'p3', 'كريم عبد الرحمن', '01022334455', [{ kind: 'plt_sd6', type: 'O+', bags: 2, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 3600, subtotal: 7200, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 7200, 'accepted', 4 * 60 * MIN, 'request'),
    // This week (b1)
    mkBk('WD-47910', 'b1', 'p1', 'أحمد محمود', '01000000000', [{ kind: 'blood', type: 'B+', bags: 3, tierId: 'any_donor', tierTitle: 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', unitPrice: 1000, subtotal: 3000, donorsRequired: 12, donorScope: 'any' }], 'any_donor', 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', 12, 'أي فصيلة / عام', 3000, 'done', 2 * DAY, 'direct'),
    mkBk('WD-47840', 'b1', 'p4', 'مريم حسن', '01144556677', [{ kind: 'cryo', type: 'A-', bags: 4, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 1700, subtotal: 6800, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 6800, 'done', 3 * DAY, 'direct'),
    mkBk('WD-47780', 'b1', 'p5', 'عمر طارق', '01277889900', [{ kind: 'blood', type: 'O+', bags: 2, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 5000, subtotal: 10000, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 10000, 'done', 4 * DAY, 'request'),
    mkBk('WD-47712', 'b1', 'p6', 'نورهان عادل', '01555667788', [{ kind: 'plt_sd12', type: 'AB+', bags: 1, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 5800, subtotal: 5800, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 5800, 'done', 5 * DAY, 'direct'),
    mkBk('WD-47655', 'b1', null, 'طارق فتحي', '01033441122', [{ kind: 'blood', type: 'A+', bags: 1, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 5000, subtotal: 5000, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 5000, 'cancelled', 5 * DAY + 120 * MIN, 'direct'),
    // This month (b1)
    mkBk('WD-47210', 'b1', 'p3', 'كريم عبد الرحمن', '01022334455', [{ kind: 'blood', type: 'O+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 2000, donorsRequired: 4, donorScope: 'same' }, { kind: 'plt_sd6', type: 'O+', bags: 2, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 3600, subtotal: 7200, donorsRequired: 0, donorScope: 'none' }], 'mixed', 'خيارات مخصصة لكل مشتق', 4, '4 متبرعين من نفس فصيلة O+', 9200, 'done', 9 * DAY, 'request'),
    mkBk('WD-47120', 'b1', 'p7', 'مصطفى سعيد', '01066778899', [{ kind: 'plasma', type: 'B-', bags: 3, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 1500, subtotal: 4500, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 4500, 'done', 11 * DAY, 'direct'),
    mkBk('WD-47030', 'b1', 'p8', 'هدير محمد', '01188990011', [{ kind: 'blood', type: 'A+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 2000, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 2000, 'done', 14 * DAY, 'direct'),
    mkBk('WD-46940', 'b1', 'p9', 'يوسف أشرف', '01233445566', [{ kind: 'blood', type: 'O-', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1100, subtotal: 2200, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 2200, 'done', 16 * DAY, 'request'),
    mkBk('WD-46880', 'b1', 'p10', 'دينا شريف', '01099001122', [{ kind: 'blood', type: 'B+', bags: 2, tierId: 'any_donor', tierTitle: 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', unitPrice: 1000, subtotal: 2000, donorsRequired: 8, donorScope: 'any' }], 'any_donor', 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', 8, 'أي فصيلة / عام', 2000, 'done', 19 * DAY, 'direct'),
    mkBk('WD-46790', 'b1', 'p11', 'خالد وليد', '01122113344', [{ kind: 'blood', type: 'O+', bags: 1, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 1000, donorsRequired: 2, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 2, 'نفس الفصيلة', 1000, 'done', 22 * DAY, 'direct'),
    mkBk('WD-46710', 'b1', 'p12', 'إيمان جمال', '01511223344', [{ kind: 'cryo', type: 'A+', bags: 3, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 600, subtotal: 1800, donorsRequired: 3, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 3, 'نفس الفصيلة', 1800, 'done', 25 * DAY, 'direct'),
    mkBk('WD-46650', 'b1', 'p2', 'سارة إبراهيم', '01198765432', [{ kind: 'blood', type: 'A+', bags: 2, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 5000, subtotal: 10000, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 10000, 'done', 27 * DAY, 'direct'),
    // Earlier this year (b1)
    mkBk('WD-45100', 'b1', 'p1', 'أحمد محمود', '01000000000', [{ kind: 'blood', type: 'B+', bags: 4, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 1000, subtotal: 4000, donorsRequired: 8, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 8, 'نفس الفصيلة', 4000, 'done', 45 * DAY, 'direct'),
    mkBk('WD-44820', 'b1', 'p4', 'مريم حسن', '01144556677', [{ kind: 'cryo', type: 'A-', bags: 5, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 700, subtotal: 3500, donorsRequired: 5, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 5, 'نفس الفصيلة', 3500, 'done', 62 * DAY, 'direct'),
    mkBk('WD-44210', 'b1', 'p5', 'عمر طارق', '01277889900', [{ kind: 'blood', type: 'O+', bags: 3, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 5000, subtotal: 15000, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 15000, 'done', 92 * DAY, 'request'),
    mkBk('WD-43900', 'b1', 'p6', 'نورهان عادل', '01555667788', [{ kind: 'plt_md', type: 'AB+', bags: 4, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 900, subtotal: 3600, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 3600, 'done', 120 * DAY, 'direct'),
    mkBk('WD-43400', 'b1', 'p8', 'هدير محمد', '01188990011', [{ kind: 'blood', type: 'A+', bags: 3, tierId: 'any_donor', tierTitle: 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', unitPrice: 1000, subtotal: 3000, donorsRequired: 12, donorScope: 'any' }], 'any_donor', 'رسوم مخفضة + متبرعين (أي فصيلة / عام)', 12, 'أي فصيلة / عام', 3000, 'done', 155 * DAY, 'direct'),
    mkBk('WD-42950', 'b1', 'p7', 'مصطفى سعيد', '01066778899', [{ kind: 'plasma', type: 'B-', bags: 4, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 1500, subtotal: 6000, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 6000, 'done', 200 * DAY, 'direct'),
    // Bank b2 (NBTS)
    mkBk('WD-48102', 'b2', 'p1', 'أحمد محمود', '01000000000', [{ kind: 'blood', type: 'B+', bags: 2, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 800, subtotal: 1600, donorsRequired: 4, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 4, 'نفس الفصيلة', 1600, 'pending', 60 * MIN, 'direct'),
    mkBk('WD-47995', 'b2', 'p9', 'يوسف أشرف', '01233445566', [{ kind: 'plt_sd6', type: 'O-', bags: 2, tierId: 'no_donor', tierTitle: 'دفع كامل بدون متبرعين', unitPrice: 3700, subtotal: 7400, donorsRequired: 0, donorScope: 'none' }], 'no_donor', 'دفع كامل بدون متبرعين', 0, 'بدون متبرعين', 7400, 'done', 2 * DAY, 'request'),
    mkBk('WD-47510', 'b2', 'p4', 'مريم حسن', '01144556677', [{ kind: 'cryo', type: 'A-', bags: 3, tierId: 'same_donor', tierTitle: 'رسوم مخفضة + متبرعين (نفس الفصيلة)', unitPrice: 700, subtotal: 2100, donorsRequired: 3, donorScope: 'same' }], 'same_donor', 'رسوم مخفضة + متبرعين (نفس الفصيلة)', 3, 'نفس الفصيلة', 2100, 'done', 10 * DAY, 'direct')
  ];

  var SEED_REQUESTS = [
    { id: 'REQ-30418', createdAt: now - 7 * MIN, status: 'open', patientId: null, patient: 'منى السيد', phone: '01098765432', hospital: 'مستشفى الحسين الجامعي — الرعاية المركزة',
      gov: 'القاهرة', loc: { lat: 30.0480, lng: 31.2620, label: 'الحسين، القاهرة', source: 'gps' }, urgency: 'urgent',
      items: [{ kind: 'blood', type: 'A+', bags: 2 }], docs: null, offers: [], declinedBy: [], notifiedBankIds: [] }
  ];

  /* ---------- storage helpers ---------- */
  function read(key, fallback) {
    try { var v = localStorage.getItem(key); return v ? JSON.parse(v) : fallback; }
    catch (e) { return fallback; }
  }
  function write(key, val) { localStorage.setItem(key, JSON.stringify(val)); }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }

  /* ---------- banks ---------- */
  function getBanks() {
    var banks = read(STORE_KEY, null);
    var needsWrite = false;
    if (!banks) { banks = clone(SEED); needsWrite = true; }
    banks.forEach(function (b) { if ((b.schema || 1) < SCHEMA || !b.coverage) needsWrite = true; normalizeBank(b); });
    if (needsWrite) write(STORE_KEY, banks);
    return banks;
  }
  function saveBanks(banks) { write(STORE_KEY, banks); }
  function getBank(id) { return getBanks().filter(function (b) { return b.id === id; })[0] || null; }

  function updateBank(id, mutator) {
    var banks = getBanks(), bank = null;
    banks.forEach(function (b) { if (b.id === id) { mutator(b); b.updatedAt = Date.now(); bank = b; } });
    saveBanks(banks);
    return bank;
  }

  /** Add (or subtract) bags. Returns the new quantity (never below 0). */
  function updateStock(id, kind, type, delta) {
    var val = 0;
    updateBank(id, function (b) {
      if (!b.stock[kind]) b.stock[kind] = {};
      val = Math.max(0, (parseInt(b.stock[kind][type], 10) || 0) + delta);
      b.stock[kind][type] = val;
    });
    return val;
  }

  /** Set exact stock quantity (never below 0). */
  function setStock(id, kind, type, qty) {
    var val = Math.max(0, parseInt(qty, 10) || 0);
    updateBank(id, function (b) {
      if (!b.stock[kind]) b.stock[kind] = {};
      b.stock[kind][type] = val;
    });
    return val;
  }

  function totals(bank, kind) {
    return TYPES.reduce(function (sum, t) { return sum + stockOf(bank, kind, t); }, 0);
  }
  function totalsAll(bank) {
    return KIND_IDS.reduce(function (sum, k) { return sum + totals(bank, k); }, 0);
  }

  /* ---------- service coverage ---------- */
  function coverageLabel(bank) {
    var c = (bank && bank.coverage) || defaultCoverage(bank || {});
    if (c.mode === 'radius') return 'نطاق ' + c.radiusKm + ' كم حول البنك';
    return 'يخدم: ' + (c.govs || []).join('، ');
  }

  function govCenter(gov) {
    var g = govInfo(gov);
    return g ? { lat: g.lat, lng: g.lng, label: 'مركز ' + govLabel(gov), source: 'gov' } : clone(DEFAULT_LOCATION);
  }

  function requestLoc(req) {
    if (req && req.loc && typeof req.loc.lat === 'number') return req.loc;
    return govCenter(req && req.gov);
  }

  /** Does the bank's service area (governorates list OR radius in km) cover this request? */
  function bankCovers(bank, req) {
    var c = (bank && bank.coverage) || defaultCoverage(bank);
    if (c.mode === 'radius') return distanceKm(bank, requestLoc(req)) <= (c.radiusKm || 50);
    return (c.govs || [bank.gov]).indexOf(req.gov) !== -1;
  }

  function bankHasStockFor(bank, items) {
    return (items || []).every(function (it) { return stockOf(bank, it.kind, it.type) >= (it.bags || 1); });
  }

  function eligibleBanks(req) {
    return getBanks().filter(function (b) { return bankCovers(b, req) && bankHasStockFor(b, req.items); });
  }

  /* ---------- documents store (de-duplicated by content hash) ---------- */
  function hashStr(str) {
    var h = 0x811c9dc5;
    for (var i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 16777619) >>> 0;
    }
    return h.toString(16);
  }
  function getDocs() { return read(DOCS_KEY, {}); }
  /**
   * Store an image once; identical content returns the same id instead of
   * storing a new copy (saves storage / upload bandwidth). Returns id or null.
   */
  function saveDoc(dataUrl, name) {
    if (!dataUrl) return null;
    var id = 'doc_' + hashStr(dataUrl) + '_' + dataUrl.length.toString(36);
    var docs = getDocs();
    var existed = !!docs[id];
    if (existed) {
      docs[id].uses = (docs[id].uses || 1) + 1;
    } else {
      docs[id] = { name: name || 'document.jpg', dataUrl: dataUrl, at: Date.now(), uses: 1 };
    }
    try { write(DOCS_KEY, docs); } catch (e) { return existed ? id : null; }
    return id;
  }
  function getDoc(id) { if (!id) return null; return getDocs()[id] || null; }
  function docExists(dataUrl) { return !!getDocs()['doc_' + hashStr(dataUrl) + '_' + dataUrl.length.toString(36)]; }
  function docUrl(id) { var d = getDoc(id); return d ? d.dataUrl : ''; }

  /** Resolve a booking/request document to an image URL (supports old embedded data URLs). */
  function resolveDoc(holder, key, patientName) {
    var du = holder && (holder.docsUploaded || holder.docs);
    if (du) {
      if (du[key + 'DocId']) { var u = docUrl(du[key + 'DocId']); if (u) return { url: u, name: du[key] || getDoc(du[key + 'DocId']).name }; }
      if (du[key + 'DataUrl']) return { url: du[key + 'DataUrl'], name: du[key] };
    }
    return {
      url: getDemoDocImage(key === 'letter' ? 'letter' : 'id', patientName),
      name: key === 'letter' ? 'جواب المستشفى (نموذج تجريبي)' : 'البطاقة الشخصية (نموذج تجريبي)'
    };
  }

  /* ---------- notifications ---------- */
  function getAllNotifs() { return read(NOTIF_KEY, []); }
  function addNotif(to, n) {
    var list = getAllNotifs();
    var item = $extend({ id: 'n' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6), to: to, at: Date.now(), read: false }, n);
    list.unshift(item);
    write(NOTIF_KEY, list.slice(0, 300));
    return item;
  }
  function getNotifs(to) { return getAllNotifs().filter(function (n) { return n.to === to; }); }
  function unreadCount(to) { return getNotifs(to).filter(function (n) { return !n.read; }).length; }
  function markNotifsRead(to) {
    var list = getAllNotifs(), changed = false;
    list.forEach(function (n) { if (n.to === to && !n.read) { n.read = true; changed = true; } });
    if (changed) write(NOTIF_KEY, list);
  }
  function markNotifRead(id) {
    var list = getAllNotifs(), found = null;
    list.forEach(function (n) { if (n.id === id) { n.read = true; found = n; } });
    if (found) write(NOTIF_KEY, list);
    return found;
  }

  /* ---------- contact us messages (client & blood banks) ---------- */
  var CONTACT_KEY = 'waslet_dam_contact_messages_v1';
  function getContactMessages(bankId) {
    var list = read(CONTACT_KEY, []);
    if (bankId) list = list.filter(function (m) { return m.bankId === bankId; });
    return list.sort(function (a, b) { return b.createdAt - a.createdAt; });
  }
  function addContactMessage(data) {
    var list = read(CONTACT_KEY, []);
    var msg = $extend({
      id: 'MSG-' + Math.floor(10000 + Math.random() * 89999),
      createdAt: Date.now(),
      status: 'received'
    }, data);
    list.unshift(msg);
    write(CONTACT_KEY, list.slice(0, 200));
    if (msg.bankId) {
      addNotif('bank:' + msg.bankId, {
        type: 'contact_ack',
        title: 'تم استلام رسالة الدعم ' + msg.id,
        msg: 'الموضوع: ' + (msg.subject || 'استفسار') + ' — سيقوم فريقنا بالرد خلال 24 ساعة.'
      });
    }
    return msg;
  }

  /* ---------- 24-hour blind mutual rating system ---------- */
  var RATING_WINDOW_MS = 24 * 60 * 60 * 1000;

  function ensureDemoRatings(list) {
    var now = Date.now(), changed = false;
    var doneList = list.filter(function (b) { return b.status === 'done'; });
    doneList.forEach(function (b, idx) {
      if (!b.completedAt) {
        if (idx === 0) {
          // Recent completed booking (< 24h) to test blind rating window immediately!
          b.completedAt = now - (2 * 60 * 60 * 1000);
        } else {
          b.completedAt = (b.createdAt || (now - 3 * 86400000)) + (45 * 60 * 1000);
        }
        changed = true;
      }
      if (!b.ratings) { b.ratings = {}; changed = true; }
      // Seed mutual revealed ratings on older completed bookings (> 24h)
      if (now - b.completedAt >= RATING_WINDOW_MS && idx >= 1 && idx <= 4 && !b.ratings.patientToBank && !b.ratings.bankToPatient) {
        var bScore = idx % 2 === 0 ? 5 : 4;
        var pScore = idx % 3 === 0 ? 4 : 5;
        b.ratings.patientToBank = {
          score: bScore,
          comment: idx % 2 === 0 ? 'خدمة سريعة وتعامل محترم جداً في بنك الدم.' : 'تجهيز الطلب كان في الموعد المحدد.',
          at: b.completedAt + (2 * 60 * 60 * 1000)
        };
        b.ratings.bankToPatient = {
          score: pScore,
          comment: idx % 3 === 0 ? 'حضر في الموعد مع كامل المستندات.' : 'التزام ممتاز واحترام لمواعيد الاستلام.',
          at: b.completedAt + (3 * 60 * 60 * 1000)
        };
        changed = true;
      }
    });
    return changed;
  }

  function formatTimeLeft(ms) {
    ms = Math.max(0, ms || 0);
    var totalMin = Math.ceil(ms / 60000);
    var hrs = Math.floor(totalMin / 60);
    var mins = totalMin % 60;
    if (hrs > 0 && mins > 0) return hrs + ' ساعة و ' + mins + ' دقيقة';
    if (hrs > 0) return hrs + ' ساعة';
    return mins + ' دقيقة';
  }

  /**
   * Returns blind-window-safe rating state for viewerRole ('bank' | 'patient').
   * otherRating is ALWAYS null until 24h have elapsed since completedAt!
   */
  function getRatingInfo(booking, viewerRole) {
    if (!booking || booking.status !== 'done') {
      return { available: false, isRevealed: false, canRate: false, timeLeftMs: 0, myRating: null, otherRating: null };
    }
    var completedAt = booking.completedAt || booking.createdAt || Date.now();
    var elapsed = Date.now() - completedAt;
    var isRevealed = elapsed >= RATING_WINDOW_MS;
    var timeLeftMs = Math.max(0, RATING_WINDOW_MS - elapsed);
    var ratings = booking.ratings || {};
    var myKey = viewerRole === 'bank' ? 'bankToPatient' : 'patientToBank';
    var otherKey = viewerRole === 'bank' ? 'patientToBank' : 'bankToPatient';

    var myRating = ratings[myKey] || null;
    var otherRating = isRevealed ? (ratings[otherKey] || null) : null;
    return {
      available: true,
      completedAt: completedAt,
      isRevealed: isRevealed,
      canRate: !isRevealed && !myRating,
      timeLeftMs: timeLeftMs,
      myRating: myRating,
      otherRating: otherRating
    };
  }

  function submitRating(code, role, score, comment) {
    score = parseInt(score, 10);
    if (!score || score < 1 || score > 5) return { error: 'برجاء اختيار تقييم من 1 إلى 5 نجوم' };
    var list = getBookings();
    var target = null;
    list.forEach(function (b) { if (b.code === code) target = b; });
    if (!target) return { error: 'الطلب غير موجود' };
    if (target.status !== 'done') return { error: 'التقييم متاح بعد إتمام التسليم فقط' };

    var completedAt = target.completedAt || target.createdAt || Date.now();
    if (Date.now() - completedAt >= RATING_WINDOW_MS) {
      return { error: 'انتهت مهلة التقييم (24 ساعة بعد إتمام الطلب)' };
    }

    if (!target.ratings) target.ratings = {};
    var key = role === 'bank' ? 'bankToPatient' : 'patientToBank';
    if (target.ratings[key]) return { error: 'تم تسجيل تقييمك مسبقاً لهذا الطلب' };

    target.ratings[key] = {
      score: score,
      comment: String(comment || '').trim().slice(0, 300),
      at: Date.now()
    };
    write(BOOK_KEY, list);
    return { ok: true, booking: target };
  }

  function avgRatingForBank(bankId) {
    var list = getBookings(bankId);
    var sum = 0, count = 0;
    list.forEach(function (b) {
      var info = getRatingInfo(b, 'patient');
      if (info.isRevealed && b.ratings && b.ratings.patientToBank) {
        sum += b.ratings.patientToBank.score;
        count++;
      }
    });
    return { avg: count ? Math.round((sum / count) * 10) / 10 : 0, count: count };
  }

  function avgRatingForPatient(patientId) {
    var list = getBookings().filter(function (b) { return b.patientId === patientId; });
    var sum = 0, count = 0;
    list.forEach(function (b) {
      var info = getRatingInfo(b, 'bank');
      if (info.isRevealed && b.ratings && b.ratings.bankToPatient) {
        sum += b.ratings.bankToPatient.score;
        count++;
      }
    });
    return { avg: count ? Math.round((sum / count) * 10) / 10 : 0, count: count };
  }

  function $extend(target) {
    for (var i = 1; i < arguments.length; i++) {
      var src = arguments[i];
      if (!src) continue;
      for (var k in src) if (Object.prototype.hasOwnProperty.call(src, k)) target[k] = src[k];
    }
    return target;
  }

  /* ---------- bookings ---------- */
  function getBookings(bankId) {
    var list = read(BOOK_KEY, null);
    if (!list) {
      list = clone(SEED_BOOKINGS);
      ensureDemoRatings(list);
      write(BOOK_KEY, list);
    } else if (list.length === 3 && list.every(function (b) { return ['WD-48217', 'WD-48190', 'WD-48102'].indexOf(b.code) !== -1; })) {
      // Seamless upgrade from legacy 3-row demo seed so charts & reports have rich data
      list = clone(SEED_BOOKINGS);
      ensureDemoRatings(list);
      write(BOOK_KEY, list);
    } else if (ensureDemoRatings(list)) {
      write(BOOK_KEY, list);
    }
    if (bankId) list = list.filter(function (b) { return b.bankId === bankId; });
    return list.sort(function (a, b) { return b.createdAt - a.createdAt; });
  }
  function addBooking(booking) {
    var list = getBookings();
    booking.code = 'WD-' + Math.floor(10000 + Math.random() * 89999);
    booking.status = booking.status || 'pending';
    booking.createdAt = Date.now();
    list.unshift(booking);
    write(BOOK_KEY, list);
    if (booking.source !== 'request') {
      addNotif('bank:' + booking.bankId, {
        type: 'new_booking', code: booking.code,
        title: 'حجز مباشر جديد ' + booking.code,
        msg: booking.patient + ' — ' + itemsText(booking.items || [{ kind: booking.kind, type: booking.type, bags: booking.bags }])
      });
    }
    return booking;
  }
  function setBookingStatus(code, status) {
    var list = getBookings(), found = null;
    list.forEach(function (b) {
      if (b.code === code) {
        var wasDone = b.status === 'done';
        b.status = status;
        if (status === 'done' && !wasDone) {
          b.completedAt = Date.now();
          if (!b.ratings) b.ratings = {};
          addNotif('bank:' + b.bankId, {
            type: 'booking_done',
            code: b.code,
            title: 'تم تسليم الطلب ' + b.code + ' — متاح التقييم الآن',
            msg: 'يمكنك تقييم العميل (' + b.patient + ') خلال 24 ساعة. تظهر التقييمات المتبادلة بعد إغلاق المهلة.'
          });
        }
        found = b;
      }
    });
    write(BOOK_KEY, list);
    return found;
  }
  function getBooking(code) { return getBookings().filter(function (b) { return b.code === code; })[0] || null; }
  function getPatientBookings(patient) {
    if (!patient) return [];
    return getBookings().filter(function (b) { return b.patientId === patient.id || (patient.phone && b.phone === patient.phone); });
  }

  /* ---------- broadcast requests (Uber-like) ---------- */
  function genCode(prefix) { return prefix + '-' + Math.floor(10000 + Math.random() * 89999); }

  function getRequests() {
    var list = read(REQ_KEY, null);
    if (!list) { list = clone(SEED_REQUESTS); write(REQ_KEY, list); }
    return list.sort(function (a, b) { return b.createdAt - a.createdAt; });
  }
  function saveRequests(list) { write(REQ_KEY, list); }
  function getRequest(id) { return getRequests().filter(function (r) { return r.id === id; })[0] || null; }
  function updateRequest(id, mutator) {
    var list = getRequests(), found = null;
    list.forEach(function (r) { if (r.id === id) { mutator(r); found = r; } });
    saveRequests(list);
    return found;
  }

  function itemsText(items) {
    return (items || []).map(function (it) { return kindShort(it.kind) + ' ' + it.type + ' ×' + it.bags; }).join('، ');
  }
  function itemsBags(items) { return (items || []).reduce(function (s2, it) { return s2 + (parseInt(it.bags, 10) || 0); }, 0); }

  function getMyRequestIds() { return read(MYREQ_KEY, []); }
  function rememberRequest(id) {
    var ids = getMyRequestIds();
    if (ids.indexOf(id) === -1) { ids.unshift(id); write(MYREQ_KEY, ids.slice(0, 50)); }
  }
  /** Requests of the logged-in patient + requests created on this device. */
  function getMyRequests() {
    var p = currentPatient(), ids = getMyRequestIds();
    return getRequests().filter(function (r) {
      return (p && (r.patientId === p.id || r.phone === p.phone)) || ids.indexOf(r.id) !== -1;
    });
  }

  /**
   * data: { patient, phone, hospital, patientId, gov, loc, items, urgency, docs:{letter, letterDocId, id, idDocId} }
   * Returns { request, eligible: [banks] }
   */
  function createRequest(data) {
    var list = getRequests();
    var req = $extend({ id: genCode('REQ'), createdAt: Date.now(), status: 'open', offers: [], declinedBy: [], urgency: 'normal' }, data);
    var elig = eligibleBanks(req);
    req.notifiedBankIds = elig.map(function (b) { return b.id; });
    list.unshift(req);
    saveRequests(list);
    elig.forEach(function (b) {
      addNotif('bank:' + b.id, {
        type: 'new_request', reqId: req.id,
        title: (req.urgency === 'urgent' ? 'طلب عاجل جديد ' : 'طلب جديد ') + req.id,
        msg: itemsText(req.items) + ' — ' + govLabel(req.gov)
      });
    });
    rememberRequest(req.id);
    return { request: req, eligible: elig };
  }

  function offerOf(req, bankId) {
    return (req.offers || []).filter(function (o) { return o.bankId === bankId; })[0] || null;
  }

  /**
   * State of a request from a bank's point of view:
   * new | offered | selected | not_selected | declined | closed | hidden
   */
  function bankRequestState(req, bank) {
    var my = offerOf(req, bank.id);
    if (my) {
      if (my.status === 'selected') return 'selected';
      if (my.status === 'not_selected') return 'not_selected';
      if (req.status === 'cancelled') return 'closed';
      return 'offered';
    }
    if ((req.declinedBy || []).indexOf(bank.id) !== -1) return 'declined';
    if (req.status !== 'open') return (req.notifiedBankIds || []).indexOf(bank.id) !== -1 ? 'closed' : 'hidden';
    if (bankCovers(bank, req) && bankHasStockFor(bank, req.items)) return 'new';
    return 'hidden';
  }

  function requestsForBank(bank) {
    return getRequests().map(function (r) {
      return { req: r, state: bankRequestState(r, bank), offer: offerOf(r, bank.id), distKm: distanceKm(bank, requestLoc(r)) };
    }).filter(function (x) { return x.state !== 'hidden'; });
  }

  /** opts: { itemTierIds?: { [idx]: string[] }, tierIds?: string[], note, etaMin } */
  function sendOffer(reqId, bankId, opts) {
    opts = opts || {};
    var bank = getBank(bankId), req = getRequest(reqId);
    if (!bank || !req) return { error: 'الطلب غير موجود' };
    if (req.status !== 'open') return { error: 'تم إغلاق هذا الطلب بالفعل' };
    if (!bankHasStockFor(bank, req.items)) return { error: 'الرصيد الحالي لا يكفي لتلبية هذا الطلب' };

    var itemOffers = (req.items || []).map(function (it, idx) {
      var info = getRulesForProduct(bank, it.kind, it.type);
      var filterIds = (opts.itemTierIds && opts.itemTierIds[idx]) ? opts.itemTierIds[idx] : opts.tierIds;
      var allowed = info.tiers.filter(function (t) {
        return !filterIds || !filterIds.length || filterIds.indexOf(t.id) !== -1;
      });
      if (!allowed.length) allowed = info.tiers;
      return {
        kind: it.kind,
        type: it.type,
        bags: it.bags,
        tiers: clone(allowed),
        presetName: info.presetName,
        termText: info.termText
      };
    });

    var legacyTiers = itemOffers[0] ? clone(itemOffers[0].tiers) : getBankTiers(bank, 'blood');
    var legacyTerms = itemOffers.map(function (io) {
      return { kind: io.kind, type: io.type, presetName: io.presetName, termText: io.termText };
    });

    var offer = {
      bankId: bank.id, at: Date.now(), status: 'pending',
      note: opts.note || '', etaMin: opts.etaMin || 0,
      itemOffers: itemOffers,
      tiers: legacyTiers, itemTerms: legacyTerms, termsText: bank.termsText || '',
      distKm: distanceKm(bank, requestLoc(req))
    };
    var updated = updateRequest(reqId, function (r) {
      r.offers = (r.offers || []).filter(function (o) { return o.bankId !== bank.id; });
      r.offers.push(offer);
      r.declinedBy = (r.declinedBy || []).filter(function (id) { return id !== bank.id; });
    });
    addNotif('req:' + reqId, { type: 'offer', bankId: bank.id, title: 'وافق بنك دم على طلبك', msg: bank.name + ' وافق على طلبك ' + reqId + ' — راجع الشروط واختر البنك المناسب' });
    return { ok: true, request: updated, offer: offer };
  }

  function withdrawOffer(reqId, bankId) {
    var bank = getBank(bankId);
    var updated = updateRequest(reqId, function (r) {
      r.offers = (r.offers || []).filter(function (o) { return !(o.bankId === bankId && o.status === 'pending'); });
    });
    if (bank) addNotif('req:' + reqId, { type: 'offer_withdrawn', bankId: bankId, title: 'تم سحب عرض', msg: bank.name + ' سحب موافقته على الطلب ' + reqId });
    return updated;
  }

  function declineRequest(reqId, bankId) {
    return updateRequest(reqId, function (r) {
      r.declinedBy = r.declinedBy || [];
      if (r.declinedBy.indexOf(bankId) === -1) r.declinedBy.push(bankId);
    });
  }

  /**
   * Patient picks one accepting bank + tier selection.
   * selection: either { [idx]: tierId } map for mixed orders, OR legacy single tierId string.
   */
  function selectOffer(reqId, bankId, selection) {
    var req = getRequest(reqId);
    if (!req) return { error: 'الطلب غير موجود' };
    if (req.status !== 'open') return { error: 'هذا الطلب لم يعد مفتوحاً' };
    var offer = offerOf(req, bankId);
    if (!offer || offer.status !== 'pending') return { error: 'هذا العرض لم يعد متاحاً' };
    var bank = getBank(bankId);
    if (!bank) return { error: 'بنك الدم غير موجود' };
    if (!bankHasStockFor(bank, req.items)) return { error: 'عذراً، تغيّر رصيد هذا البنك ولم تعد الكمية متوفرة' };

    var isMap = selection && typeof selection === 'object';
    var resolvedItems = (req.items || []).map(function (it, idx) {
      var io = (offer.itemOffers && offer.itemOffers[idx]) || { tiers: offer.tiers || [], termText: offer.termsText || '' };
      var chosenId = isMap ? selection[idx] : selection;
      var tier = (io.tiers || []).filter(function (t) { return t.id === chosenId; })[0] || (io.tiers || [])[0] || getBankTiers(bank, it.kind)[0];
      var bags = Math.max(1, parseInt(it.bags, 10) || 1);
      var unitPrice = tier ? (tier.pricePerBag || 0) : 0;
      var donorsPerBag = tier ? (tier.donorsPerBag || 0) : 0;
      return {
        kind: it.kind,
        type: it.type,
        bags: bags,
        tierId: tier ? tier.id : '',
        tierTitle: tier ? tier.title : '',
        unitPrice: unitPrice,
        subtotal: unitPrice * bags,
        donorsRequired: donorsPerBag * bags,
        donorScope: tier ? tier.donorScope : 'none',
        donorDesc: tier ? tier.donorDesc : 'بدون متبرعين',
        termText: io.termText || ''
      };
    });

    var totalBags = itemsBags(resolvedItems);
    var totalPrice = resolvedItems.reduce(function (s2, it) { return s2 + it.subtotal; }, 0);
    var totalDonors = resolvedItems.reduce(function (s2, it) { return s2 + it.donorsRequired; }, 0);
    var donorGroups = groupDonorsFromItems(resolvedItems);
    var donorSummary = formatDonorGroups(donorGroups);
    var distinctTitles = [];
    resolvedItems.forEach(function (it) { if (it.tierTitle && distinctTitles.indexOf(it.tierTitle) === -1) distinctTitles.push(it.tierTitle); });

    resolvedItems.forEach(function (it) { updateStock(bank.id, it.kind, it.type, -it.bags); });

    var d = req.docs || {};
    var booking = addBooking({
      bankId: bank.id,
      patient: req.patient, phone: req.phone, hospital: req.hospital || '', patientId: req.patientId || null,
      items: resolvedItems, kind: resolvedItems[0].kind, type: resolvedItems[0].type, bags: totalBags,
      option: resolvedItems.length === 1 ? resolvedItems[0].tierId : 'mixed',
      tierTitle: distinctTitles.length === 1 ? distinctTitles[0] : 'خيارات مخصصة لكل مشتق',
      donorsRequired: totalDonors,
      donorScope: donorSummary,
      donorGroups: donorGroups,
      total: totalPrice,
      docsUploaded: { letter: d.letter || '', letterDocId: d.letterDocId || null, id: d.id || '', idDocId: d.idDocId || null },
      source: 'request', requestId: req.id, status: 'accepted'
    });

    var updated = updateRequest(reqId, function (r) {
      r.status = 'matched';
      r.selected = { bankId: bank.id, tierId: resolvedItems[0].tierId, tierMap: isMap ? clone(selection) : null, bookingCode: booking.code, at: Date.now() };
      (r.offers || []).forEach(function (o) { o.status = o.bankId === bank.id ? 'selected' : (o.status === 'pending' ? 'not_selected' : o.status); });
    });

    addNotif('bank:' + bank.id, {
      type: 'selected', reqId: req.id, code: booking.code,
      title: 'تم قبول عرضكم ✔ — ' + booking.code,
      msg: 'اختار المريض ' + req.patient + ' بنككم للطلب ' + req.id + ' — أصبح الحجز في الطلبات الحالية'
    });
    (updated.offers || []).forEach(function (o) {
      if (o.status === 'not_selected') {
        addNotif('bank:' + o.bankId, { type: 'not_selected', reqId: req.id, title: 'تم إغلاق الطلب ' + req.id, msg: 'اختار المريض بنك دم آخر لهذا الطلب. شكراً لاستجابتكم.' });
      }
    });
    return { ok: true, booking: booking, request: updated };
  }

  function cancelRequest(reqId) {
    var updated = updateRequest(reqId, function (r) { if (r.status === 'open') r.status = 'cancelled'; });
    if (updated) {
      (updated.offers || []).forEach(function (o) {
        addNotif('bank:' + o.bankId, { type: 'cancelled', reqId: reqId, title: 'تم إلغاء الطلب ' + reqId, msg: 'قام المريض بإلغاء الطلب.' });
      });
    }
    return updated;
  }

  function pendingOffersCount(req) {
    return (req.offers || []).filter(function (o) { return o.status === 'pending'; }).length;
  }

  /* ---------- patients (optional accounts — demo only, not secure) ---------- */
  function normPhone(p) { return String(p || '').replace(/\D/g, ''); }
  function getPatients() {
    var list = read(PATIENTS_KEY, null);
    if (!list) {
      list = clone(SEED_PATIENTS);
      write(PATIENTS_KEY, list);
    } else if (list.length === 1 && list[0].id === 'p1') {
      list = clone(SEED_PATIENTS);
      write(PATIENTS_KEY, list);
    }
    return list;
  }
  function savePatients(list) { write(PATIENTS_KEY, list); }
  function getPatient(id) { return getPatients().filter(function (p) { return p.id === id; })[0] || null; }

  /** data: { name, phone, password, ...profile }. Returns { ok, patient } or { error } */
  function registerPatient(data) {
    var phone = normPhone(data.phone);
    if (!/^01[0125][0-9]{8}$/.test(phone)) return { error: 'رقم الموبايل غير صحيح' };
    if (!data.password || String(data.password).length < 6) return { error: 'كلمة المرور يجب ألا تقل عن 6 أحرف' };
    var list = getPatients();
    if (list.some(function (p) { return p.phone === phone; })) return { error: 'هذا الرقم مسجل بالفعل — سجّل الدخول' };
    var p = $extend({
      id: 'p' + Date.now().toString(36), nationalId: '', bloodType: '', gov: '', address: '', hospital: '',
      chronic: [], chronicOther: '', needs: [], idDoc: null, reportDoc: null, createdAt: Date.now()
    }, data, { phone: phone });
    list.push(p);
    savePatients(list);
    localStorage.setItem(PATIENT_SESSION_KEY, p.id);
    return { ok: true, patient: p };
  }
  function loginPatient(phone, password) {
    var ph = normPhone(phone);
    var p = getPatients().filter(function (x) { return x.phone === ph && x.password === password; })[0];
    if (!p) return null;
    localStorage.setItem(PATIENT_SESSION_KEY, p.id);
    return p;
  }
  function logoutPatient() { localStorage.removeItem(PATIENT_SESSION_KEY); }
  function currentPatient() { var id = localStorage.getItem(PATIENT_SESSION_KEY); return id ? getPatient(id) : null; }
  function updatePatient(id, mutator) {
    var list = getPatients(), found = null;
    list.forEach(function (p) { if (p.id === id) { mutator(p); found = p; } });
    savePatients(list);
    return found;
  }
  /** Saves an image to the docs store and links it to the patient profile (key: 'idDoc' | 'reportDoc'). */
  function setPatientDoc(id, key, doc) {
    var docId = doc ? (doc.docId || saveDoc(doc.dataUrl, doc.name)) : null;
    if (doc && !docId) return null;
    updatePatient(id, function (p) { p[key] = doc ? { docId: docId, name: doc.name, at: Date.now() } : null; });
    return docId;
  }

  /* ---------- auth (bank — demo only) ---------- */
  function login(identifier, password) {
    var q = String(identifier).trim().toLowerCase();
    var bank = getBanks().filter(function (b) {
      return b.username.toLowerCase() === q || (b.email && b.email.toLowerCase() === q);
    })[0];
    if (bank && password === '123456') { sessionStorage.setItem(SESSION_KEY, bank.id); return bank; }
    return null;
  }
  function logout() { sessionStorage.removeItem(SESSION_KEY); }
  function currentBank() { var id = sessionStorage.getItem(SESSION_KEY); return id ? getBank(id) : null; }

  function reset() {
    [STORE_KEY, BOOK_KEY, REQ_KEY, NOTIF_KEY, DOCS_KEY, MYREQ_KEY].forEach(function (k) { localStorage.removeItem(k); });
  }

  /* ---------- utils ---------- */
  function distanceKm(a, b) {
    var R = 6371, toRad = Math.PI / 180;
    var dLat = (b.lat - a.lat) * toRad, dLng = (b.lng - a.lng) * toRad;
    var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(a.lat * toRad) * Math.cos(b.lat * toRad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
  }
  function formatDistance(km) { return km < 1 ? Math.round(km * 1000) + ' م' : km.toFixed(km < 10 ? 1 : 0) + ' كم'; }

  function timeAgo(ts) {
    var m = Math.round((Date.now() - ts) / MIN);
    if (m < 1) return 'الآن';
    if (m < 60) return 'منذ ' + m + ' دقيقة';
    var h = Math.round(m / 60);
    if (h === 1) return 'منذ ساعة';
    if (h === 2) return 'منذ ساعتين';
    if (h < 11) return 'منذ ' + h + ' ساعات';
    if (h < 24) return 'منذ ' + h + ' ساعة';
    return 'منذ ' + Math.round(h / 24) + ' يوم';
  }

  function level(n) {
    if (n <= 0) return { key: 'none', bar: 'lvl-low', txt: 'txt-low', label: 'غير متوفر' };
    if (n <= 3) return { key: 'low', bar: 'lvl-low', txt: 'txt-low', label: 'كمية محدودة' };
    if (n <= 8) return { key: 'mid', bar: 'lvl-mid', txt: 'txt-mid', label: 'متوسط' };
    return { key: 'high', bar: 'lvl-high', txt: 'txt-high', label: 'متوفر بكثرة' };
  }

  function esc(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* ---------- Bank Analytics & Reports Engine ---------- */
  function resolveDateRange(range, fromStr, toStr) {
    var nowDt = new Date();
    var end = nowDt.getTime();
    var start = 0;
    if (range === 'day') {
      start = new Date(nowDt.getFullYear(), nowDt.getMonth(), nowDt.getDate(), 0, 0, 0, 0).getTime();
    } else if (range === 'week') {
      start = end - 7 * DAY;
    } else if (range === 'month') {
      start = end - 30 * DAY;
    } else if (range === 'year') {
      start = end - 365 * DAY;
    } else if (range === 'custom') {
      if (fromStr) {
        var fp = fromStr.split('-');
        start = new Date(+fp[0], +fp[1] - 1, +fp[2], 0, 0, 0, 0).getTime();
      }
      if (toStr) {
        var tp = toStr.split('-');
        end = new Date(+tp[0], +tp[1] - 1, +tp[2], 23, 59, 59, 999).getTime();
      }
    }
    return { start: start, end: end };
  }

  /**
   * Compute full bank analytics for Overview & Detailed Reports.
   * opts: { range: 'day'|'week'|'month'|'year'|'all'|'custom', from, to, kind, type, status, source, customerType }
   */
  function getBankAnalytics(bankId, opts) {
    opts = opts || {};
    var bank = getBank(bankId);
    var bounds = resolveDateRange(opts.range || 'month', opts.from, opts.to);
    var patients = getPatients();
    var pById = {}, pByPhone = {};
    patients.forEach(function (p) {
      pById[p.id] = p;
      if (p.phone) pByPhone[normPhone(p.phone)] = p;
    });

    function findRegisteredPatient(b) {
      if (b.patientId && pById[b.patientId]) return pById[b.patientId];
      var ph = normPhone(b.phone);
      return ph && pByPhone[ph] ? pByPhone[ph] : null;
    }

    var allBookings = getBookings(bankId);
    var filtered = allBookings.filter(function (b) {
      if (bounds.start && b.createdAt < bounds.start) return false;
      if (bounds.end && b.createdAt > bounds.end) return false;
      if (opts.status && opts.status !== 'all' && b.status !== opts.status) return false;
      if (opts.source && opts.source !== 'all') {
        var src = b.source === 'request' ? 'request' : 'direct';
        if (src !== opts.source) return false;
      }
      var regP = findRegisteredPatient(b);
      if (opts.customerType === 'registered' && !regP) return false;
      if (opts.customerType === 'guest' && regP) return false;

      var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
      if (opts.kind && opts.kind !== 'all' && !items.some(function (it) { return it.kind === opts.kind; })) return false;
      if (opts.type && opts.type !== 'all' && !items.some(function (it) { return it.type === opts.type; })) return false;
      return true;
    });

    // Financials & KPIs
    var collectedRevenue = 0, expectedRevenue = 0, cancelledRevenue = 0;
    var revenueNoDonor = 0, revenueWithDonor = 0;
    var totalBags = 0, deliveredBags = 0, totalDonors = 0;
    var statusCounts = { done: 0, accepted: 0, pending: 0, cancelled: 0 };
    var byKind = {}, byType = {};
    KIND_IDS.forEach(function (k) { byKind[k] = { kind: k, bags: 0, orders: 0, revenue: 0, stock: bank ? totals(bank, k) : 0 }; });
    TYPES.forEach(function (t) { byType[t] = { type: t, bags: 0, orders: 0, revenue: 0 }; });

    var regMap = {};

    filtered.forEach(function (b) {
      var st = b.status || 'pending';
      statusCounts[st] = (statusCounts[st] || 0) + 1;
      var amt = parseInt(b.total, 10) || 0;
      var bags = parseInt(b.bags, 10) || 0;
      var donors = parseInt(b.donorsRequired, 10) || 0;

      if (st === 'done') {
        collectedRevenue += amt;
        deliveredBags += bags;
      } else if (st === 'accepted' || st === 'pending') {
        expectedRevenue += amt;
      } else if (st === 'cancelled') {
        cancelledRevenue += amt;
      }

      if (st !== 'cancelled') {
        totalBags += bags;
        totalDonors += donors;
        if (donors > 0) revenueWithDonor += amt;
        else revenueNoDonor += amt;
      }

      var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: bags, subtotal: amt }];
      var seenK = {}, seenT = {};
      items.forEach(function (it) {
        if (opts.kind && opts.kind !== 'all' && it.kind !== opts.kind) return;
        if (opts.type && opts.type !== 'all' && it.type !== opts.type) return;
        var itBags = parseInt(it.bags, 10) || 0;
        var itSub = it.subtotal != null ? (parseInt(it.subtotal, 10) || 0) : Math.round(amt * (itBags / Math.max(1, bags)));
        if (st !== 'cancelled') {
          if (byKind[it.kind]) {
            byKind[it.kind].bags += itBags;
            byKind[it.kind].revenue += itSub;
            if (!seenK[it.kind]) { byKind[it.kind].orders++; seenK[it.kind] = true; }
          }
          if (byType[it.type]) {
            byType[it.type].bags += itBags;
            byType[it.type].revenue += itSub;
            if (!seenT[it.type]) { byType[it.type].orders++; seenT[it.type] = true; }
          }
        }
      });

      // Registered patient aggregation (exclude cancelled from volume)
      var regP = findRegisteredPatient(b);
      if (regP && st !== 'cancelled') {
        if (!regMap[regP.id]) {
          regMap[regP.id] = {
            patient: regP,
            orders: 0,
            bags: 0,
            totalSpent: 0,
            donors: 0,
            lastAt: 0,
            kinds: {}
          };
        }
        var rec = regMap[regP.id];
        rec.orders += 1;
        rec.bags += bags;
        rec.totalSpent += amt;
        rec.donors += donors;
        if (b.createdAt > rec.lastAt) rec.lastAt = b.createdAt;
        items.forEach(function (it) { rec.kinds[it.kind] = (rec.kinds[it.kind] || 0) + (parseInt(it.bags, 10) || 0); });
      }
    });

    var registeredRanked = Object.keys(regMap).map(function (id) { return regMap[id]; }).sort(function (a, b) {
      return b.bags - a.bags || b.orders - a.orders || b.totalSpent - a.totalSpent;
    });

    // Time-series buckets
    var bucketMode = 'day';
    var spanDays = bounds.start ? Math.max(1, (bounds.end - bounds.start) / DAY) : 365;
    if (opts.range === 'day' || spanDays <= 1.5) bucketMode = 'hour';
    else if (opts.range === 'year' || opts.range === 'all' || spanDays > 65) bucketMode = 'month';

    var bucketMap = {}, bucketOrder = [];
    function pad2(n) { return n < 10 ? '0' + n : String(n); }
    var MONTHS_AR = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    function bucketKeyAndLabel(ts) {
      var d = new Date(ts);
      if (bucketMode === 'hour') {
        var h = d.getHours();
        var k = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + ' ' + pad2(h);
        return { key: k, label: pad2(h) + ':00' };
      }
      if (bucketMode === 'month') {
        var km = d.getFullYear() + '-' + pad2(d.getMonth() + 1);
        return { key: km, label: MONTHS_AR[d.getMonth()] + ' ' + d.getFullYear() };
      }
      var kd = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
      return { key: kd, label: d.getDate() + ' ' + MONTHS_AR[d.getMonth()] };
    }

    filtered.slice().sort(function (a, b) { return a.createdAt - b.createdAt; }).forEach(function (b) {
      if (b.status === 'cancelled') return;
      var bk = bucketKeyAndLabel(b.createdAt);
      if (!bucketMap[bk.key]) {
        bucketMap[bk.key] = { key: bk.key, label: bk.label, revenue: 0, orders: 0, bags: 0 };
        bucketOrder.push(bk.key);
      }
      bucketMap[bk.key].revenue += (parseInt(b.total, 10) || 0);
      bucketMap[bk.key].orders += 1;
      bucketMap[bk.key].bags += (parseInt(b.bags, 10) || 0);
    });

    var activeOrders = filtered.length - (statusCounts.cancelled || 0);
    return {
      range: opts.range || 'month',
      bounds: bounds,
      bookings: filtered,
      kpis: {
        totalOrders: filtered.length,
        activeOrders: activeOrders,
        doneOrders: statusCounts.done || 0,
        pendingOrders: (statusCounts.pending || 0) + (statusCounts.accepted || 0),
        cancelledOrders: statusCounts.cancelled || 0,
        completionRate: filtered.length ? Math.round(((statusCounts.done || 0) / filtered.length) * 100) : 0,
        totalBags: totalBags,
        deliveredBags: deliveredBags,
        totalDonors: totalDonors,
        registeredPatientsCount: registeredRanked.length,
        avgOrderValue: activeOrders ? Math.round((collectedRevenue + expectedRevenue) / activeOrders) : 0
      },
      financials: {
        collected: collectedRevenue,
        expected: expectedRevenue,
        cancelled: cancelledRevenue,
        totalActive: collectedRevenue + expectedRevenue,
        noDonor: revenueNoDonor,
        withDonor: revenueWithDonor
      },
      statusCounts: statusCounts,
      byKind: KIND_IDS.map(function (k) { return byKind[k]; }),
      byType: TYPES.map(function (t) { return byType[t]; }),
      series: bucketOrder.map(function (k) { return bucketMap[k]; }),
      topRegistered: registeredRanked.slice(0, 10),
      allRegistered: registeredRanked
    };
  }

  function maskPhone(p) { p = String(p || ''); return p.length > 6 ? p.slice(0, 3) + '•••••' + p.slice(-3) : p; }

  window.WD = {
    TYPES: TYPES, GOVS: GOVS, GOV_INFO: GOV_INFO, KIND_LABELS: KIND_LABELS, DEFAULT_LOCATION: DEFAULT_LOCATION,
    PRODUCTS: PRODUCTS, KIND_IDS: KIND_IDS, CHRONIC: CHRONIC,
    STORE_KEY: STORE_KEY, BOOK_KEY: BOOK_KEY, REQ_KEY: REQ_KEY, NOTIF_KEY: NOTIF_KEY, PATIENTS_KEY: PATIENTS_KEY,
    PATIENT_SESSION_KEY: PATIENT_SESSION_KEY, DOCS_KEY: DOCS_KEY,
    // products
    product: product, kindLabel: kindLabel, kindShort: kindShort, isKind: isKind, stockOf: stockOf,
    // banks
    getBanks: getBanks, saveBanks: saveBanks, getBank: getBank, updateBank: updateBank,
    updateStock: updateStock, setStock: setStock, totals: totals, totalsAll: totalsAll,
    getBankTiers: getBankTiers, formatDonorReq: formatDonorReq, formatDonorsCount: formatDonorsCount,
    groupDonorsFromItems: groupDonorsFromItems, formatDonorGroups: formatDonorGroups, summarizeOrder: summarizeOrder,
    getAvailableProducts: getAvailableProducts, getDemoDocImage: getDemoDocImage,
    getRulesForProduct: getRulesForProduct, getEffectiveTiersForItems: getEffectiveTiersForItems,
    defaultTypePricesFor: defaultTypePricesFor,
    // coverage
    govInfo: govInfo, govLabel: govLabel, govCenter: govCenter, coverageLabel: coverageLabel,
    bankCovers: bankCovers, bankHasStockFor: bankHasStockFor, eligibleBanks: eligibleBanks, requestLoc: requestLoc,
    // bookings
    getBookings: getBookings, getBooking: getBooking, addBooking: addBooking, setBookingStatus: setBookingStatus,
    getPatientBookings: getPatientBookings, getBankAnalytics: getBankAnalytics, resolveDateRange: resolveDateRange,
    // requests
    getRequests: getRequests, getRequest: getRequest, updateRequest: updateRequest, createRequest: createRequest,
    getMyRequests: getMyRequests, rememberRequest: rememberRequest, offerOf: offerOf,
    bankRequestState: bankRequestState, requestsForBank: requestsForBank,
    sendOffer: sendOffer, withdrawOffer: withdrawOffer, declineRequest: declineRequest,
    selectOffer: selectOffer, cancelRequest: cancelRequest, pendingOffersCount: pendingOffersCount,
    itemsText: itemsText, itemsBags: itemsBags,
    // notifications
    addNotif: addNotif, getNotifs: getNotifs, unreadCount: unreadCount, markNotifsRead: markNotifsRead, markNotifRead: markNotifRead,
    // contact us
    CONTACT_KEY: CONTACT_KEY, getContactMessages: getContactMessages, addContactMessage: addContactMessage,
    // mutual 24h blind ratings
    RATING_WINDOW_MS: RATING_WINDOW_MS, getRatingInfo: getRatingInfo, submitRating: submitRating,
    avgRatingForBank: avgRatingForBank, avgRatingForPatient: avgRatingForPatient, formatTimeLeft: formatTimeLeft,
    // docs
    saveDoc: saveDoc, getDoc: getDoc, docUrl: docUrl, docExists: docExists, resolveDoc: resolveDoc,
    // patients
    getPatients: getPatients, getPatient: getPatient, registerPatient: registerPatient, loginPatient: loginPatient,
    logoutPatient: logoutPatient, currentPatient: currentPatient, updatePatient: updatePatient,
    setPatientDoc: setPatientDoc, chronicLabel: chronicLabel,
    // bank auth
    login: login, logout: logout, currentBank: currentBank, reset: reset,
    // utils
    distanceKm: distanceKm, formatDistance: formatDistance, timeAgo: timeAgo, level: level, esc: esc, maskPhone: maskPhone
  };
})(window);

/* Shared toast helper (needs jQuery) */
window.wdToast = function (msg, type) {
  type = type || 'success';
  var icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-octagon-fill', info: 'bi-info-circle-fill' };
  var $wrap = $('.wd-toast-wrap');
  if (!$wrap.length) $wrap = $('<div class="wd-toast-wrap"></div>').appendTo('body');
  var $t = $('<div class="wd-toast ' + type + '"><i class="bi ' + icons[type] + '"></i><span></span></div>');
  $t.find('span').text(msg);
  $wrap.append($t);
  setTimeout(function () { $t.fadeOut(300, function () { $t.remove(); }); }, 3800);
};
