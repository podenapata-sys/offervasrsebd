/*
 * Offer Verse BD – browser side of the static (GitHub Pages) store.
 * Cart lives in localStorage; orders go to the Google Apps Script in OV.api,
 * which re-prices them from catalog.json, so prices can't be faked here.
 */
(function () {
    'use strict';
    const OV = window.OV || {};
    OV.api = OV.api || window.OV_API || '';
    const BASE = OV.base || '';
    const CART_KEY = 'ov_cart';
    const fmt = n => '৳' + Number(n).toLocaleString('en');
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const $ = (sel, root) => (root || document).querySelector(sel);
    const track = (e, d) => window.ovTrack && window.ovTrack(e, d);

    /* ---------- catalog ---------- */
    let catalogPromise;
    function catalog() {
        if (!catalogPromise) {
            catalogPromise = fetch(BASE + '/catalog.json', { cache: 'no-cache' }).then(r => r.json()).then(c => {
                c.byId = {};
                c.products.forEach(p => { c.byId[p.id] = p; });
                return c;
            });
        }
        return catalogPromise;
    }

    /* ---------- cart ---------- */
    function cartItems() {
        try { const v = JSON.parse(localStorage.getItem(CART_KEY) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; }
    }
    function saveCart(items) {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
        updateCount();
    }
    function updateCount() {
        const n = cartItems().reduce((a, i) => a + i.qty, 0);
        document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = n; });
    }
    function addToCart(pid, oid, qty) {
        const items = cartItems();
        const key = pid + '-' + (oid || 0);
        const hit = items.find(i => i.key === key);
        if (hit) hit.qty = Math.min(20, hit.qty + qty); else items.push({ key, pid: +pid, oid: oid ? +oid : null, qty: Math.min(20, qty) });
        saveCart(items);
    }

    /* A cart line priced from the catalog (same rules as the Apps Script). */
    function priceLine(c, item) {
        const p = c.byId[item.pid];
        if (!p) return null;
        const o = item.oid ? p.offers.find(x => x.id === item.oid) : null;
        if (item.oid && !o && p.offers.length) return null;
        const unit = o ? o.price : p.price;
        return {
            key: item.key, product: p, offer: o, qty: item.qty,
            name: o ? p.name + ' (' + o.label + ')' : p.name,
            unit, old: o ? o.old_price : p.old_price, total: unit * item.qty,
            pieces: (o ? Math.max(1, o.quantity || 1) : 1) * item.qty,
            free: !!((o && o.free_delivery) || p.free_delivery),
        };
    }
    function shippingFor(c, lines, zone) {
        if (!lines.length) return 0;
        const sub = lines.reduce((a, l) => a + l.total, 0);
        const min = c.settings.free_shipping_min;
        const minQty = c.settings.free_shipping_min_qty || 0;
        const pieces = lines.reduce((a, l) => a + l.pieces, 0);
        if (lines.some(l => l.free) || (min > 0 && sub >= min) || (minQty > 0 && pieces >= minQty)) return 0;
        return zone === 'outside_dhaka' ? c.settings.shipping_outside_dhaka : c.settings.shipping_inside_dhaka;
    }
    async function cartLines() {
        const c = await catalog();
        const items = cartItems();
        const lines = items.map(i => priceLine(c, i)).filter(Boolean);
        if (lines.length !== items.length) saveCart(items.filter(i => lines.some(l => l.key === i.key)));
        return { c, lines };
    }

    function toast() {
        document.getElementById('ov-toast')?.remove();
        const t = document.createElement('div');
        t.className = 'ov-toast'; t.id = 'ov-toast'; t.setAttribute('role', 'status');
        t.innerHTML = '<i class="bi bi-check-circle-fill text-info"></i><span>কার্টে যোগ হয়েছে</span><a href="' + BASE + '/checkout">অর্ডার করুন →</a>';
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 4500);
    }

    /* "Add to cart" / "Order now" forms on product cards and product pages */
    document.addEventListener('submit', e => {
        const form = e.target.closest('form[data-ov-add]');
        if (!form) return;
        e.preventDefault();
        const offer = form.querySelector('input[name=offer_id]:checked');
        const qty = Math.max(1, +(form.querySelector('[name=qty]')?.value || 1));
        const buyNow = (e.submitter && e.submitter.name === 'buy_now') || form.querySelector('input[type=hidden][name=buy_now]');
        addToCart(form.dataset.ovAdd, offer && offer.value ? offer.value : null, qty);
        if (buyNow) location.href = BASE + '/checkout'; else toast();
    });
    /* ---------- order form helpers ---------- */
    function normalisePhone(v) {
        let s = String(v || '').replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/\D/g, '');
        if (s.startsWith('880')) s = s.slice(2); else if (s.startsWith('88')) s = s.slice(2);
        return s;
    }
    function clearErrors(form) {
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.ov-js-error').forEach(el => el.remove());
    }
    function showErrors(form, errors) {
        let first;
        Object.entries(errors).forEach(([name, msg]) => {
            const el = form.querySelector('[name="' + name + '"]');
            if (!el) return;
            const box = document.createElement('div');
            box.className = 'ov-js-error text-danger small mt-1';
            box.textContent = msg;
            if (el.type === 'radio') { el.closest('.ov-zone, .d-grid')?.after(box); } else { el.classList.add('is-invalid'); el.after(box); }
            first = first || el;
        });
        if (first) { first.scrollIntoView({ behavior: 'smooth', block: 'center' }); if (first.type !== 'radio') first.focus({ preventScroll: true }); }
    }
    function validate(d) {
        const err = {};
        if (!d.customer_name || d.customer_name.length < 2) err.customer_name = 'আপনার নাম লিখুন।';
        if (!/^01[3-9]\d{8}$/.test(d.phone)) err.phone = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন 01632932249)।';
        if (!d.address || d.address.length < 8) err.address = 'সম্পূর্ণ ঠিকানা লিখুন (এলাকা, থানা, জেলা)।';
        if (d.payment_method !== 'cod' && !d.transaction_id) err.transaction_id = 'ট্রানজেকশন আইডি দিন।';
        return err;
    }
    function readCustomer(form) {
        const f = new FormData(form);
        const val = k => String(f.get(k) || '').trim();
        return {
            customer_name: val('customer_name'), phone: normalisePhone(val('phone')), address: val('address'),
            shipping_zone: val('shipping_zone') || 'inside_dhaka', payment_method: val('payment_method') || 'cod',
            transaction_id: val('transaction_id'), customer_note: val('customer_note'), website: val('website'),
        };
    }
    function setBusy(btn, busy) {
        if (busy) { btn.dataset.label = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> অপেক্ষা করুন...'; }
        else { btn.disabled = false; if (btn.dataset.label) btn.innerHTML = btn.dataset.label; }
    }
    function formError(form, msg) {
        let box = form.querySelector('#ov-form-error');
        if (!box) {
            box = document.createElement('div');
            box.id = 'ov-form-error'; box.className = 'alert alert-danger small mt-3 mb-0';
            form.querySelector('button[type=submit], #ov-submit, #lp-submit')?.before(box);
        }
        box.innerHTML = msg; box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    const callUs = () => ' অনুগ্রহ করে কল করুন: <a href="tel:' + esc(OV.phone) + '"><b>' + esc(OV.phone) + '</b></a>';

    async function placeOrder(form, btn, payload, onDone) {
        clearErrors(form);
        form.querySelector('#ov-form-error')?.classList.add('d-none');
        const errs = validate(payload);
        if (Object.keys(errs).length) { showErrors(form, errs); return; }
        if (!OV.api) { formError(form, 'অনলাইন অর্ডার এই মুহূর্তে বন্ধ আছে।' + callUs()); return; }
        if (btn.disabled) return;
        setBusy(btn, true);
        try {
            const res = await fetch(OV.api, { method: 'POST', body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.ok) {
                sessionStorage.setItem('ov_order', JSON.stringify({ order: data.order, purchaseSent: false }));
                onDone && onDone();
                location.href = BASE + '/thank-you';
                return;
            }
            if (data.errors) showErrors(form, data.errors);
            else formError(form, esc(data.message || 'অর্ডার নেওয়া যায়নি।') + callUs());
        } catch (e) {
            formError(form, 'ইন্টারনেট সংযোগে সমস্যা হয়েছে, আবার চেষ্টা করুন।' + callUs());
        }
        setBusy(btn, false);
    }

    /* ---------- abandoned cart: save what the visitor typed once the phone number is valid ---------- */
    function watchLead(form, source, itemsFn) {
        if (!OV.api || !form) return { done() {} };
        let id = sessionStorage.getItem('ov_lead_' + source);
        if (!id) { id = 'L' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10); sessionStorage.setItem('ov_lead_' + source, id); }
        let last = '', timer = null, ordered = false;
        const send = () => {
            if (ordered) return;
            const c = readCustomer(form);
            if (c.website || !/^01[3-9]\d{8}$/.test(c.phone)) return;
            const body = JSON.stringify({ action: 'lead', lead_id: id, source, page: location.pathname,
                customer_name: c.customer_name, phone: c.phone, address: c.address, shipping_zone: c.shipping_zone, items: itemsFn() });
            if (body === last) return;
            last = body;
            try { fetch(OV.api, { method: 'POST', body, keepalive: true }).catch(() => {}); } catch (e) {}
        };
        const soon = () => { clearTimeout(timer); timer = setTimeout(send, 2500); };
        form.addEventListener('input', soon);
        form.addEventListener('change', soon);
        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') { clearTimeout(timer); send(); } });
        window.addEventListener('pagehide', () => { clearTimeout(timer); send(); });
        return { done() { ordered = true; clearTimeout(timer); sessionStorage.removeItem('ov_lead_' + source); } };
    }

    /* ---------- landing page order form ---------- */
    const lp = document.querySelector('form[data-ov-order]');
    if (lp) {
        lp.setAttribute('novalidate', '');
        const lpItem = () => {
            const offer = lp.querySelector('input[name=offer_id]:checked');
            const item = { product_id: +lp.dataset.ovOrder, offer_id: offer && offer.value ? +offer.value : null, qty: Math.max(1, +(lp.querySelector('[name=qty]')?.value || 1)) };
            const colors = {};
            lp.querySelectorAll('input[name^="colors["]').forEach(i => { if (+i.value > 0) colors[i.name.slice(7, -1)] = +i.value; });
            if (Object.keys(colors).length) item.colors = colors;
            return item;
        };
        const lpLead = watchLead(lp, 'landing', () => [lpItem()]);
        lp.addEventListener('submit', e => {
            e.preventDefault();
            const payload = Object.assign(readCustomer(lp), { source: 'landing', items: [lpItem()] });
            placeOrder(lp, document.getElementById('lp-submit') || lp.querySelector('button'), payload, () => lpLead.done());
        });
    }

    /* ---------- listing sort ---------- */
    const sort = document.getElementById('sort');
    const grid = document.querySelector('.ov-grid');
    if (sort && grid) {
        const cards = [...grid.children];
        cards.forEach((c, i) => { c.dataset.pos = i; });
        sort.addEventListener('change', () => {
            const by = {
                price_asc: (a, b) => a.dataset.price - b.dataset.price,
                price_desc: (a, b) => b.dataset.price - a.dataset.price,
                newest: (a, b) => b.dataset.id - a.dataset.id,
                default: (a, b) => a.dataset.pos - b.dataset.pos,
            }[sort.value] || (() => 0);
            [...grid.children].sort(by).forEach(c => grid.appendChild(c));
        });
    }

    /* ---------- pages ---------- */
    const page = document.body.className;

    async function renderCart() {
        const { lines } = await cartLines();
        $('#ov-cart-empty').classList.toggle('d-none', lines.length > 0);
        $('#ov-cart').classList.toggle('d-none', lines.length === 0);
        $('#ov-cart-lines').innerHTML = lines.map((l, i) => `
            <div class="d-flex gap-3 align-items-center p-3 ${i < lines.length - 1 ? 'border-bottom' : ''}">
                <img src="${esc(l.product.image)}" alt="" width="76" height="76" class="rounded-3" style="object-fit:cover;background:var(--ov-ice)">
                <div class="flex-grow-1" style="min-width:0">
                    <a href="${esc(l.product.url)}" class="fw-semibold text-body d-block">${esc(l.name)}</a>
                    <div class="price font-en small"><span class="now fs-6">${fmt(l.unit)}</span>${l.old > l.unit ? `<span class="was">${fmt(l.old)}</span>` : ''}</div>
                    ${l.free ? '<small class="text-success"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</small>' : ''}
                </div>
                <div class="ov-qty"><button data-q="${esc(l.key)}" data-d="-1" aria-label="Decrease">−</button><input value="${l.qty}" readonly aria-label="Quantity"><button data-q="${esc(l.key)}" data-d="1" aria-label="Increase">+</button></div>
                <div class="fw-bold font-en d-none d-sm-block text-end" style="min-width:80px">${fmt(l.total)}</div>
                <button class="btn btn-sm btn-link text-danger" data-rm="${esc(l.key)}" aria-label="Remove"><i class="bi bi-trash3"></i></button>
            </div>`).join('');
        $('#ov-cart-sub').textContent = fmt(lines.reduce((a, l) => a + l.total, 0));
    }
    if (page.includes('ov-page-cart')) {
        renderCart();
        document.addEventListener('click', e => {
            const q = e.target.closest('[data-q]'), rm = e.target.closest('[data-rm]');
            if (!q && !rm) return;
            let items = cartItems();
            if (q) { const it = items.find(i => i.key === q.dataset.q); if (it) it.qty = Math.min(20, it.qty + (+q.dataset.d)); items = items.filter(i => i.qty > 0); }
            if (rm) items = items.filter(i => i.key !== rm.dataset.rm);
            saveCart(items); renderCart();
        });
    }

    if (page.includes('ov-page-checkout')) {
        (async () => {
            const { c, lines } = await cartLines();
            $('#ov-cart-empty').classList.toggle('d-none', lines.length > 0);
            $('#ov-checkout-wrap').classList.toggle('d-none', lines.length === 0);
            if (!lines.length) return;
            const form = $('#ov-checkout');
            const sub = lines.reduce((a, l) => a + l.total, 0);
            $('#ov-co-lines').innerHTML = lines.map(l => `
                <div class="d-flex gap-2 align-items-center mb-2">
                    <img src="${esc(l.product.image)}" alt="" width="48" height="48" class="rounded-2" style="object-fit:cover">
                    <div class="flex-grow-1 small">${esc(l.name)} <span class="text-muted font-en">× ${l.qty}</span></div>
                    <b class="font-en small">${fmt(l.total)}</b>
                </div>`).join('');
            const recalc = () => {
                const zone = form.querySelector('input[name=shipping_zone]:checked')?.value || 'inside_dhaka';
                const ship = shippingFor(c, lines, zone);
                $('#ov-sub').textContent = fmt(sub);
                $('#ov-ship').textContent = ship ? fmt(ship) : 'ফ্রি';
                $('#ov-total').textContent = fmt(sub + ship);
                const free = shippingFor(c, lines, 'outside_dhaka') === 0;
                form.querySelectorAll('.ov-zone input').forEach(r => { const s = r.nextElementSibling.querySelector('small'); if (s) s.textContent = free || !+r.dataset.shipping ? 'ফ্রি' : fmt(+r.dataset.shipping); });
            };
            form.addEventListener('change', recalc);
            recalc();
            track('InitiateCheckout', { value: sub, currency: 'BDT', num_items: lines.reduce((a, l) => a + l.qty, 0) });
            const coItems = () => lines.map(l => ({ product_id: l.product.id, offer_id: l.offer ? l.offer.id : null, qty: l.qty }));
            const coLead = watchLead(form, 'store', coItems);
            form.addEventListener('submit', e => {
                e.preventDefault();
                const payload = Object.assign(readCustomer(form), { source: 'store', items: coItems() });
                placeOrder(form, $('#ov-submit'), payload, () => { coLead.done(); saveCart([]); });
            });
        })();
    }

    if (page.includes('ov-page-thanks')) {
        let saved = null;
        try { saved = JSON.parse(sessionStorage.getItem('ov_order') || 'null'); } catch (e) {}
        const o = saved && saved.order;
        $('#ov-thanks-none').classList.toggle('d-none', !!o);
        $('#ov-thanks').classList.toggle('d-none', !o);
        if (o) {
            document.querySelectorAll('#ov-thanks [data-f]').forEach(el => {
                const f = el.dataset.f;
                el.textContent = f === 'total' ? fmt(o.total) : f === 'shipping' ? (o.shipping ? fmt(o.shipping) : 'ফ্রি') : (o[f] || '');
            });
            $('#ov-thanks-lines').innerHTML = o.items.map(i => `<div class="row-line"><span>${esc(i.name)} <span class="text-muted font-en">× ${i.qty}</span></span><b class="font-en">${fmt(i.total)}</b></div>`).join('');
            if (!saved.purchaseSent) {
                track('Purchase', { value: o.total, currency: 'BDT', content_ids: o.items.map(i => String(i.product_id)), content_type: 'product', order_id: o.order_number });
                saved.purchaseSent = true;
                sessionStorage.setItem('ov_order', JSON.stringify(saved));
            }
            const tf = document.querySelector('a[href$="/track-order"]');
            if (tf) tf.href = BASE + '/track-order?order=' + encodeURIComponent(o.order_number) + '&phone=' + encodeURIComponent(o.phone);
        }
    }

    if (page.includes('ov-page-track')) {
        const form = $('#ov-track'), out = $('#ov-track-result'), err = $('#ov-track-error');
        const STEPS = [['pending', 'অপেক্ষমাণ'], ['confirmed', 'কনফার্মড'], ['shipped', 'পাঠানো হয়েছে'], ['delivered', 'ডেলিভারি সম্পন্ন']];
        const LABEL = { pending: 'অপেক্ষমাণ', confirmed: 'কনফার্মড', processing: 'প্রসেসিং', shipped: 'পাঠানো হয়েছে', delivered: 'ডেলিভারি সম্পন্ন', cancelled: 'বাতিল', returned: 'ফেরত' };
        const run = async () => {
            err.classList.add('d-none'); out.classList.add('d-none');
            const num = form.order_number.value.trim().toUpperCase(), phone = normalisePhone(form.phone.value);
            if (!OV.api) { err.innerHTML = 'অর্ডার ট্র্যাকিং এই মুহূর্তে বন্ধ আছে।' + callUs(); err.classList.remove('d-none'); return; }
            const btn = form.querySelector('button'); setBusy(btn, true);
            try {
                const r = await fetch(OV.api + (OV.api.includes('?') ? '&' : '?') + new URLSearchParams({ action: 'track', order: num, phone }));
                const d = await r.json();
                if (!d.ok) { err.textContent = d.message || 'এই অর্ডার নম্বর ও মোবাইল নম্বরে কোনো অর্ডার পাওয়া যায়নি।'; err.classList.remove('d-none'); }
                else {
                    const o = d.order, st = o.status === 'processing' ? 'confirmed' : o.status;
                    const at = STEPS.findIndex(s => s[0] === st);
                    out.innerHTML = `
                        <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
                            <div>অর্ডার <b class="font-en">${esc(o.order_number)}</b><br><small class="text-muted font-en">${esc(o.date)}</small></div>
                            <div class="text-end">অবস্থা<br><b style="color:var(--ov-blue)">${esc(LABEL[o.status] || o.status)}</b></div>
                        </div>
                        ${['cancelled', 'returned'].includes(o.status)
                            ? `<div class="alert alert-secondary mb-0">এই অর্ডারটি ${esc(LABEL[o.status])} হয়েছে। প্রশ্ন থাকলে কল করুন: <a href="tel:${esc(OV.phone)}">${esc(OV.phone)}</a></div>`
                            : `<div class="ov-status-steps">${STEPS.map((s, i) => `<div class="s ${i <= at ? 'done' : ''}"><div class="dot">${i <= at ? '<i class="bi bi-check-lg"></i>' : ''}</div>${s[1]}</div>`).join('')}</div>
                               ${o.tracking_code ? `<p class="mt-4 mb-0 small">কুরিয়ার: <b>${esc(o.courier)}</b> · ট্র্যাকিং কোড: <b class="font-en">${esc(o.tracking_code)}</b></p>` : ''}`}
                        <hr>
                        <div class="small" style="white-space:pre-line">${esc(o.items)}</div>
                        <div class="d-flex justify-content-between fw-bold mt-2"><span>সর্বমোট</span><span class="font-en">${fmt(o.total)}</span></div>`;
                    out.classList.remove('d-none');
                }
            } catch (e) { err.innerHTML = 'ইন্টারনেট সংযোগে সমস্যা হয়েছে।' + callUs(); err.classList.remove('d-none'); }
            setBusy(btn, false);
        };
        form.addEventListener('submit', e => { e.preventDefault(); run(); });
        const qs = new URLSearchParams(location.search);
        if (qs.get('order')) { form.order_number.value = qs.get('order'); form.phone.value = qs.get('phone') || ''; if (form.phone.value) run(); }
    }

    if (page.includes('ov-page-search')) {
        (async () => {
            const q = (new URLSearchParams(location.search).get('q') || '').trim();
            document.querySelector('.ov-search input[name=q]').value = q;
            const c = await catalog();
            const words = q.toLowerCase().split(/\s+/).filter(Boolean);
            const hits = words.length ? c.products.filter(p => { const t = (p.name + ' ' + (p.category || '')).toLowerCase(); return words.every(w => t.includes(w)); }) : [];
            $('#ov-search-title').textContent = q ? `"${q}" এর ফলাফল` : 'সার্চ';
            $('#ov-search-count').textContent = hits.length + 'টি পণ্য';
            $('#ov-search-empty').classList.toggle('d-none', hits.length > 0);
            $('#ov-search-grid').innerHTML = hits.map(p => {
                const off = p.old_price > p.price ? p.old_price - p.price : 0;
                return `<div class="ov-card">
                    <div class="badges">${off ? `<span class="ov-badge-off">৳${off.toLocaleString('en')} ছাড়</span>` : '<span></span>'}${p.free_delivery ? '<span class="ov-badge-free"><i class="bi bi-truck"></i> ফ্রি</span>' : ''}</div>
                    <a class="img" href="${esc(p.url)}"><img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy" width="400" height="400"></a>
                    <div class="body">
                        <a class="name" href="${esc(p.url)}">${esc(p.name)}</a>
                        <div class="price font-en"><span class="now">${fmt(p.price)}</span>${off ? `<span class="was">${fmt(p.old_price)}</span>` : ''}</div>
                        <div class="actions">
                            <a class="btn btn-ov w-100" href="${esc(p.url)}#order"><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</a>
                        </div>
                    </div></div>`;
            }).join('');
        })();
    }

    if (page.includes('ov-page-404')) {
        // Old Quick Shop links: /public/product/{slug}/{id} → /lp/{slug}
        const path = location.pathname.replace(new URL(BASE + '/').pathname, '/');
        const m = path.match(/^\/public\/product\/([^/]+)/);
        if (m) location.replace(BASE + '/lp/' + m[1]);
        else if (path.startsWith('/public')) location.replace(BASE + (path.slice(7) || '/'));
    }

    updateCount();
})();
