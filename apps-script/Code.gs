/**
 * Offer Verse BD – order backend for the GitHub Pages store.
 *
 * Lives inside your Google Sheet (Extensions → Apps Script). It:
 *  - receives orders from the website (doPost), re-prices them from the
 *    website's own catalog.json so nobody can change a price in the browser,
 *  - writes each order to the "Orders" sheet (your admin panel),
 *  - emails you (and optionally Telegram) on every order,
 *  - answers order tracking (doGet?action=track).
 *
 * Setup steps: see apps-script/README.md in the project.
 */

// ===== Edit these two lines =====
var SITE_URL = 'https://podenapata-sys.github.io/offervasrsebd'; // your website, no slash at the end
var ALERT_EMAIL = '';                                             // empty = the Google account that owns this script
// Telegram alerts (optional): Project Settings → Script Properties → add
// TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID. Never paste the token in this file.
// ================================

var SHEET = 'Orders';
var TZ = 'Asia/Dhaka';
var HEADERS = ['Date', 'Order No', 'Status', 'Name', 'Phone', 'Address', 'Zone', 'Items', 'Subtotal', 'Delivery',
  'Total', 'Payment', 'TrxID', 'Source', 'Customer note', 'Courier', 'Tracking code', 'Admin note', 'Item data'];
var COL = {}; HEADERS.forEach(function (h, i) { COL[h] = i; });
var STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];
var ZONES = { inside_dhaka: 'ঢাকার ভিতরে', outside_dhaka: 'ঢাকার বাইরে' };
var PAYMENTS = { cod: 'Cash on delivery', bkash: 'bKash', nagad: 'Nagad' };

/* ---------------- web endpoints ---------------- */

function doPost(e) {
  var body;
  try { body = JSON.parse((e && e.postData && e.postData.contents) || '{}'); }
  catch (err) { return json_({ ok: false, message: 'Bad request' }); }
  try { return json_(body.action === 'lead' ? handleLead(body) : handleOrder(body)); }
  catch (err) {
    console.error(err);
    return json_({ ok: false, message: 'অর্ডার নেওয়া যায়নি, একটু পরে আবার চেষ্টা করুন।' });
  }
}

function doGet(e) {
  var p = (e && e.parameter) || {};
  if (p.action === 'track') return json_(trackOrder(p.order, p.phone));
  return json_({ ok: true, service: 'Offer Verse BD orders' });
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

/* ---------------- orders ---------------- */

function handleOrder(body) {
  if (body.website) return { ok: false, message: 'Bad request' }; // hidden field only bots fill in

  var catalog = loadCatalog_();
  var c = validateCustomer(body, catalog.settings);
  if (c.errors) return { ok: false, errors: c.errors };
  var customer = c.customer;

  var priced = priceItems(catalog, body.items);
  if (priced.stale) { catalog = loadCatalog_(true); priced = priceItems(catalog, body.items); } // prices were just republished
  if (priced.error) return { ok: false, message: priced.error };
  var totals = totalsFor(catalog.settings, priced.lines, customer.shipping_zone);

  var cache = CacheService.getScriptCache();
  var dupKey = 'dup:' + customer.phone + ':' + priced.lines.map(function (l) { return l.product_id + '-' + l.offer_id + 'x' + l.qty; }).join(',');
  var dup = cache.get(dupKey);
  if (dup) return { ok: true, order: JSON.parse(dup), duplicate: true };

  if (!rateOk_(cache, 'rate:phone:' + customer.phone, 5, 600) || !rateOk_(cache, 'rate:all', 60, 60)) {
    return { ok: false, message: 'অনেকগুলো অর্ডার একসাথে এসেছে। কিছুক্ষণ পর আবার চেষ্টা করুন বা কল করুন।' };
  }

  var order = {
    order_number: orderNumber_(),
    customer_name: customer.customer_name,
    phone: customer.phone,
    address: customer.address,
    items: priced.lines.map(function (l) { return { product_id: l.product_id, name: l.name, qty: l.qty, total: l.total }; }),
    subtotal: totals.subtotal,
    shipping: totals.shipping,
    total: totals.total,
  };

  var lock = LockService.getScriptLock();
  lock.waitLock(20000);
  try {
    sheet_().appendRow(orderRow(order, customer, priced.lines, body.source === 'landing' ? 'landing' : 'store',
      Utilities.formatDate(new Date(), TZ, 'yyyy-MM-dd HH:mm')));
  } finally {
    lock.releaseLock();
  }
  cache.put(dupKey, JSON.stringify(order), 120);
  try { markLeadsOrdered_(customer.phone, order.order_number); } catch (err) { console.error('lead update failed', err); }
  notify_(order, customer);
  return { ok: true, order: order };
}

function normalisePhone(v) {
  var s = String(v || '').replace(/[০-৯]/g, function (d) { return String('০১২৩৪৫৬৭৮৯'.indexOf(d)); }).replace(/\D/g, '');
  if (s.indexOf('880') === 0 || s.indexOf('88') === 0) s = s.slice(2);
  return s;
}

function validateCustomer(b, settings) {
  var str = function (v, max) { return String(v == null ? '' : v).trim().slice(0, max); };
  var methods = ['cod'];
  if (settings.enable_bkash) methods.push('bkash');
  if (settings.enable_nagad) methods.push('nagad');
  var c = {
    customer_name: str(b.customer_name, 100),
    phone: normalisePhone(b.phone),
    address: str(b.address, 500),
    shipping_zone: String(b.shipping_zone || ''),
    payment_method: String(b.payment_method || 'cod'),
    transaction_id: str(b.transaction_id, 50),
    customer_note: str(b.customer_note, 500),
  };
  var e = {};
  if (c.customer_name.length < 2) e.customer_name = 'আপনার নাম লিখুন।';
  if (!/^01[3-9]\d{8}$/.test(c.phone)) e.phone = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন 01632932249)।';
  if (c.address.length < 8) e.address = 'সম্পূর্ণ ঠিকানা লিখুন (এলাকা, থানা, জেলা)।';
  if (!ZONES[c.shipping_zone]) e.shipping_zone = 'ডেলিভারি এলাকা বেছে নিন।';
  if (methods.indexOf(c.payment_method) < 0) e.payment_method = 'এই পেমেন্ট পদ্ধতি এখন চালু নেই।';
  else if (c.payment_method !== 'cod' && !c.transaction_id) e.transaction_id = 'ট্রানজেকশন আইডি দিন।';
  return Object.keys(e).length ? { errors: e } : { customer: c };
}

/**
 * The buyer's colour choice ({name: count}) as text, e.g. "পিংক ×2, হলুদ ×1".
 * '' when none was sent (cart orders), null when it does not fit the product or the number of pieces.
 */
function colorTextFor(p, colors, pieces) {
  var allowed = p.colors || [];
  if (!colors || typeof colors !== 'object') return allowed.length && colors ? null : '';
  var names = Object.keys(colors).filter(function (k) { return Number(colors[k]) > 0; });
  if (!names.length) return allowed.length ? null : '';
  var sum = 0, parts = [];
  for (var i = 0; i < names.length; i++) {
    var n = Number(colors[names[i]]);
    if (allowed.indexOf(names[i]) < 0 || Math.floor(n) !== n || n > 80) return null;
    sum += n; parts.push(names[i] + ' ×' + n);
  }
  return sum === pieces ? parts.join(', ') : null;
}

/** Prices cart items from the catalog. Same rules as the website. */
function priceItems(catalog, items) {
  if (!Array.isArray(items) || !items.length || items.length > 20) return { error: 'কার্ট খালি বা ভুল।' };
  var lines = [];
  for (var i = 0; i < items.length; i++) {
    var it = items[i] || {};
    var p = catalog.byId[Number(it.product_id)];
    if (!p) return { error: 'একটি পণ্য আর পাওয়া যাচ্ছে না। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।' };
    if (!p.in_stock) return { error: '"' + p.name + '" এখন স্টকে নেই।' };
    var qty = Math.floor(Number(it.qty));
    if (!(qty >= 1 && qty <= 20)) return { error: 'পরিমাণ ১ থেকে ২০ এর মধ্যে হতে হবে।' };
    var offer = null;
    if (p.offers.length) {
      offer = it.offer_id == null ? p.offers[0] : p.offers.filter(function (o) { return o.id === Number(it.offer_id); })[0];
      if (!offer) return { error: 'অফারটি বদলে গেছে। পেজটি রিফ্রেশ করে আবার অর্ডার করুন।', stale: true };
    }
    var unit = offer ? offer.price : p.price;
    var pieces = (offer ? Math.max(1, Number(offer.quantity) || 1) : 1) * qty;
    var colorText = colorTextFor(p, it.colors, pieces);
    if (colorText === null) return { error: 'মোট ' + pieces + 'টা কালার বাছুন।' };
    lines.push({
      product_id: p.id,
      offer_id: offer ? offer.id : null,
      name: (offer ? p.name + ' (' + offer.label + ')' : p.name) + (colorText ? ' – কালার: ' + colorText : ''),
      qty: qty,
      unit: unit,
      total: unit * qty,
      pieces: pieces,
      free: !!((offer && offer.free_delivery) || p.free_delivery),
    });
  }
  return { lines: lines };
}

function totalsFor(settings, lines, zone) {
  var subtotal = lines.reduce(function (a, l) { return a + l.total; }, 0);
  var min = Number(settings.free_shipping_min) || 0;
  var minQty = Number(settings.free_shipping_min_qty) || 0;
  var pieces = lines.reduce(function (a, l) { return a + l.pieces; }, 0);
  var free = lines.some(function (l) { return l.free; }) || (min > 0 && subtotal >= min) || (minQty > 0 && pieces >= minQty);
  var shipping = free ? 0 : Number(zone === 'outside_dhaka' ? settings.shipping_outside_dhaka : settings.shipping_inside_dhaka) || 0;
  return { subtotal: subtotal, shipping: shipping, total: subtotal + shipping };
}

function orderRow(order, c, lines, source, date) {
  var row = [];
  row[COL['Date']] = date;
  row[COL['Order No']] = order.order_number;
  row[COL['Status']] = 'pending';
  row[COL['Name']] = c.customer_name;
  row[COL['Phone']] = "'" + c.phone;
  row[COL['Address']] = c.address;
  row[COL['Zone']] = ZONES[c.shipping_zone];
  row[COL['Items']] = lines.map(function (l) { return l.name + ' × ' + l.qty + ' = ৳' + l.total; }).join('\n');
  row[COL['Subtotal']] = order.subtotal;
  row[COL['Delivery']] = order.shipping;
  row[COL['Total']] = order.total;
  row[COL['Payment']] = PAYMENTS[c.payment_method];
  row[COL['TrxID']] = c.transaction_id;
  row[COL['Source']] = source;
  row[COL['Customer note']] = c.customer_note;
  row[COL['Courier']] = '';
  row[COL['Tracking code']] = '';
  row[COL['Admin note']] = '';
  row[COL['Item data']] = JSON.stringify(lines.map(function (l) { return [l.product_id, l.offer_id, l.qty, l.unit]; }));
  return row;
}

function orderNumber_() {
  return 'OV' + Utilities.formatDate(new Date(), TZ, 'yyMMdd') + String(Math.floor(1000 + Math.random() * 9000));
}

function rateOk_(cache, key, max, seconds) {
  var n = Number(cache.get(key) || 0);
  if (n >= max) return false;
  cache.put(key, String(n + 1), seconds);
  return true;
}

/* ---------------- abandoned carts ---------------- */
// The order forms send what a visitor has typed once their phone number is valid, before they confirm.
// One row per visitor (Lead ID); it turns "ordered" by itself when that phone places an order.

var LEAD_SHEET = 'Abandoned';
var LEAD_HEADERS = ['First seen', 'Last seen', 'Status', 'Name', 'Phone', 'Address', 'Items', 'Total', 'Source', 'Page', 'Note', 'Lead ID'];
var LCOL = {}; LEAD_HEADERS.forEach(function (h, i) { LCOL[h] = i; });
var LEAD_STATUSES = ['new', 'called', 'ordered', 'not interested'];

function handleLead(body) {
  if (body.website) return { ok: true };
  var str = function (v, max) { return String(v == null ? '' : v).trim().slice(0, max); };
  var phone = normalisePhone(body.phone);
  var id = str(body.lead_id, 40).replace(/[^\w-]/g, '');
  if (!/^01[3-9]\d{8}$/.test(phone) || id.length < 8) return { ok: false };
  var cache = CacheService.getScriptCache();
  if (!rateOk_(cache, 'lead:' + id, 20, 600) || !rateOk_(cache, 'lead:all', 120, 60)) return { ok: false };

  var items = '', total = '';
  try {
    var catalog = loadCatalog_();
    var lines = [];
    (Array.isArray(body.items) ? body.items.slice(0, 20) : []).forEach(function (it) {
      var priced = priceItems(catalog, [it]);           // colours that don't add up yet are shown, not refused
      if (priced.error && it && it.colors) priced = priceItems(catalog, [{ product_id: it.product_id, offer_id: it.offer_id, qty: it.qty }]);
      if (!priced.error) lines = lines.concat(priced.lines);
    });
    items = lines.map(function (l) { return l.name + ' × ' + l.qty; }).join('\n');
    var colors = (body.items || []).map(function (it) { return it && it.colors ? Object.keys(it.colors).filter(function (k) { return Number(it.colors[k]) > 0; }).map(function (k) { return k + ' ×' + Number(it.colors[k]); }).join(', ') : ''; }).filter(String);
    if (colors.length && items.indexOf('কালার') < 0) items += '\n(কালার: ' + str(colors.join('; '), 200) + ')';
    if (lines.length) total = totalsFor(catalog.settings, lines, body.shipping_zone === 'outside_dhaka' ? 'outside_dhaka' : 'inside_dhaka').total;
  } catch (err) { console.error('lead pricing failed', err); }

  var now = Utilities.formatDate(new Date(), TZ, 'yyyy-MM-dd HH:mm');
  var row = [now, now, 'new', str(body.customer_name, 100), "'" + phone, str(body.address, 500), items, total,
    body.source === 'landing' ? 'landing' : 'store', str(body.page, 200), '', id];
  var lock = LockService.getScriptLock();
  lock.waitLock(20000);
  try {
    var sh = leadSheet_();
    var last = sh.getLastRow();
    var from = Math.max(2, last - 499);
    if (last >= 2) {
      var ids = sh.getRange(from, LCOL['Lead ID'] + 1, last - from + 1, 1).getValues();
      for (var i = ids.length - 1; i >= 0; i--) {
        if (String(ids[i][0]) === id) {
          var r = from + i;
          var cur = sh.getRange(r, 1, 1, LEAD_HEADERS.length).getValues()[0];
          if (cur[LCOL['Status']] === 'ordered') return { ok: true };
          row[LCOL['First seen']] = cur[LCOL['First seen']];
          row[LCOL['Status']] = cur[LCOL['Status']] || 'new';
          row[LCOL['Note']] = cur[LCOL['Note']];
          sh.getRange(r, 1, 1, LEAD_HEADERS.length).setValues([row]);
          return { ok: true };
        }
      }
    }
    sh.appendRow(row);
  } finally {
    lock.releaseLock();
  }
  return { ok: true };
}

/** After an order: that phone's open abandoned rows become "ordered". */
function markLeadsOrdered_(phone, orderNumber) {
  var sh = SpreadsheetApp.getActive().getSheetByName(LEAD_SHEET);
  if (!sh || sh.getLastRow() < 2) return;
  var last = sh.getLastRow(), from = Math.max(2, last - 499);
  var vals = sh.getRange(from, 1, last - from + 1, LEAD_HEADERS.length).getValues();
  vals.forEach(function (r, i) {
    if (normalisePhone(r[LCOL['Phone']]) === phone && r[LCOL['Status']] !== 'ordered') {
      sh.getRange(from + i, LCOL['Status'] + 1).setValue('ordered');
      sh.getRange(from + i, LCOL['Note'] + 1).setValue(('Order ' + orderNumber + ' ' + (r[LCOL['Note']] || '')).trim());
    }
  });
}

function leadSheet_() {
  return SpreadsheetApp.getActive().getSheetByName(LEAD_SHEET) || setupLeads();
}

/** Creates the "Abandoned" sheet. Runs by itself on the first abandoned cart; safe to run again. */
function setupLeads() {
  var ss = SpreadsheetApp.getActive();
  var sh = ss.getSheetByName(LEAD_SHEET) || ss.insertSheet(LEAD_SHEET);
  sh.getRange(1, 1, 1, LEAD_HEADERS.length).setValues([LEAD_HEADERS]).setFontWeight('bold').setBackground('#7a2e00').setFontColor('#ffffff');
  sh.setFrozenRows(1);
  var rows = sh.getMaxRows() - 1;
  sh.getRange(2, LCOL['Status'] + 1, rows, 1).setDataValidation(
    SpreadsheetApp.newDataValidation().requireValueInList(LEAD_STATUSES, true).setAllowInvalid(false).build());
  sh.getRange(2, LCOL['Phone'] + 1, rows, 1).setNumberFormat('@');
  sh.getRange(2, LCOL['Items'] + 1, rows, 1).setWrap(true);
  var colors = { 'new': '#ffe0cc', called: '#d3f3fa', ordered: '#d9f5df', 'not interested': '#eeeeee' };
  var statusRange = sh.getRange(2, LCOL['Status'] + 1, rows, 1);
  sh.setConditionalFormatRules(Object.keys(colors).map(function (s) {
    return SpreadsheetApp.newConditionalFormatRule().whenTextEqualTo(s).setBackground(colors[s]).setRanges([statusRange]).build();
  }));
  sh.setColumnWidth(LCOL['Address'] + 1, 220);
  sh.setColumnWidth(LCOL['Items'] + 1, 240);
  sh.hideColumns(LCOL['Lead ID'] + 1);
  return sh;
}

/** Menu: how many abandoned carts are waiting for a call. */
function showLeads() {
  var sh = SpreadsheetApp.getActive().getSheetByName(LEAD_SHEET);
  var rows = sh ? sh.getDataRange().getDisplayValues().slice(1) : [];
  var open = rows.filter(function (r) { return r[LCOL['Status']] === 'new'; });
  SpreadsheetApp.getUi().alert(open.length + ' abandoned cart(s) to call (status "new") in the "Abandoned" sheet.\n' +
    'Call them, then set Status to "called" or "not interested". Rows turn "ordered" by themselves when that number orders.');
}

/* ---------------- tracking ---------------- */

function trackOrder(number, phone) {
  var num = String(number || '').trim().toUpperCase();
  var ph = normalisePhone(phone);
  if (!/^OV\d{6,12}$/.test(num) || !/^01\d{9}$/.test(ph)) return { ok: false, message: 'সঠিক অর্ডার নম্বর ও মোবাইল নম্বর দিন।' };
  var cache = CacheService.getScriptCache();
  if (!rateOk_(cache, 'track:' + num, 20, 60)) return { ok: false, message: 'একটু পরে আবার চেষ্টা করুন।' };
  var rows = sheet_().getDataRange().getDisplayValues();
  for (var i = rows.length - 1; i >= 1; i--) {
    var r = rows[i];
    if (String(r[COL['Order No']]).toUpperCase() === num && normalisePhone(r[COL['Phone']]) === ph) {
      return { ok: true, order: {
        order_number: num,
        date: r[COL['Date']],
        status: STATUSES.indexOf(r[COL['Status']]) >= 0 ? r[COL['Status']] : 'pending',
        items: r[COL['Items']],
        total: Number(String(r[COL['Total']]).replace(/[^\d.]/g, '')) || 0,
        courier: r[COL['Courier']],
        tracking_code: r[COL['Tracking code']],
      } };
    }
  }
  return { ok: false, message: 'এই অর্ডার নম্বর ও মোবাইল নম্বরে কোনো অর্ডার পাওয়া যায়নি।' };
}

/* ---------------- catalog ---------------- */

function loadCatalog_(fresh) {
  var cache = CacheService.getScriptCache();
  var hit = fresh ? null : cache.get('catalog2');
  var compact = hit ? JSON.parse(hit) : null;
  if (!compact) {
    var res = UrlFetchApp.fetch(SITE_URL + '/catalog.json?t=' + Date.now(), { muteHttpExceptions: true });
    if (res.getResponseCode() !== 200) throw new Error('catalog.json returned ' + res.getResponseCode());
    compact = compactCatalog(JSON.parse(res.getContentText()));
    cache.put('catalog2', JSON.stringify(compact), 300); // prices refresh within 5 minutes of a publish
  }
  return expandCatalog(compact);
}

/** Only what pricing needs, so it fits in the script cache (100 KB). */
function compactCatalog(c) {
  return {
    s: c.settings,
    p: c.products.map(function (p) {
      return [p.id, p.name, p.price, p.free_delivery ? 1 : 0, p.in_stock ? 1 : 0,
        p.offers.map(function (o) { return [o.id, o.label, o.price, o.free_delivery ? 1 : 0, o.quantity || 1]; }),
        p.colors || []];
    }),
  };
}

function expandCatalog(k) {
  var byId = {};
  k.p.forEach(function (a) {
    byId[a[0]] = { id: a[0], name: a[1], price: a[2], free_delivery: !!a[3], in_stock: !!a[4],
      offers: a[5].map(function (o) { return { id: o[0], label: o[1], price: o[2], free_delivery: !!o[3], quantity: o[4] || 1 }; }),
      colors: a[6] || [] };
  });
  return { settings: k.s, byId: byId };
}

/* ---------------- alerts ---------------- */

function notify_(order, c) {
  var lines = order.items.map(function (i) { return '• ' + i.name + ' × ' + i.qty + ' = ৳' + i.total; }).join('\n');
  var text = '🛒 নতুন অর্ডার ' + order.order_number + '\n' +
    c.customer_name + ' · ' + c.phone + '\n' + c.address + ' (' + ZONES[c.shipping_zone] + ')\n\n' +
    lines + '\nডেলিভারি: ৳' + order.shipping + '\nমোট: ৳' + order.total + '\nপেমেন্ট: ' + PAYMENTS[c.payment_method] +
    (c.transaction_id ? ' (TrxID ' + c.transaction_id + ')' : '') + (c.customer_note ? '\nনোট: ' + c.customer_note : '');
  try {
    var to = ALERT_EMAIL || Session.getEffectiveUser().getEmail();
    if (to) MailApp.sendEmail(to, 'নতুন অর্ডার ' + order.order_number + ' – ৳' + order.total, text + '\n\n' + SpreadsheetApp.getActive().getUrl());
  } catch (err) { console.error('email failed', err); }
  try {
    var props = PropertiesService.getScriptProperties();
    var token = props.getProperty('TELEGRAM_BOT_TOKEN'), chat = props.getProperty('TELEGRAM_CHAT_ID');
    if (token && chat) {
      UrlFetchApp.fetch('https://api.telegram.org/bot' + token + '/sendMessage', {
        method: 'post', payload: { chat_id: chat, text: text }, muteHttpExceptions: true,
      });
    }
  } catch (err) { console.error('telegram failed', err); }
}

/* ---------------- sheet admin ---------------- */

function sheet_() {
  var ss = SpreadsheetApp.getActive();
  return ss.getSheetByName(SHEET) || setup();
}

/** Run once from the editor (select "setup" → Run). Safe to run again. */
function setup() {
  var ss = SpreadsheetApp.getActive();
  var sh = ss.getSheetByName(SHEET) || ss.insertSheet(SHEET, 0);
  sh.getRange(1, 1, 1, HEADERS.length).setValues([HEADERS]).setFontWeight('bold').setBackground('#08273f').setFontColor('#ffffff');
  sh.setFrozenRows(1);
  var rows = sh.getMaxRows() - 1;
  sh.getRange(2, COL['Status'] + 1, rows, 1).setDataValidation(
    SpreadsheetApp.newDataValidation().requireValueInList(STATUSES, true).setAllowInvalid(false).build());
  sh.getRange(2, COL['Phone'] + 1, rows, 1).setNumberFormat('@');
  sh.getRange(2, COL['Items'] + 1, rows, 1).setWrap(true);
  var colors = { pending: '#fff4d6', confirmed: '#d3f3fa', processing: '#d3f3fa', shipped: '#dbe7ff', delivered: '#d9f5df', cancelled: '#f3d6d6', returned: '#eeeeee' };
  var statusRange = sh.getRange(2, COL['Status'] + 1, rows, 1);
  sh.setConditionalFormatRules(Object.keys(colors).map(function (s) {
    return SpreadsheetApp.newConditionalFormatRule().whenTextEqualTo(s).setBackground(colors[s]).setRanges([statusRange]).build();
  }));
  sh.setColumnWidth(COL['Address'] + 1, 220);
  sh.setColumnWidth(COL['Items'] + 1, 260);
  sh.hideColumns(COL['Item data'] + 1);
  setupLeads();
  return sh;
}

function onOpen() {
  SpreadsheetApp.getUi().createMenu('Offer Verse')
    .addItem('Courier sheet (confirmed orders)', 'makeCourierSheet')
    .addItem('Today\'s sales summary', 'showToday')
    .addItem('Abandoned carts to call', 'showLeads')
    .addSeparator()
    .addItem('Set up / repair Orders sheet', 'setup')
    .addToUi();
}

/** Builds a "Courier" sheet from confirmed orders: File → Download → CSV to upload to Steadfast. */
function makeCourierSheet() {
  var ss = SpreadsheetApp.getActive();
  var rows = sheet_().getDataRange().getDisplayValues().slice(1).filter(function (r) { return r[COL['Status']] === 'confirmed'; });
  var out = [['Invoice', 'Name', 'Address', 'Phone', 'Amount', 'Note']].concat(rows.map(function (r) {
    var note = r[COL['Items']].replace(/\n/g, '; ');
    if (r[COL['Payment']] !== PAYMENTS.cod) note = 'CHECK AMOUNT: ' + r[COL['Payment']] + ' TrxID ' + r[COL['TrxID']] + ' | ' + note;
    return [r[COL['Order No']], r[COL['Name']], r[COL['Address']], r[COL['Phone']], r[COL['Total']], note];
  }));
  var sh = ss.getSheetByName('Courier') || ss.insertSheet('Courier');
  sh.clear();
  sh.getRange(1, 1, out.length, 6).setNumberFormat('@').setValues(out);
  sh.getRange(1, 1, 1, 6).setFontWeight('bold');
  ss.setActiveSheet(sh);
  SpreadsheetApp.getUi().alert(rows.length + ' confirmed order(s) are in the "Courier" sheet. File → Download → CSV, then upload to your courier. Mark them "shipped" afterwards.');
}

function showToday() {
  var today = Utilities.formatDate(new Date(), TZ, 'yyyy-MM-dd');
  var rows = sheet_().getDataRange().getDisplayValues().slice(1).filter(function (r) { return String(r[COL['Date']]).indexOf(today) === 0; });
  var live = rows.filter(function (r) { return ['cancelled', 'returned'].indexOf(r[COL['Status']]) < 0; });
  var sales = live.reduce(function (a, r) { return a + (Number(r[COL['Total']]) || 0); }, 0);
  SpreadsheetApp.getUi().alert('Today: ' + rows.length + ' orders, ৳' + sales + ' (excluding cancelled/returned). Pending: ' +
    rows.filter(function (r) { return r[COL['Status']] === 'pending'; }).length);
}
