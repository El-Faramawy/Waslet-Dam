/* =========================================================
   وصلة دم | Waslet Dam — Mock data layer
   Persists to localStorage so stock changes made in the
   blood-bank dashboard appear instantly on the patient page.
   ========================================================= */
(function (window) {
  'use strict';

  var STORE_KEY = 'waslet_dam_banks_v1';
  var BOOK_KEY = 'waslet_dam_bookings_v1';
  var SESSION_KEY = 'waslet_dam_session';

  var TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

  var GOVS = ['القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الدقهلية', 'الشرقية', 'الغربية',
    'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم',
    'بني سويف', 'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'مطروح',
    'شمال سيناء', 'جنوب سيناء', 'الوادي الجديد'];

  var KIND_LABELS = { hospital: 'مستشفى', bank: 'بنك دم', center: 'مركز نقل دم' };

  var DEFAULT_LOCATION = { lat: 30.0444, lng: 31.2357, label: 'وسط القاهرة (موقع افتراضي)' };

  // Build a stock object from an array ordered like TYPES
  function s(arr) { var o = {}; TYPES.forEach(function (t, i) { o[t] = arr[i]; }); return o; }

  function defaultTiers(noDonorPrice, withDonorPrice, anyDonors, sameDonors) {
    return [
      {
        id: 'no_donor',
        title: 'دفع كامل بدون متبرعين',
        badge: 'الأسرع',
        pricePerBag: noDonorPrice || 5000,
        donorsPerBag: 0,
        donorScope: 'none',
        donorDesc: 'بدون متبرعين'
      },
      {
        id: 'any_donor',
        title: 'رسوم مخفضة + متبرعين (أي فصيلة / عام)',
        badge: 'مرن',
        pricePerBag: withDonorPrice || 1000,
        donorsPerBag: anyDonors || 4,
        donorScope: 'any',
        donorDesc: 'أي فصيلة / عام'
      },
      {
        id: 'same_donor',
        title: 'رسوم مخفضة + متبرعين (نفس الفصيلة)',
        badge: 'الأوفر في المتبرعين',
        pricePerBag: withDonorPrice || 1000,
        donorsPerBag: sameDonors || 2,
        donorScope: 'same',
        donorDesc: 'نفس الفصيلة'
      }
    ];
  }

  function getBankTiers(bank) {
    if (bank && bank.tiers && bank.tiers.length) return bank.tiers;
    return defaultTiers(5000, 1000, 4, 2);
  }

  function formatDonorReq(tier, bags) {
    var mult = bags || 1;
    var n = ((tier && tier.donorsPerBag) || 0) * mult;
    if (!tier || n <= 0 || tier.donorScope === 'none') return 'بدون متبرعين';
    var countTxt = n === 1 ? 'متبرع واحد' : (n === 2 ? '2 متبرعين' : (n <= 10 ? n + ' متبرعين' : n + ' متبرع'));
    var scopeTxt = tier.donorScope === 'same' ? ' من نفس الفصيلة' : (tier.donorScope === 'any' ? ' من أي فصيلة' : '');
    return countTxt + scopeTxt;
  }

  function defaultTypePrices(baseBlood, basePlasma) {
    var b = {}, p = {};
    TYPES.forEach(function (t) {
      var rare = t.indexOf('-') !== -1;
      b[t] = (baseBlood || 350) + (rare ? 100 : 0);
      p[t] = (basePlasma || 450) + (rare ? 100 : 0);
    });
    return { blood: b, plasma: p };
  }

  function defaultTermPresets() {
    return [
      {
        id: 'p_std',
        name: 'شروط الفصائل الشائعة',
        text: 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية للمريض أو المرافق عند الاستلام.'
      },
      {
        id: 'p_rare',
        name: 'شروط الفصائل النادرة (السالبة)',
        text: 'فصيلة نادرة — الأولوية للحالات الطارئة والحرجة، ويفضّل اصطحاب متبرعين من نفس الفصيلة.'
      },
      {
        id: 'p_plasma',
        name: 'شروط البلازما',
        text: 'تُجهّز وحدات البلازما المجمدة فور حضور المرافق، ويُفضّل إحضار حافظة تبريد عند النقل لمستشفى آخر.'
      }
    ];
  }

  function defaultTypeRules(tiers) {
    var allIds = tiers.map(function (t) { return t.id; });
    var b = {}, p = {};
    TYPES.forEach(function (t) {
      var rare = t.indexOf('-') !== -1;
      b[t] = { tierIds: allIds.slice(), presetId: rare ? 'p_rare' : 'p_std', customTerm: '' };
      p[t] = { tierIds: allIds.slice(), presetId: 'p_plasma', customTerm: '' };
    });
    return { blood: b, plasma: p };
  }

  function normalizeBank(b) {
    if (!b.email) b.email = b.username + '@wasletdam.eg';
    if (!b.hospitalName) {
      b.hospitalName = b.name.replace(/^بنك الدم\s*-\s*|^بنك دم\s*/, '');
    }
    if (typeof b.phoneAlt === 'undefined') b.phoneAlt = '';
    if (!b.tiers || !b.tiers.length) b.tiers = defaultTiers(5000, 1000, 4, 2);
    if (!b.typePrices) b.typePrices = defaultTypePrices(b.price && b.price.blood, b.price && b.price.plasma);
    if (!b.termPresets || !b.termPresets.length) b.termPresets = defaultTermPresets();
    if (!b.typeRules) b.typeRules = defaultTypeRules(b.tiers);
    if (typeof b.termsText === 'undefined') {
      b.termsText = 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية للمريض أو المرافق عند الاستلام. صلاحية الحجز 4 ساعات من وقت التأكيد.';
    }
    return b;
  }

  function getRulesForProduct(bank, kind, type) {
    var tiers = getBankTiers(bank);
    var presets = (bank && bank.termPresets) ? bank.termPresets : defaultTermPresets();
    var rule = (bank && bank.typeRules && bank.typeRules[kind] && bank.typeRules[kind][type])
      ? bank.typeRules[kind][type]
      : { tierIds: tiers.map(function (t) { return t.id; }), presetId: '', customTerm: '' };

    var allowedTiers = tiers.filter(function (t) {
      return !rule.tierIds || !rule.tierIds.length || rule.tierIds.indexOf(t.id) !== -1;
    });
    if (!allowedTiers.length) allowedTiers = tiers;

    var preset = presets.filter(function (p) { return p.id === rule.presetId; })[0] || null;
    var parts = [];
    if (preset && preset.text) parts.push(preset.text);
    if (rule.customTerm) parts.push(rule.customTerm);

    return {
      rule: rule,
      tiers: allowedTiers,
      presetName: preset ? preset.name : '',
      termText: parts.join(' — ') || (bank && bank.termsText) || ''
    };
  }

  function getEffectiveTiersForItems(bank, items) {
    var allTiers = getBankTiers(bank);
    if (!items || !items.length) return { tiers: allTiers, itemTerms: [] };

    var perItem = items.map(function (it) {
      var info = getRulesForProduct(bank, it.kind, it.type);
      return {
        kind: it.kind,
        type: it.type,
        tierIds: info.tiers.map(function (t) { return t.id; }),
        presetName: info.presetName,
        termText: info.termText
      };
    });

    // Prefer tiers common to all selected blood types; fallback to union if disjoint
    var common = allTiers.filter(function (t) {
      return perItem.every(function (pi) { return pi.tierIds.indexOf(t.id) !== -1; });
    });
    if (!common.length) {
      common = allTiers.filter(function (t) {
        return perItem.some(function (pi) { return pi.tierIds.indexOf(t.id) !== -1; });
      });
    }
    return {
      tiers: common.length ? common : allTiers,
      itemTerms: perItem
    };
  }

  function getDemoDocImage(docType, patient) {
    var title = docType === 'letter' ? 'جواب مستشفى رسمي — طلب دم' : 'بطاقة الرقم القومي (نموذج تجريبي)';
    var sub = docType === 'letter' ? 'المريض: ' + (patient || 'مريض') : 'الاسم: ' + (patient || 'مريض');
    var accent = docType === 'letter' ? '#C62828' : '#1565C0';
    var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="520" height="320" viewBox="0 0 520 320">' +
      '<rect width="520" height="320" rx="16" fill="#F8F9FA" stroke="' + accent + '" stroke-width="4"/>' +
      '<rect x="0" y="0" width="520" height="62" rx="14" fill="' + accent + '"/>' +
      '<text x="260" y="39" text-anchor="middle" fill="#fff" font-family="Cairo, Arial, sans-serif" font-size="20" font-weight="bold">' + title + '</text>' +
      '<text x="480" y="110" text-anchor="end" fill="#1F2933" font-family="Cairo, Arial, sans-serif" font-size="18" font-weight="bold">' + sub + '</text>' +
      '<rect x="40" y="135" width="440" height="14" rx="7" fill="#E2E8F0"/>' +
      '<rect x="120" y="165" width="360" height="14" rx="7" fill="#E2E8F0"/>' +
      '<rect x="180" y="195" width="300" height="14" rx="7" fill="#E2E8F0"/>' +
      '<circle cx="95" cy="255" r="34" fill="none" stroke="' + accent + '" stroke-width="3" stroke-dasharray="6 4"/>' +
      '<text x="95" y="260" text-anchor="middle" fill="' + accent + '" font-family="Cairo, Arial, sans-serif" font-size="13" font-weight="bold">ختم رسمي</text>' +
      '<text x="480" y="275" text-anchor="end" fill="#6B7280" font-family="Cairo, Arial, sans-serif" font-size="13">مستند تجريبي للمعاينة — منصة وصلة دم</text>' +
      '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
  }

  function getAvailableProducts(bank) {
    var list = [];
    if (!bank || !bank.stock) return list;
    ['blood', 'plasma'].forEach(function (kind) {
      TYPES.forEach(function (t) {
        var qty = bank.stock[kind] ? (bank.stock[kind][t] || 0) : 0;
        if (qty > 0) list.push({ kind: kind, type: t, qty: qty });
      });
    });
    return list;
  }

  var now = Date.now();
  var MIN = 60 * 1000;

  var SEED = [
    { id: 'b1', username: 'kasr', name: 'بنك الدم - مستشفى القصر العيني', kind: 'hospital', gov: 'القاهرة', address: 'شارع القصر العيني، المنيل', lat: 30.0310, lng: 31.2290, phone: '0223654060', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 350, plasma: 450 }, donors: 12, emergencyFree: true,
      tiers: defaultTiers(5000, 1000, 4, 2),
      stock: { blood: s([14, 3, 9, 0, 4, 1, 18, 2]), plasma: s([6, 0, 4, 1, 2, 0, 7, 0]) }, updatedAt: now - 12 * MIN },
    { id: 'b2', username: 'nbts', name: 'المركز القومي لخدمات نقل الدم', kind: 'center', gov: 'الجيزة', address: 'العجوزة، شارع النيل', lat: 30.0590, lng: 31.2080, phone: '0233021666', hours: '8 ص - 10 م', verified: true, price: { blood: 300, plasma: 400 }, donors: 25, emergencyFree: true,
      tiers: defaultTiers(4500, 800, 4, 2),
      stock: { blood: s([22, 6, 17, 4, 8, 2, 30, 5]), plasma: s([10, 2, 8, 1, 3, 1, 12, 2]) }, updatedAt: now - 5 * MIN },
    { id: 'b3', username: 'demerdash', name: 'بنك دم مستشفى الدمرداش الجامعي', kind: 'hospital', gov: 'القاهرة', address: 'العباسية، شارع رمسيس', lat: 30.0770, lng: 31.2760, phone: '0226831660', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 320, plasma: 420 }, donors: 7, emergencyFree: false,
      tiers: defaultTiers(5000, 1000, 4, 2),
      stock: { blood: s([5, 0, 7, 1, 0, 0, 9, 1]), plasma: s([3, 0, 2, 0, 1, 0, 4, 0]) }, updatedAt: now - 40 * MIN },
    { id: 'b4', username: 'redcrescent', name: 'بنك دم الهلال الأحمر المصري', kind: 'bank', gov: 'القاهرة', address: 'شارع رمسيس، وسط البلد', lat: 30.0560, lng: 31.2400, phone: '0225750558', hours: '9 ص - 9 م', verified: true, price: { blood: 280, plasma: 380 }, donors: 18, emergencyFree: true,
      tiers: defaultTiers(4000, 750, 3, 2),
      stock: { blood: s([11, 2, 6, 2, 3, 1, 15, 3]), plasma: s([5, 1, 3, 0, 2, 0, 6, 1]) }, updatedAt: now - 22 * MIN },
    { id: 'b5', username: 'maadi', name: 'بنك الدم - مستشفى المعادي', kind: 'hospital', gov: 'القاهرة', address: 'كورنيش المعادي', lat: 29.9600, lng: 31.2569, phone: '0225252111', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 450, plasma: 600 }, donors: 4, emergencyFree: false,
      stock: { blood: s([4, 1, 2, 0, 1, 0, 6, 0]), plasma: s([2, 0, 1, 0, 0, 0, 3, 0]) }, updatedAt: now - 75 * MIN },
    { id: 'b6', username: 'zayed', name: 'بنك دم مستشفى الشيخ زايد التخصصي', kind: 'hospital', gov: 'الجيزة', address: 'الحي الأول، الشيخ زايد', lat: 30.0200, lng: 30.9800, phone: '0238500111', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 400, plasma: 520 }, donors: 9, emergencyFree: false,
      stock: { blood: s([8, 2, 5, 1, 2, 1, 10, 1]), plasma: s([4, 1, 2, 0, 1, 0, 5, 0]) }, updatedAt: now - 18 * MIN },
    { id: 'b7', username: 'alex', name: 'بنك الدم الإقليمي بالإسكندرية', kind: 'center', gov: 'الإسكندرية', address: 'سموحة، طريق 14 مايو', lat: 31.2001, lng: 29.9187, phone: '034282505', hours: '8 ص - 11 م', verified: true, price: { blood: 300, plasma: 400 }, donors: 20, emergencyFree: true,
      stock: { blood: s([19, 4, 12, 2, 6, 1, 24, 4]), plasma: s([8, 1, 5, 1, 2, 0, 9, 1]) }, updatedAt: now - 9 * MIN },
    { id: 'b8', username: 'mansoura', name: 'بنك دم مستشفى المنصورة الجامعي', kind: 'hospital', gov: 'الدقهلية', address: 'شارع جيهان، المنصورة', lat: 31.0409, lng: 31.3785, phone: '0502267000', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 }, donors: 14, emergencyFree: true,
      stock: { blood: s([12, 1, 8, 0, 3, 0, 16, 2]), plasma: s([5, 0, 3, 0, 1, 0, 6, 1]) }, updatedAt: now - 30 * MIN },
    { id: 'b9', username: 'tanta', name: 'بنك دم مستشفى طنطا الجامعي', kind: 'hospital', gov: 'الغربية', address: 'شارع الجيش، طنطا', lat: 30.7865, lng: 31.0004, phone: '0403331577', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 }, donors: 6, emergencyFree: false,
      stock: { blood: s([7, 0, 4, 1, 2, 0, 9, 0]), plasma: s([2, 0, 2, 0, 0, 0, 3, 0]) }, updatedAt: now - 55 * MIN },
    { id: 'b10', username: 'zagazig', name: 'بنك دم مستشفى الزقازيق الجامعي', kind: 'hospital', gov: 'الشرقية', address: 'حي الزهور، الزقازيق', lat: 30.5877, lng: 31.5020, phone: '0552309000', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 280, plasma: 380 }, donors: 10, emergencyFree: true,
      stock: { blood: s([9, 2, 6, 0, 2, 0, 11, 1]), plasma: s([3, 0, 2, 0, 1, 0, 4, 0]) }, updatedAt: now - 26 * MIN },
    { id: 'b11', username: 'benha', name: 'بنك دم مستشفى بنها التعليمي', kind: 'hospital', gov: 'القليوبية', address: 'شارع فريد ندا، بنها', lat: 30.4660, lng: 31.1858, phone: '0133227000', hours: '8 ص - 8 م', verified: false, price: { blood: 260, plasma: 360 }, donors: 5, emergencyFree: false,
      stock: { blood: s([6, 1, 3, 0, 1, 0, 7, 0]), plasma: s([2, 0, 1, 0, 0, 0, 2, 0]) }, updatedAt: now - 95 * MIN },
    { id: 'b12', username: 'suez', name: 'بنك دم مستشفى السويس العام', kind: 'hospital', gov: 'السويس', address: 'حي الأربعين، السويس', lat: 29.9668, lng: 32.5498, phone: '0623333000', hours: 'على مدار 24 ساعة', verified: true, price: { blood: 300, plasma: 400 }, donors: 8, emergencyFree: true,
      stock: { blood: s([5, 1, 4, 1, 1, 0, 8, 1]), plasma: s([2, 0, 2, 0, 1, 0, 3, 0]) }, updatedAt: now - 33 * MIN },
    { id: 'b13', username: 'assiut', name: 'بنك الدم الإقليمي بأسيوط', kind: 'center', gov: 'أسيوط', address: 'شارع الجمهورية، أسيوط', lat: 27.1783, lng: 31.1859, phone: '0882333200', hours: '8 ص - 10 م', verified: true, price: { blood: 250, plasma: 350 }, donors: 15, emergencyFree: true,
      stock: { blood: s([13, 3, 10, 1, 4, 1, 17, 2]), plasma: s([6, 1, 4, 0, 2, 0, 7, 1]) }, updatedAt: now - 14 * MIN },
    { id: 'b14', username: 'aswan', name: 'بنك دم مستشفى أسوان الجامعي', kind: 'hospital', gov: 'أسوان', address: 'كورنيش النيل، أسوان', lat: 24.0889, lng: 32.8998, phone: '0972300100', hours: 'على مدار 24 ساعة', verified: false, price: { blood: 250, plasma: 350 }, donors: 3, emergencyFree: false,
      stock: { blood: s([4, 0, 3, 0, 1, 0, 5, 1]), plasma: s([1, 0, 1, 0, 0, 0, 2, 0]) }, updatedAt: now - 120 * MIN }
  ];

  var SEED_BOOKINGS = [
    { code: 'WD-48217', bankId: 'b1', patient: 'محمود عبد الله', phone: '01012345678', kind: 'blood', type: 'O+', bags: 2, option: 'paid', total: 700, status: 'pending', createdAt: now - 25 * MIN },
    { code: 'WD-48190', bankId: 'b1', patient: 'سارة إبراهيم', phone: '01198765432', kind: 'plasma', type: 'A+', bags: 1, option: 'donor', total: 0, status: 'done', createdAt: now - 180 * MIN },
    { code: 'WD-48102', bankId: 'b2', patient: 'أحمد خالد', phone: '01234567890', kind: 'blood', type: 'B+', bags: 1, option: 'paid', total: 300, status: 'pending', createdAt: now - 60 * MIN }
  ];

  // ---------- storage helpers ----------
  function read(key, fallback) {
    try { var v = localStorage.getItem(key); return v ? JSON.parse(v) : fallback; }
    catch (e) { return fallback; }
  }
  function write(key, val) { localStorage.setItem(key, JSON.stringify(val)); }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }

  function getBanks() {
    var banks = read(STORE_KEY, null);
    if (!banks) { banks = clone(SEED); }
    banks.forEach(normalizeBank);
    write(STORE_KEY, banks);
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
      val = Math.max(0, (parseInt(b.stock[kind][type], 10) || 0) + delta);
      b.stock[kind][type] = val;
    });
    return val;
  }

  /** Set exact stock quantity (never below 0). */
  function setStock(id, kind, type, qty) {
    var val = Math.max(0, parseInt(qty, 10) || 0);
    updateBank(id, function (b) {
      b.stock[kind][type] = val;
    });
    return val;
  }

  function totals(bank, kind) {
    return TYPES.reduce(function (sum, t) { return sum + (bank.stock[kind][t] || 0); }, 0);
  }

  // ---------- bookings ----------
  function getBookings(bankId) {
    var list = read(BOOK_KEY, null);
    if (!list) { list = clone(SEED_BOOKINGS); write(BOOK_KEY, list); }
    if (bankId) list = list.filter(function (b) { return b.bankId === bankId; });
    return list.sort(function (a, b) { return b.createdAt - a.createdAt; });
  }
  function addBooking(booking) {
    var list = getBookings();
    booking.code = 'WD-' + Math.floor(10000 + Math.random() * 89999);
    booking.status = 'pending';
    booking.createdAt = Date.now();
    list.unshift(booking);
    write(BOOK_KEY, list);
    return booking;
  }
  function setBookingStatus(code, status) {
    var list = getBookings(), found = null;
    list.forEach(function (b) { if (b.code === code) { b.status = status; found = b; } });
    write(BOOK_KEY, list);
    return found;
  }

  // ---------- auth (demo only) ----------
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

  function reset() { localStorage.removeItem(STORE_KEY); localStorage.removeItem(BOOK_KEY); }

  // ---------- utils ----------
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
    return String(str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  window.WD = {
    TYPES: TYPES, GOVS: GOVS, KIND_LABELS: KIND_LABELS, DEFAULT_LOCATION: DEFAULT_LOCATION,
    STORE_KEY: STORE_KEY, BOOK_KEY: BOOK_KEY,
    getBanks: getBanks, saveBanks: saveBanks, getBank: getBank, updateBank: updateBank,
    updateStock: updateStock, setStock: setStock, totals: totals,
    getBankTiers: getBankTiers, formatDonorReq: formatDonorReq, getAvailableProducts: getAvailableProducts, getDemoDocImage: getDemoDocImage,
    getRulesForProduct: getRulesForProduct, getEffectiveTiersForItems: getEffectiveTiersForItems,
    getBookings: getBookings, addBooking: addBooking, setBookingStatus: setBookingStatus,
    login: login, logout: logout, currentBank: currentBank, reset: reset,
    distanceKm: distanceKm, formatDistance: formatDistance, timeAgo: timeAgo, level: level, esc: esc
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
  setTimeout(function () { $t.fadeOut(300, function () { $t.remove(); }); }, 3200);
};
