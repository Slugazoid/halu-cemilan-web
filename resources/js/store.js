/*
 * Keranjang melayang, dialog varian/detail produk, serta halaman Detail pesanan dan Alamat kirim (tanpa akun).
 * Format keranjang di localStorage "halu_cart": lihat docs/05-kontrak-checkout.md.
 * Harga di browser hanya untuk tampilan; server menghitung ulang semuanya.
 */
const CART_KEY = 'halu_cart';
const CART_TTL_MS = 7 * 24 * 60 * 60 * 1000;
const MAX_QTY = 99;
const config = window.haluStore ?? { urls: {}, labels: {} };

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const rupiah = (amount) => `Rp${Number(amount).toLocaleString('id-ID')}`;

function h(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [name, value] of Object.entries(attrs)) {
        if (value === false || value == null) continue;
        if (name === 'class') node.className = value;
        else if (name === 'text') node.textContent = value;
        else if (name.startsWith('on')) node.addEventListener(name.slice(2), value);
        else node.setAttribute(name, value === true ? '' : value);
    }
    node.append(...children.flat().filter((child) => child != null && child !== false));
    return node;
}

/* ---------- Keranjang (localStorage) ---------- */

const emptyCart = () => ({ version: 1, expires_at: 0, items: [] });

const cart = {
    read() {
        try {
            const data = JSON.parse(localStorage.getItem(CART_KEY));
            if (!data || data.version !== 1 || !Array.isArray(data.items)) return emptyCart();
            if (data.expires_at && data.expires_at < Date.now()) {
                localStorage.removeItem(CART_KEY);
                return emptyCart();
            }
            return data;
        } catch {
            return emptyCart();
        }
    },
    write(data) {
        try {
            if (data.items.length === 0) localStorage.removeItem(CART_KEY);
            else localStorage.setItem(CART_KEY, JSON.stringify({ ...data, version: 1, expires_at: Date.now() + CART_TTL_MS }));
        } catch {
            /* penyimpanan penuh/diblokir: keranjang tidak tersimpan */
        }
        document.dispatchEvent(new CustomEvent('cart:change'));
    },
    key: (item) => [item.menu_id, item.options.map((o) => o.option_id).sort((a, b) => a - b).join('-'), (item.notes ?? '').trim()].join('|'),
    unitTotal: (item) => item.unit_price + item.options.reduce((sum, o) => sum + o.extra_price, 0),
    subtotal: (data = cart.read()) => data.items.reduce((sum, item) => sum + cart.unitTotal(item) * item.quantity, 0),
    count: (data = cart.read()) => data.items.reduce((sum, item) => sum + item.quantity, 0),
    /** Tambah item; item dengan kunci sama digabung. Mengembalikan true bila jumlah terpotong di 99. */
    add(item) {
        const data = cart.read();
        item.notes = (item.notes ?? '').trim() || null;
        const existing = data.items.find((row) => cart.key({ ...row, notes: row.notes ?? '' }) === cart.key({ ...item, notes: item.notes ?? '' }));
        let capped = false;
        if (existing) {
            const total = existing.quantity + item.quantity;
            capped = total > MAX_QTY;
            existing.quantity = Math.min(MAX_QTY, total);
        } else {
            data.items.push(item);
        }
        cart.write(data);
        return capped;
    },
    update(index, changes) {
        const data = cart.read();
        if (!data.items[index]) return;
        Object.assign(data.items[index], changes);
        cart.write(data);
    },
    remove(index) {
        const data = cart.read();
        data.items.splice(index, 1);
        cart.write(data);
    },
    /** Kembalikan item yang baru dihapus ke posisinya (tombol "Urungkan"). */
    insert(index, item) {
        const data = cart.read();
        data.items.splice(Math.min(index, data.items.length), 0, item);
        cart.write(data);
    },
    /** Ganti item (Ubah varian / catatan); bila hasilnya sama dengan item lain, jumlahnya digabung. */
    replaceAt(index, item) {
        const data = cart.read();
        item.notes = (item.notes ?? '').trim() || null;
        data.items.splice(index, 1);
        const key = cart.key({ ...item, notes: item.notes ?? '' });
        const same = data.items.find((row) => cart.key({ ...row, notes: row.notes ?? '' }) === key);
        if (same) same.quantity = Math.min(MAX_QTY, same.quantity + item.quantity);
        else data.items.splice(index, 0, item);
        cart.write(data);
    },
    clear: () => cart.write(emptyCart()),
};

/* ---------- Format tampilan ---------- */

const SIZE_GROUP = /ukuran|berat/i;
const weightText = (grams) => (grams >= 1000 ? `${(grams / 1000).toLocaleString('id-ID')} kg` : `${grams} g`);
const itemWeight = (item) => item.weight_grams + item.options.reduce((sum, o) => sum + (o.extra_weight_grams ?? 0), 0);
/** "500 g · Pedas daun jeruk": berat + pilihan selain ukuran (ukuran sudah terwakili berat). */
const itemSummary = (item) => [weightText(itemWeight(item)), ...item.options.filter((o) => !SIZE_GROUP.test(o.group_name)).map((o) => o.name)].join(' · ');
const photoOf = (url) => url || config.placeholder;

/* ---------- Keranjang melayang (panel + tombol mengambang) ---------- */

let lastAddedKey = null;
let reduceMotion = false;
try {
    reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
} catch { /* abaikan */ }
let fallbackTimer = null;

const panel = () => $('[data-cart-panel]');
const panelOpen = () => Boolean(panel() && !panel().hidden);

function cartRow(item, index) {
    const qty = item.quantity;
    const unit = cart.unitTotal(item);
    const extras = item.options.reduce((sum, o) => sum + o.extra_price, 0);
    const was = item.base_price && item.base_price + extras > unit ? (item.base_price + extras) * qty : null;
    const step = (symbol, label, onClick, disabled = false) => h('button', { type: 'button', 'aria-label': label, disabled, onclick: onClick, text: symbol });

    return h('div', { class: `cart-row${cart.key(item) === lastAddedKey ? ' is-new' : ''}` },
        h('img', { src: photoOf(item.photo_url), alt: '', width: '56', height: '56', loading: 'lazy' }),
        h('div', {},
            h('b', { text: item.name }),
            h('div', { class: 'opts', text: itemSummary(item) }),
            item.notes ? h('div', { class: 'opts', text: `Catatan: ${item.notes}` }) : null,
            h('div', { class: 'price' }, rupiah(unit * qty), was ? h('s', { class: 'was', text: rupiah(was) }) : null),
            h('div', { class: 'qty' },
                step('−', `Kurangi ${item.name}`, () => cart.update(index, { quantity: qty - 1 }), qty <= 1),
                h('output', { 'aria-live': 'polite', text: qty }),
                step('+', `Tambah ${item.name}`, () => cart.update(index, { quantity: qty + 1 }), qty >= MAX_QTY),
                h('button', { type: 'button', class: 'remove', 'aria-label': `Hapus ${item.name}`, onclick: () => cart.remove(index), text: 'Hapus' }))));
}

function renderCart() {
    const data = cart.read();
    const count = cart.count(data);
    const subtotal = cart.subtotal(data);

    $$('[data-cart-count]').forEach((node) => {
        node.textContent = count;
        if (node.closest('[data-cart-fab]')) return;
        node.hidden = count === 0;
    });
    $$('[data-cart-total]').forEach((node) => (node.textContent = rupiah(subtotal)));
    $$('[data-cart-label]').forEach((node) => (node.textContent = `${count} item di keranjang`));
    $$('[data-cart-fab]').forEach((node) => (node.hidden = count === 0 || Boolean($('[data-checkout-root]'))));

    const root = panel();
    if (!root) return;
    if (count === 0) lastAddedKey = null;

    $('[data-cart-subtotal]', root).textContent = rupiah(subtotal);
    $('[data-cart-footer]', root).hidden = data.items.length === 0;

    const body = $('[data-cart-body]', root);
    if (data.items.length === 0) {
        body.replaceChildren(
            h('div', { class: 'vone', style: 'padding:24px 0;text-align:center' },
                h('p', { style: 'margin:0 0 14px', text: 'Keranjang masih kosong.' }),
                h('a', { class: 'btn primary', href: config.urls.catalog, text: 'Lihat menu' })));
        return;
    }
    body.replaceChildren(...data.items.map(cartRow));
}

function stopAutoClose() {
    clearTimeout(fallbackTimer);
    const timer = $('[data-mini-timer]');
    if (timer) timer.hidden = true;
}

function startAutoClose() {
    const timer = $('[data-mini-timer]');
    stopAutoClose();
    if (reduceMotion) {
        // Tanpa animasi bilah waktu: tutup sendiri setelah jeda, kecuali sedang disorot/difokus.
        const tick = () => {
            const root = panel();
            if (!root || root.hidden) return;
            if (root.matches(':hover') || root.contains(document.activeElement)) fallbackTimer = setTimeout(tick, 2000);
            else setPanel(false);
        };
        fallbackTimer = setTimeout(tick, 5000);
        return;
    }
    if (timer) {
        timer.hidden = false; // memulai ulang animasi CSS "cd" (3 detik, berhenti saat disorot)
        timer.onanimationend = () => setPanel(false);
    }
}

function setPanel(open, { auto = false, status = null } = {}) {
    const root = panel();
    if (!root) return;
    stopAutoClose();
    const statusNode = $('[data-mini-status]', root);
    statusNode.hidden = !(open && status);
    statusNode.textContent = open && status ? status : '';
    root.hidden = !open;
    $$('[data-cart-open]').forEach((node) => node.setAttribute('aria-expanded', String(open)));
    if (!open) {
        lastAddedKey = null;
        return;
    }
    renderCart();
    if (auto) startAutoClose();
    else root.focus({ preventScroll: true });
}

function initCartPanel() {
    const root = panel();
    if (!root) return;

    document.addEventListener('click', (event) => {
        const path = event.composedPath();
        const inside = (selector) => path.some((node) => node.matches?.(selector));
        if (inside('[data-cart-open]')) {
            setPanel(!panelOpen());
        } else if (inside('[data-cart-close]')) {
            setPanel(false);
        } else if (panelOpen() && !inside('[data-cart-panel], dialog')) {
            setPanel(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !panelOpen() || $$('dialog').some((d) => d.open)) return;
        setPanel(false);
        ($('[data-cart-fab]:not([hidden])') ?? $('[data-cart-open]'))?.focus();
    });
    // Begitu pembeli mulai memakai panel, jangan tutup sendiri.
    root.addEventListener('pointerdown', stopAutoClose);
    root.addEventListener('focusin', stopAutoClose);
}

function initDialogs() {
    $$('dialog').forEach((node) => {
        node.addEventListener('click', (event) => {
            if (event.target === node || event.target.closest('[data-dialog-close]')) node.close();
        });
    });
}

function openDialog(dialog) {
    if (dialog && !dialog.open) dialog.showModal();
}

/** Masukkan ke keranjang lalu tampilkan panel melayang dengan kabar singkat (tertutup sendiri). */
function addToCart(item) {
    lastAddedKey = cart.key(item);
    const capped = cart.add(item);
    const detail = itemSummary(item);
    setPanel(true, {
        auto: true,
        status: `${capped ? `Maksimal ${MAX_QTY} per item. ` : ''}✳ ${item.name} (${detail}) ditambahkan.`,
    });
}

/* ---------- Dialog pilih varian & detail produk ---------- */

function promoText(menu) {
    if (!menu.badge || menu.unit_price >= menu.base_price) return null;
    const badge = menu.badge.replace('-', '−');
    let text = `Promo ${badge}`;
    if (menu.promo_ends_at) {
        const end = new Date(menu.promo_ends_at);
        if (!Number.isNaN(end.getTime())) text += ` s.d. ${end.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })}`;
    }
    return text;
}

function renderPicker(mode, dialog, form, menu, edit = null) {
    let quantity = edit ? edit.item.quantity : 1;
    const chosenIds = new Set(edit ? edit.item.options.map((o) => o.option_id) : []);
    const detail = mode === 'detail';
    const groupName = (group) => (SIZE_GROUP.test(group.name) ? 'berat' : group.name.toLowerCase());
    const inputName = (group) => `group-${group.id}`;
    const checkedOption = (group) => {
        const input = form.querySelector(`input[name="${inputName(group)}"]:checked`);
        return input && input.value ? group.options.find((o) => String(o.id) === input.value) ?? null : null;
    };
    const picks = () => menu.option_groups.map((group) => ({ group, option: checkedOption(group) })).filter(({ option }) => option);

    const priceNode = h('strong', { class: detail ? '' : 'vprice' });
    const wasNode = h('s', { class: 'was' });
    const weightNode = h('p', { class: 'vone' });
    const qtyNode = h('output', { 'aria-live': 'polite' });
    const buyLabel = h('span');
    const errorNode = h('p', { class: 'err', role: 'alert', hidden: true });
    const minus = h('button', { type: 'button', 'aria-label': 'Kurangi jumlah', text: '−', onclick: () => { quantity = Math.max(1, quantity - 1); refresh(); } });
    const plus = h('button', { type: 'button', 'aria-label': 'Tambah jumlah', text: '+', onclick: () => { quantity = Math.min(MAX_QTY, quantity + 1); refresh(); } });

    const extras = () => picks().reduce((sum, { option }) => sum + option.extra_price, 0);
    const extraWeight = () => picks().reduce((sum, { option }) => sum + option.extra_weight_grams, 0);

    function refresh() {
        const unit = menu.unit_price + extras();
        const was = menu.unit_price < menu.base_price ? menu.base_price + extras() : null;
        priceNode.textContent = rupiah(unit);
        wasNode.textContent = was ? rupiah(was) : '';
        wasNode.hidden = !was;
        const weight = weightText(menu.weight_grams + extraWeight());
        const names = picks().filter(({ group }) => !SIZE_GROUP.test(group.name)).map(({ option }) => option.name);
        weightNode.textContent = detail ? [weight, ...names].join(' · ') : `Berat: ${weight}`;
        qtyNode.textContent = quantity;
        minus.disabled = quantity <= 1;
        plus.disabled = quantity >= MAX_QTY;
        buyLabel.textContent = `${edit ? 'Simpan' : 'Tambah'} · ${rupiah(unit * quantity)}`;
        errorNode.hidden = true;
        // Harga kecil pada chip ukuran mengikuti harga satuan terkini.
        $$('[data-chip-price]', form).forEach((node) => (node.textContent = rupiah(menu.unit_price + Number(node.dataset.chipPrice))));
    }

    const chip = (group, option, checked) => {
        const showFull = SIZE_GROUP.test(group.name) && group.options.some((o) => o.extra_price > 0);
        return h('label', { class: 'vchip' },
            h('input', { type: 'radio', name: inputName(group), value: option ? option.id : '', checked, onchange: refresh }),
            option ? option.name : 'Tanpa pilihan',
            option && showFull ? h('small', { 'data-chip-price': option.extra_price, text: rupiah(menu.unit_price + option.extra_price) }) : null,
            option && !showFull && option.extra_price > 0 ? h('small', { text: `+${rupiah(option.extra_price)}` }) : null);
    };

    const groupBlocks = menu.option_groups.map((group) => {
        if (group.options.length === 1 && group.is_required) {
            const only = group.options[0];
            return h('p', { class: 'vone' }, h('b', { text: `${group.name}: ` }), only.name,
                h('input', { type: 'radio', name: inputName(group), value: only.id, checked: true, hidden: true, onchange: refresh }));
        }
        const sizeFirst = SIZE_GROUP.test(group.name);
        return h('fieldset', { class: 'vgroup' },
            h('legend', { text: `Pilih ${groupName(group)}` }),
            h('div', { class: 'vchips' },
                group.is_required ? null : chip(group, null, edit ? !group.options.some((o) => chosenIds.has(o.id)) : true),
                ...group.options.map((option, index) => chip(group, option, edit ? chosenIds.has(option.id) : group.is_required && sizeFirst && index === 0))));
    });

    const noteId = `vNote-${mode}`;
    const note = h('input', { id: noteId, type: 'text', maxlength: '100', placeholder: 'Contoh: dibungkus terpisah', autocomplete: 'off', value: edit?.item.notes ?? '' });
    const noteField = h('div', { class: 'vnote-field' },
        h('label', { for: noteId }, 'Catatan untuk admin ', h('span', { class: 'vopt', text: '(opsional)' })),
        note);

    const buy = h('div', { class: 'buy' },
        h('div', { class: 'stepper' }, minus, qtyNode, plus),
        h('button', { type: 'submit', class: 'btn primary', 'data-variant-submit': true }, buyLabel));

    const promo = promoText(menu);
    const title = h('h2', { id: detail ? 'judul-detail' : 'judul-varian', text: menu.name });
    const priceRow = h('div', { class: detail ? 'detail-price' : 'vprice-row' }, priceNode, wasNode);

    if (detail) {
        form.className = 'product-detail';
        form.replaceChildren(
            h('div', { class: 'pd-media' }, h('img', { src: photoOf(menu.photo_url), alt: menu.photo_alt ?? menu.name })),
            h('div', { class: 'detail-copy' },
                menu.category ? h('span', { class: 'eyebrow', text: menu.category }) : null,
                title,
                menu.description ? h('p', { text: menu.description }) : null,
                priceRow,
                promo ? h('span', { class: 'promo-tag vpromo', text: promo }) : null,
                weightNode, ...groupBlocks, noteField, errorNode, buy));
    } else {
        form.className = 'variant-body';
        form.replaceChildren(
            h('div', { class: 'vtitle' },
                menu.category ? h('span', { class: 'eyebrow', text: menu.category }) : null,
                title, priceRow,
                promo ? h('span', { class: 'promo-tag vpromo', text: promo }) : null,
                weightNode),
            ...groupBlocks, noteField, errorNode, buy);
    }
    refresh();

    form.onsubmit = (event) => {
        event.preventDefault();
        const missing = menu.option_groups.find((group) => group.is_required && !checkedOption(group));
        if (missing) {
            errorNode.textContent = `Pilih ${groupName(missing)} dulu.`;
            errorNode.hidden = false;
            form.querySelector(`input[name="${inputName(missing)}"]`)?.focus();
            return;
        }
        dialog.close();
        const item = {
            menu_id: menu.id, name: menu.name, slug: menu.slug, photo_url: menu.photo_url, base_price: menu.base_price, unit_price: menu.unit_price, weight_grams: menu.weight_grams,
            options: picks().map(({ group, option }) => ({ group_id: group.id, group_name: group.name, option_id: option.id, name: option.name, extra_price: option.extra_price, extra_weight_grams: option.extra_weight_grams })),
            notes: note.value, quantity,
        };
        if (edit) cart.replaceAt(edit.index, item);
        else addToCart(item);
    };
}

/** `edit` = { index, item } untuk mengubah item yang sudah ada di keranjang (halaman Detail pesanan). */
async function openPicker(mode, menuId, fallbackUrl, edit = null) {
    const dialog = $(mode === 'detail' ? '[data-detail-dialog]' : '[data-variant-dialog]');
    const form = $('form', dialog);
    form.className = mode === 'detail' ? 'product-detail' : 'variant-body';
    form.onsubmit = (event) => event.preventDefault();
    form.replaceChildren(h('div', { class: mode === 'detail' ? 'detail-copy' : '' }, h('p', { class: 'vone', role: 'status', text: 'Memuat pilihan…' })));
    openDialog(dialog);

    try {
        const response = await fetch(config.urls.menuOptions.replace('__ID__', menuId), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        renderPicker(mode, dialog, form, await response.json(), edit);
    } catch {
        form.replaceChildren(h('div', { class: mode === 'detail' ? 'detail-copy' : '' },
            h('p', { class: 'err', role: 'alert', text: 'Pilihan menu tidak dapat dimuat.' }),
            fallbackUrl ? h('a', { class: 'btn', href: fallbackUrl, text: 'Buka halaman menu' }) : null));
    }
}

function initAddButtons() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-to-cart]');
        if (button && !button.disabled) {
            const { menuId, menuName } = button.dataset;
            if (button.dataset.hasOptions === '1') {
                openPicker('variant', menuId, button.dataset.menuUrl);
                return;
            }
            const base = Number(button.dataset.menuBase) || null;
            addToCart({
                menu_id: Number(menuId), name: menuName, slug: button.dataset.menuSlug, photo_url: button.dataset.menuPhoto || null, base_price: base,
                unit_price: Number(button.dataset.menuPrice), weight_grams: Number(button.dataset.menuWeight), options: [], notes: null, quantity: 1,
            });
            return;
        }

        // Klik foto/nama pada kartu produk membuka dialog detail (tautan ke halaman menu tetap ada untuk SEO).
        const link = event.target.closest('[data-product] a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const add = link.closest('[data-product]').querySelector('[data-add-to-cart]');
        if (!add || add.disabled) return;
        event.preventDefault();
        openPicker('detail', add.dataset.menuId, link.href);
    });
}

/* ---------- Sumber kunjungan (?ref=) ---------- */

function rememberSource() {
    try {
        const ref = new URLSearchParams(location.search).get('ref');
        if (ref) sessionStorage.setItem('halu_ref', ref.toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 20));
    } catch { /* abaikan */ }
}

/* ---------- Ringkasan & kode promo (dipakai langkah 1 Detail pesanan dan langkah 2 Alamat kirim) ---------- */

// Kode yang dipilih lewat halaman Promo atau kolom kode promo; bertahan sampai pesanan dibuat.
const PROMO_KEY = 'halu_promo_code';
const promoStore = {
    get() {
        try {
            return localStorage.getItem(PROMO_KEY) ?? '';
        } catch {
            return '';
        }
    },
    set(code) {
        try {
            if (code) localStorage.setItem(PROMO_KEY, code);
            else localStorage.removeItem(PROMO_KEY);
        } catch {
            /* penyimpanan browser tidak tersedia: abaikan */
        }
    },
};

const csrfToken = () => $('meta[name="csrf-token"]')?.content ?? '';
const postJson = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
    body: JSON.stringify(body),
});

function toCartItem(line, bases = new Map()) {
    return {
        menu_id: line.menu_id, name: line.name, slug: line.slug, photo_url: line.photo_url, base_price: bases.get(line.menu_id) ?? line.base_price ?? null, unit_price: line.unit_price, weight_grams: line.menu_weight_grams,
        options: line.options, notes: line.notes, quantity: line.quantity,
    };
}

function toRequestItems(data) {
    return data.items.map((item) => ({
        menu_id: item.menu_id, name: item.name, quantity: item.quantity, notes: item.notes, expected_price: cart.unitTotal(item),
        options: item.options.map((o) => ({ group_id: o.group_id, option_id: o.option_id })),
    }));
}

/** Samakan keranjang di browser dengan hasil hitung server. */
function syncCart(review) {
    const bases = new Map(cart.read().items.map((item) => [item.menu_id, item.base_price]));
    cart.write({ version: 1, items: review.lines.map((line) => toCartItem(line, bases)) });
}

const lineSummary = (line) => itemSummary({ weight_grams: line.menu_weight_grams, options: line.options });

/** Baris ringkasan (Subtotal, Diskon produk, Kode, Ongkir, Total, Kamu hemat) dari hasil hitung server. */
function summaryRows(review, { promoError = true } = {}) {
    const promo = review.promo;
    const saved = review.product_discount + (promo.valid ? promo.discount : 0);
    const count = review.lines.reduce((sum, line) => sum + line.quantity, 0);
    const row = (label, value, kind = '') => h('div', { class: `total ${kind}`.trim() }, h('span', { text: label }), h('span', { text: value }));

    return [
        row(`Subtotal (${count} item)`, rupiah(review.gross_subtotal)),
        review.product_discount > 0 ? row('Diskon produk', `−${rupiah(review.product_discount)}`, 'save') : null,
        promo.code && promo.valid ? row(`Kode ${promo.code}`, `−${rupiah(promo.discount)}`, 'save') : null,
        promo.code && !promo.valid && promo.shortfall != null ? row(`Kode ${promo.code} belum berlaku`, `tambah ${rupiah(promo.shortfall)}`, 'warn') : null,
        row('Ongkir', 'Dihitung admin', 'muted'),
        h('div', { class: 'total grand' }, h('b', { text: 'Total' }), h('b', { text: rupiah(review.total_estimate) })),
        saved > 0 ? h('p', { class: 'saved', text: `Kamu hemat ${rupiah(saved)} ✳` }) : null,
        promoError && promo.code && !promo.valid && promo.shortfall == null && promo.reason ? h('p', { class: 'err', text: `Kode ${promo.code}: ${promo.reason}` }) : null,
    ].filter(Boolean);
}

/* ---------- Langkah 1: Detail pesanan (/keranjang) ---------- */

function initCartPage() {
    const root = $('[data-cart-page]');
    if (!root) return;

    const wrap = $('[data-cart-wrap]', root);
    const emptyBox = $('[data-cart-empty]', root);
    const linesNode = $('[data-cart-lines]', root);
    const countNode = $('[data-cart-n]', root);
    const rowsNode = $('[data-cart-rows]', root);
    const statusNode = $('[data-cart-status]', root);
    const alertNode = $('[data-cart-alert]', root);
    const promoInput = $('[data-promo-input]', root);
    const promoMessage = $('[data-promo-message]', root);
    const promoList = $('[data-promo-list]', root);
    let undo = null;
    let requestId = 0;
    let timer = null;

    const setStatus = (...content) => {
        statusNode.hidden = content.length === 0;
        statusNode.replaceChildren(...content);
    };

    function lineRow(item, index) {
        const qty = item.quantity;
        const unit = cart.unitTotal(item);
        const extras = item.options.reduce((sum, o) => sum + o.extra_price, 0);
        const was = item.base_price && item.base_price + extras > unit ? item.base_price + extras : null;
        const percent = was ? Math.round((1 - unit / was) * 100) : 0;
        const step = (symbol, label, onClick, disabled) => h('button', { type: 'button', 'aria-label': label, disabled, onclick: onClick, text: symbol });

        return h('li', { class: 'line' },
            h('button', { type: 'button', class: 'limg sk-img ready', 'aria-label': `Lihat ${item.name}`, onclick: () => openPicker('detail', item.menu_id, null) },
                h('img', { src: photoOf(item.photo_url), alt: '' })),
            h('div', { class: 'linfo' },
                h('b', { text: item.name }),
                h('span', { class: 'lvar', text: itemSummary(item) }),
                item.notes ? h('span', { class: 'lnote', text: `Catatan: ${item.notes}` }) : null,
                h('span', { class: 'lunit' }, `${rupiah(unit)} / pcs`, was ? ' ' : null, was ? h('s', { text: rupiah(was) }) : null, was && percent > 0 ? ` · promo −${percent}%` : null),
                h('button', { class: 'ledit', type: 'button', onclick: () => openPicker('variant', item.menu_id, null, { index, item }), text: 'Ubah varian / catatan' })),
            h('div', { class: 'lact' },
                h('b', { class: 'lsub' }, rupiah(unit * qty), was ? h('s', { class: 'was', style: 'display:block;text-align:right', text: rupiah(was * qty) }) : null),
                h('div', { class: 'stepper', role: 'group', 'aria-label': `Jumlah ${item.name}` },
                    step('−', 'Kurangi', () => cart.update(index, { quantity: qty - 1 }), qty <= 1),
                    h('output', { text: qty }),
                    step('+', 'Tambah', () => cart.update(index, { quantity: qty + 1 }), qty >= MAX_QTY)),
                h('button', { class: 'lrm', type: 'button', text: 'Hapus', onclick: () => remove(index) })));
    }

    function remove(index) {
        const item = cart.read().items[index];
        if (!item) return;
        undo = { item, index };
        cart.remove(index);
        setStatus(`${item.name} dihapus. `, h('button', {
            type: 'button',
            text: 'Urungkan',
            onclick: () => {
                if (!undo) return;
                cart.insert(undo.index, undo.item);
                undo = null;
                setStatus();
            },
        }));
    }

    function renderLines() {
        const data = cart.read();
        const hasItems = data.items.length > 0;
        wrap.hidden = !hasItems;
        emptyBox.hidden = hasItems;
        countNode.textContent = `${cart.count(data)} item`;
        linesNode.replaceChildren(...data.items.map(lineRow));
    }

    function renderPromo(result) {
        const promo = result.promo;
        promoList.replaceChildren();
        promoMessage.className = 'pc-msg';
        promoMessage.textContent = '';
        if (!promo.code) return;

        const removeButton = h('button', {
            type: 'button', 'aria-label': `Hapus kode ${promo.code}`, text: '×',
            onclick: async () => {
                promoStore.set('');
                await runReview({ announce: false });
                promoMessage.textContent = 'Kode promo dihapus.';
            },
        });
        if (promo.valid) {
            promoList.append(h('div', { class: 'pc-applied' }, h('span', {}, h('b', { text: promo.code }), ` dipakai · hemat ${rupiah(promo.discount)}`), removeButton));
        } else if (promo.shortfall != null) {
            promoList.append(h('div', { class: 'pc-applied warn' }, h('span', {}, h('b', { text: promo.code }), ` butuh min. belanja ${rupiah(result.subtotal + promo.shortfall)} · tambah ${rupiah(promo.shortfall)} lagi`), removeButton));
        } else {
            // Kode tidak ditemukan/kedaluwarsa: jangan disimpan.
            promoStore.set('');
            promoMessage.className = 'pc-msg err';
            promoMessage.textContent = promo.reason ?? `Kode “${promo.code}” tidak berlaku.`;
        }
    }

    async function runReview({ announce = true } = {}) {
        const data = cart.read();
        if (data.items.length === 0) return;
        const id = ++requestId;
        let result = null;
        try {
            const response = await postJson(config.urls.review, { items: toRequestItems(data), promo_code: promoStore.get() || null, customer_phone: null });
            if (response.ok) result = await response.json();
        } catch {
            /* ditangani di bawah */
        }
        if (id !== requestId) return;
        if (!result) {
            rowsNode.replaceChildren(h('p', { class: 'err', text: 'Ringkasan belum bisa dihitung. Periksa koneksi lalu muat ulang halaman.' }));
            return;
        }
        if (announce && result.changes.length) {
            alertNode.textContent = result.changes.map((change) => change.message).join(' ');
            alertNode.hidden = false;
            syncCart(result);
        }
        // Galat kode promo di halaman ini tampil di bawah kolom kode, jadi tidak diulang di ringkasan.
        rowsNode.replaceChildren(...summaryRows(result, { promoError: false }));
        renderPromo(result);
    }

    function applyCode() {
        const code = promoInput.value.trim().toUpperCase();
        if (!code) {
            promoMessage.className = 'pc-msg err';
            promoMessage.textContent = 'Tulis kode promo dulu.';
            return;
        }
        promoStore.set(code);
        promoInput.value = '';
        runReview({ announce: false });
    }

    $('[data-promo-apply]', root).addEventListener('click', applyCode);
    promoInput.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        applyCode();
    });

    document.addEventListener('cart:change', () => {
        renderLines();
        clearTimeout(timer);
        timer = setTimeout(() => runReview(), 150);
    });

    renderLines();
    runReview();
}

/* ---------- Langkah 2: Alamat kirim (/checkout) ---------- */

const PIN_SVG = '<svg viewBox="0 0 32 42" width="32" height="42" aria-hidden="true"><ellipse cx="16" cy="39" rx="9" ry="3" fill="#32241e" opacity=".25"/><path d="M16 38C2 20 0 12 0 16a16 16 0 0 1 32 0c0 4-2 12-16 22Z" fill="#a12620" stroke="#fff8ed" stroke-width="2.5"/><circle cx="16" cy="16" r="6" fill="#f5bd3c"/></svg>';
const MAP_CENTER = [-6.9175, 107.6191]; // Bandung, titik awal peta

function initCheckout() {
    const root = $('[data-checkout-root]');
    const form = $('[data-checkout-form]');
    if (!root || !form) return;

    const itemsNode = $('[data-checkout-items]', form);
    const rowsNode = $('[data-checkout-rows]', form);
    const submit = $('[data-checkout-submit]', form);
    const alertBox = $('[data-checkout-alert-box]', form);
    const approvalBox = $('[data-checkout-approval]', form);
    const emptyBox = $('[data-checkout-empty]', root);
    const field = (name) => form.elements[name];
    let acceptChanges = false;
    let latestReview = null;

    let idempotencyKey = sessionStorage.getItem('halu_idem');
    if (!idempotencyKey) {
        idempotencyKey = crypto.randomUUID();
        sessionStorage.setItem('halu_idem', idempotencyKey);
    }

    /* Pesan galat */

    const showAlert = (title, message = '') => {
        alertBox.replaceChildren();
        if (!title) return;
        alertBox.append(h('div', { class: 'note-box note-err shake', role: 'alert' }, h('span', { 'aria-hidden': 'true', text: '!' }), h('div', {}, h('b', { text: title }), message)));
        alertBox.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
    };

    const errorNode = (name) => form.querySelector(`[data-error-for="${name}"]`);
    const setError = (name, message) => {
        const node = errorNode(name);
        if (!node) return;
        node.hidden = !message;
        node.textContent = message ?? '';
        const input = field(name.replace(/^address\./, ''));
        if (input) {
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
        }
    };
    const clearErrors = () => $$('[data-error-for]', form).forEach((node) => setError(node.dataset.errorFor, ''));
    const showErrors = (errors = {}) => {
        clearErrors();
        let first = null;
        for (const [rawName, messages] of Object.entries(errors)) {
            const name = /^address\.(latitude|longitude)$/.test(rawName) ? 'pin' : rawName;
            const node = errorNode(name) ?? errorNode(name.split('.')[0]);
            if (!node) continue;
            setError(node.dataset.errorFor, Array.isArray(messages) ? messages[0] : messages);
            first ??= node;
        }
        first?.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
        return first !== null;
    };

    /* Ringkasan dari hasil hitung server */

    function renderSummary(review) {
        latestReview = review;
        itemsNode.replaceChildren(
            ...review.lines.map((line) => h('div', { class: 'sum-line img' },
                h('img', { src: photoOf(line.photo_url), alt: '' }),
                h('span', {}, line.name, h('small', {}, `${lineSummary(line)} · ${line.quantity} × ${rupiah(line.unit_total)}`, line.notes ? h('br') : null, line.notes ?? null)),
                h('b', { text: rupiah(line.line_total) }))),
            h('a', { class: 'text-link', href: config.urls.cart, style: 'margin-top:6px', text: 'Ubah pesanan' }));
        rowsNode.replaceChildren(...summaryRows(review));
    }

    function showEmpty() {
        form.hidden = true;
        emptyBox.hidden = false;
    }

    async function runReview({ announce = true } = {}) {
        const data = cart.read();
        if (data.items.length === 0) return null;
        const phone = field('customer_phone').value.trim();
        const response = await postJson(config.urls.review, { items: toRequestItems(data), promo_code: promoStore.get() || null, customer_phone: phone || null });
        if (!response.ok) return null;
        const review = await response.json();
        if (announce && review.changes.length) {
            showAlert('Pesananmu disesuaikan', review.changes.map((change) => change.message).join(' '));
            syncCart(review);
        }
        renderSummary(review);
        if (review.lines.length === 0) showEmpty();
        return review;
    }

    // Aturan kode promo per nomor WhatsApp baru bisa dicek setelah nomor diisi.
    field('customer_phone').addEventListener('change', () => promoStore.get() && runReview({ announce: false }));

    /* Wilayah: provinsi → kota/kabupaten → kecamatan → kelurahan */

    const selects = { province: field('province_code'), regency: field('regency_code'), district: field('district_code'), village: field('village_code') };
    const manualVillage = $('[data-manual-village]', form);
    const postal = field('postal_code');
    const villages = new Map();

    const regionUrl = (template, sample, code) => template.replace(`/${sample}/`, `/${encodeURIComponent(code)}/`);
    const fill = async (select, url, placeholder) => {
        select.replaceChildren(h('option', { value: '', text: 'Memuat…' }));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const rows = await response.json();
            select.replaceChildren(h('option', { value: '', text: placeholder }), ...rows.map((row) => h('option', { value: row.code, text: row.name })));
            return rows;
        } catch {
            select.replaceChildren(h('option', { value: '', text: 'Gagal memuat, muat ulang halaman' }));
            return [];
        }
    };
    const reset = (...names) => names.forEach((name) => {
        selects[name].replaceChildren(h('option', { value: '', text: 'Pilih…' }));
        selects[name].disabled = true;
    });
    const setManual = (visible) => {
        manualVillage.hidden = !visible;
        if (!visible) field('manual_village_name').value = '';
    };

    fill(selects.province, config.urls.provinces, 'Pilih provinsi');
    reset('regency', 'district', 'village');

    selects.province.addEventListener('change', async () => {
        reset('regency', 'district', 'village'); setManual(false); postal.value = '';
        if (!selects.province.value) return;
        await fill(selects.regency, regionUrl(config.urls.regencies, '00', selects.province.value), 'Pilih kota / kabupaten');
        selects.regency.disabled = false;
    });
    selects.regency.addEventListener('change', async () => {
        reset('district', 'village'); setManual(false); postal.value = '';
        if (!selects.regency.value) return;
        await fill(selects.district, regionUrl(config.urls.districts, '0000', selects.regency.value), 'Pilih kecamatan');
        selects.district.disabled = false;
    });
    selects.district.addEventListener('change', async () => {
        reset('village'); setManual(false); postal.value = '';
        if (!selects.district.value) return;
        const rows = await fill(selects.village, regionUrl(config.urls.villages, '000000', selects.district.value), 'Pilih kelurahan / desa');
        villages.clear();
        rows.forEach((row) => villages.set(row.code, row));
        selects.village.disabled = false;
    });
    selects.village.addEventListener('change', () => {
        const village = villages.get(selects.village.value);
        setManual(Boolean(village?.code.endsWith('LNY')));
        postal.value = village?.postal_code ?? '';
    });

    /* Cara mengisi alamat: isi manual / pilih dari peta (Leaflet + OpenStreetMap, dimuat saat tab dibuka) */

    const mapPart = $('[data-map-part]', form);
    const mapBox = $('[data-pick-map]', form);
    const mapHint = $('[data-map-hint]', form);
    const pinInfo = $('[data-pin-info]', form);
    const geoButton = $('[data-geo-button]', form);
    let mode = 'manual';
    let pin = null;
    let map = null;
    let marker = null;
    let leaflet = null;

    async function ensureMap() {
        if (map) {
            map.invalidateSize();
            return true;
        }
        mapHint.textContent = 'Memuat peta…';
        try {
            const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            leaflet = module.default ?? module;
            map = leaflet.map(mapBox, { center: MAP_CENTER, zoom: 12, zoomControl: false });
            leaflet.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
            leaflet.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);
            map.on('click', (event) => setPin(event.latlng.lat, event.latlng.lng, 'di peta'));
            mapHint.textContent = pin ? 'Ketuk lagi untuk memindah titik' : 'Ketuk peta untuk menandai rumahmu';
            return true;
        } catch {
            mapHint.textContent = 'Peta tidak bisa dimuat';
            setError('pin', 'Peta tidak bisa dimuat. Pilih “Isi manual” untuk mengisi alamat.');
            return false;
        }
    }

    function setPin(lat, lng, source) {
        pin = { lat, lng };
        const icon = leaflet.divIcon({ className: 'hl-pin', html: PIN_SVG, iconSize: [32, 42], iconAnchor: [16, 40] });
        if (marker) marker.setLatLng([lat, lng]);
        else marker = leaflet.marker([lat, lng], { icon, keyboard: false }).addTo(map);
        pinInfo.hidden = false;
        pinInfo.textContent = `✓ Titik ${source} dipilih (${lat.toFixed(5)}, ${lng.toFixed(5)}). Lengkapi alamat detail di bawah agar kurir mudah menemukan rumahmu.`;
        mapHint.textContent = 'Ketuk lagi untuk memindah titik';
        setError('pin', '');
    }

    $$('[data-mode]', form).forEach((button) => button.addEventListener('click', async () => {
        mode = button.dataset.mode;
        $$('[data-mode]', form).forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        mapPart.hidden = mode !== 'peta';
        setError('pin', '');
        if (mode === 'peta') await ensureMap();
    }));

    geoButton.addEventListener('click', async () => {
        setError('pin', '');
        if (!navigator.geolocation) {
            setError('pin', 'Browser ini tidak bisa membaca lokasi. Ketuk peta atau pilih Isi manual.');
            return;
        }
        if (!(await ensureMap())) return;
        geoButton.textContent = 'Mencari lokasi…';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                geoButton.textContent = '◎ Gunakan lokasi saya';
                setPin(coords.latitude, coords.longitude, 'dari GPS');
                map.setView([coords.latitude, coords.longitude], 17);
            },
            () => {
                geoButton.textContent = '◎ Gunakan lokasi saya';
                setError('pin', 'Lokasi tidak bisa dibaca (izin ditolak atau tidak tersedia). Ketuk peta untuk menandai, atau pilih Isi manual.');
            },
            { timeout: 8000 },
        );
    });

    /* Pemeriksaan cepat di browser; server tetap memeriksa ulang semuanya. */

    function validate() {
        const errors = {};
        const name = field('customer_name').value.trim();
        const phoneDigits = field('customer_phone').value.replace(/\D/g, '');
        if (!name) errors.customer_name = ['Tulis nama penerima.'];
        if (phoneDigits.length < 10 || phoneDigits.length > 14) errors.customer_phone = ['Nomor belum lengkap. Tulis 10–14 angka, contoh 081234567890.'];
        if (!selects.province.value) errors['address.province_code'] = ['Pilih provinsi.'];
        else if (!selects.regency.value) errors['address.regency_code'] = ['Pilih kota atau kabupaten.'];
        else if (!selects.district.value) errors['address.district_code'] = ['Pilih kecamatan.'];
        else if (!selects.village.value) errors['address.village_code'] = ['Pilih kelurahan atau desa.'];
        else if (!manualVillage.hidden && !field('manual_village_name').value.trim()) errors['address.manual_village_name'] = ['Tulis nama kelurahan atau desa.'];
        if (postal.value.trim() && !/^\d{5}$/.test(postal.value.trim())) errors['address.postal_code'] = ['Kode pos harus 5 angka.'];
        if (field('street_address').value.trim().length < 10) errors['address.street_address'] = ['Alamat terlalu pendek. Tulis jalan, nomor rumah, dan RT/RW.'];
        if (mode === 'peta' && !pin) errors.pin = ['Tandai lokasi di peta, atau pilih Isi manual.'];
        return errors;
    }

    /* Kirim pesanan */

    async function placeOrder() {
        showAlert('');
        submit.disabled = true;
        const original = submit.textContent;
        submit.textContent = 'Menyimpan pesanan…';
        try {
            const address = {
                province_code: selects.province.value, regency_code: selects.regency.value, district_code: selects.district.value,
                village_code: selects.village.value || null, manual_village_name: field('manual_village_name').value.trim() || null,
                postal_code: postal.value.trim() || null, street_address: field('street_address').value.trim(), landmark: field('landmark').value.trim() || null,
                ...(mode === 'peta' && pin ? { latitude: Number(pin.lat.toFixed(6)), longitude: Number(pin.lng.toFixed(6)) } : {}),
            };
            const response = await postJson(config.urls.order, {
                items: toRequestItems(cart.read()), promo_code: promoStore.get() || null, customer_phone: field('customer_phone').value.trim(),
                customer_name: field('customer_name').value.trim(), address, notes: field('notes').value.trim() || null,
                idempotency_key: idempotencyKey, source: sessionStorage.getItem('halu_ref'), accept_changes: acceptChanges,
            });
            const result = await response.json().catch(() => ({}));

            if (response.status === 409 && result.error_code === 'changes_require_approval') {
                renderSummary(result.review);
                $('[data-approval-list]', approvalBox).replaceChildren(...result.changes.map((change) => h('li', { text: change.message })));
                approvalBox.hidden = false;
                approvalBox.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
                return;
            }
            if (response.status === 422) {
                const shown = showErrors(result.errors ?? {});
                if (!result.errors) showAlert('Pesanan belum bisa dikirim', result.message ?? '');
                else showAlert(shown ? 'Ada isian yang perlu diperbaiki' : 'Pesanan belum bisa dikirim', shown ? 'Lihat tulisan merah di bawah kolom.' : Object.values(result.errors)[0][0]);
                return;
            }
            if (!response.ok) {
                showAlert('Pesanan belum bisa disimpan', result.message ?? 'Coba lagi sebentar lagi.');
                return;
            }

            cart.clear();
            promoStore.set('');
            sessionStorage.removeItem('halu_idem');
            window.open(result.whatsapp_url, '_blank', 'noopener');
            location.href = result.sent_url;
        } catch {
            showAlert('Koneksi bermasalah', 'Pesanan belum tersimpan, coba lagi.');
        } finally {
            submit.disabled = false;
            submit.textContent = original;
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        approvalBox.hidden = true;
        const errors = validate();
        if (Object.keys(errors).length > 0) {
            showErrors(errors);
            showAlert(`${Object.keys(errors).length} isian perlu diperbaiki`, 'Lihat tulisan merah di bawah kolom.');
            (form.elements[Object.keys(errors)[0].replace(/^address\./, '')])?.focus?.({ preventScroll: true });
            return;
        }
        clearErrors();
        placeOrder();
    });

    $('[data-approval-accept]', approvalBox).addEventListener('click', () => {
        acceptChanges = true;
        if (latestReview) syncCart(latestReview);
        approvalBox.hidden = true;
        placeOrder();
    });
    $('[data-approval-cancel]', approvalBox).addEventListener('click', () => { approvalBox.hidden = true; });

    if (cart.read().items.length === 0) showEmpty();
    else runReview();
}

/* ---------- Halaman detail menu (/menu/{slug}) ---------- */

function initDetailPage() {
    const form = $('[data-item-detail-form]');
    if (!form || !form.dataset.menu) return;

    let menu;
    try {
        menu = JSON.parse(form.dataset.menu);
    } catch {
        return;
    }

    let quantity = 1;
    const priceNode = $('[data-detail-price]');
    const wasNode = $('[data-detail-was]');
    const summaryNode = $('[data-detail-summary]');
    const weightNode = $('[data-detail-weight]');
    const qtyNode = $('[data-detail-qty]', form);
    const minus = $('[data-qty-minus]', form);
    const plus = $('[data-qty-plus]', form);
    const noteInput = $('[data-detail-note]', form);
    const submitLabel = $('[data-detail-submit-label]', form);
    const errorNode = $('[data-detail-error]', form);
    const baseLabel = form.dataset.submitLabel || config.labels.addToCart || 'Tambah ke keranjang';
    const formatPrice = (amount) => `Rp ${Number(amount).toLocaleString('id-ID')}`;

    const groupName = (group) => (SIZE_GROUP.test(group.name) ? 'berat' : group.name.toLowerCase());
    const checkedOption = (group) => {
        const input = form.querySelector(`input[name="group-${group.id}"]:checked`);
        return input && input.value ? group.options.find((o) => String(o.id) === input.value) ?? null : null;
    };
    const picks = () => menu.option_groups.map((group) => ({ group, option: checkedOption(group) })).filter(({ option }) => option);

    function refresh() {
        const chosen = picks();
        const extraPrice = chosen.reduce((sum, { option }) => sum + option.extra_price, 0);
        const extraWeight = chosen.reduce((sum, { option }) => sum + option.extra_weight_grams, 0);
        const unit = menu.unit_price + extraPrice;
        const was = menu.unit_price < menu.base_price ? menu.base_price + extraPrice : null;
        const grams = menu.weight_grams + extraWeight;
        const weight = weightText(grams);
        const names = chosen.filter(({ group }) => !SIZE_GROUP.test(group.name)).map(({ option }) => option.name);

        if (priceNode) priceNode.textContent = formatPrice(unit);
        if (wasNode) {
            wasNode.textContent = was ? formatPrice(was) : '';
            wasNode.hidden = !was;
        }
        if (summaryNode) summaryNode.textContent = [weight, ...names].join(' · ');
        if (weightNode) weightNode.textContent = grams >= 1000 ? `${weight} (${grams} g)` : `${grams} g`;
        if (qtyNode) qtyNode.textContent = quantity;
        if (minus) minus.disabled = quantity <= 1;
        if (plus) plus.disabled = quantity >= MAX_QTY;
        if (submitLabel) submitLabel.textContent = `${baseLabel} · ${formatPrice(unit * quantity)}`;
        if (errorNode) errorNode.hidden = true;
    }

    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-option-input]')) refresh();
    });
    minus?.addEventListener('click', () => {
        quantity = Math.max(1, quantity - 1);
        refresh();
    });
    plus?.addEventListener('click', () => {
        quantity = Math.min(MAX_QTY, quantity + 1);
        refresh();
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const missing = menu.option_groups.find((group) => group.is_required && !checkedOption(group));
        if (missing) {
            if (errorNode) {
                errorNode.textContent = `Pilih ${groupName(missing)} dulu.`;
                errorNode.hidden = false;
            }
            form.querySelector(`input[name="group-${missing.id}"]`)?.focus();
            return;
        }

        addToCart({
            menu_id: menu.id,
            name: menu.name,
            slug: menu.slug,
            photo_url: menu.photo_url,
            base_price: menu.base_price,
            unit_price: menu.unit_price,
            weight_grams: menu.weight_grams,
            options: picks().map(({ group, option }) => ({
                group_id: group.id,
                group_name: group.name,
                option_id: option.id,
                name: option.name,
                extra_price: option.extra_price,
                extra_weight_grams: option.extra_weight_grams,
            })),
            notes: noteInput?.value ?? '',
            quantity,
        });
    });

    refresh();
}

/* ---------- Mulai ---------- */

function start() {
    rememberSource();
    initDialogs();
    initCartPanel();
    initAddButtons();
    initDetailPage();
    initCartPage();
    initCheckout();
    document.addEventListener('cart:change', renderCart);
    window.addEventListener('storage', (event) => event.key === CART_KEY && renderCart());
    renderCart();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
