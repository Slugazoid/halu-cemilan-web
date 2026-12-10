/*
 * Keranjang melayang, dialog varian/detail produk, dan checkout storefront (tanpa akun).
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

function renderPicker(mode, dialog, form, menu) {
    let quantity = 1;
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
        buyLabel.textContent = `Tambah · ${rupiah(unit * quantity)}`;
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
                group.is_required ? null : chip(group, null, true),
                ...group.options.map((option, index) => chip(group, option, group.is_required && sizeFirst && index === 0))));
    });

    const noteId = `vNote-${mode}`;
    const note = h('input', { id: noteId, type: 'text', maxlength: '100', placeholder: 'Contoh: dibungkus terpisah', autocomplete: 'off' });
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
        addToCart({
            menu_id: menu.id, name: menu.name, slug: menu.slug, photo_url: menu.photo_url, base_price: menu.base_price, unit_price: menu.unit_price, weight_grams: menu.weight_grams,
            options: picks().map(({ group, option }) => ({ group_id: group.id, group_name: group.name, option_id: option.id, name: option.name, extra_price: option.extra_price, extra_weight_grams: option.extra_weight_grams })),
            notes: note.value, quantity,
        });
    };
}

async function openPicker(mode, menuId, fallbackUrl) {
    const dialog = $(mode === 'detail' ? '[data-detail-dialog]' : '[data-variant-dialog]');
    const form = $('form', dialog);
    form.className = mode === 'detail' ? 'product-detail' : 'variant-body';
    form.onsubmit = (event) => event.preventDefault();
    form.replaceChildren(h('div', { class: mode === 'detail' ? 'detail-copy' : '' }, h('p', { class: 'vone', role: 'status', text: 'Memuat pilihan…' })));
    openDialog(dialog);

    try {
        const response = await fetch(config.urls.menuOptions.replace('__ID__', menuId), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        renderPicker(mode, dialog, form, await response.json());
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

/* ---------- Halaman checkout ---------- */

function toCartItem(line, bases = new Map()) {
    return {
        menu_id: line.menu_id, name: line.name, slug: line.slug, photo_url: line.photo_url, base_price: bases.get(line.menu_id) ?? null, unit_price: line.unit_price, weight_grams: line.menu_weight_grams,
        options: line.options, notes: line.notes, quantity: line.quantity,
    };
}

function toRequestItems(data) {
    return data.items.map((item) => ({
        menu_id: item.menu_id, name: item.name, quantity: item.quantity, notes: item.notes, expected_price: cart.unitTotal(item),
        options: item.options.map((o) => ({ group_id: o.group_id, option_id: o.option_id })),
    }));
}

function initCheckout() {
    const root = $('[data-checkout-root]');
    if (!root) return;

    const form = $('[data-checkout-form]', root);
    const summary = $('[data-checkout-summary]', root);
    const submit = $('[data-checkout-submit]', root);
    const alertBox = $('[data-checkout-alert]', root);
    const approvalBox = $('[data-checkout-approval]', root);
    const promoInput = form.elements.promo_code;
    // Kode yang dipilih lewat tombol "Pakai" di halaman Promo.
    try {
        const savedCode = localStorage.getItem('halu_promo_code');
        if (savedCode && !promoInput.value) promoInput.value = savedCode;
        localStorage.removeItem('halu_promo_code');
    } catch {
        /* penyimpanan browser tidak tersedia: abaikan */
    }
    const field = (name) => form.elements[name];
    let acceptChanges = false;
    let latestReview = null;

    let idempotencyKey = sessionStorage.getItem('halu_idem');
    if (!idempotencyKey) {
        idempotencyKey = crypto.randomUUID();
        sessionStorage.setItem('halu_idem', idempotencyKey);
    }

    const showAlert = (message) => {
        alertBox.textContent = message ?? '';
        alertBox.classList.toggle('hidden', !message);
        if (message) alertBox.scrollIntoView({ block: 'center', behavior: 'smooth' });
    };

    const showErrors = (errors = {}) => {
        $$('[data-error-for]', form).forEach((node) => { node.textContent = ''; node.classList.add('hidden'); });
        let first = null;
        for (const [name, messages] of Object.entries(errors)) {
            const node = form.querySelector(`[data-error-for="${name}"]`) ?? form.querySelector(`[data-error-for="${name.split('.')[0]}"]`);
            if (node) { node.textContent = messages[0]; node.classList.remove('hidden'); first ??= node; }
        }
        first?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    };

    const requestBody = (extra = {}) => ({
        items: toRequestItems(cart.read()),
        promo_code: promoInput.value.trim() || null,
        customer_phone: field('customer_phone').value.trim() || null,
        ...extra,
    });

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
        body: JSON.stringify(body),
    });

    function renderSummary(review) {
        latestReview = review;
        const promo = review.promo;
        const rows = review.lines.map((line) => h('li', { class: 'flex items-start justify-between gap-3 text-sm' },
            h('div', { class: 'min-w-0' },
                h('p', { class: 'font-semibold break-words', text: `${line.name} ×${line.quantity}` }),
                line.options.length ? h('p', { class: 'text-muted-foreground', text: line.options.map((o) => o.name).join(', ') }) : null,
                line.notes ? h('p', { class: 'text-muted-foreground', text: `Catatan: ${line.notes}` }) : null),
            h('p', { class: 'shrink-0 font-semibold', text: rupiah(line.line_total) })));

        const totals = [
            h('div', { class: 'flex justify-between' }, h('span', { text: 'Subtotal' }), h('span', { text: rupiah(review.subtotal) })),
            promo.valid ? h('div', { class: 'flex justify-between text-brand' }, h('span', { text: `Kode promo ${promo.code}` }), h('span', { text: `−${rupiah(promo.discount)}` })) : null,
            h('div', { class: 'flex justify-between text-lg font-bold' }, h('span', { text: 'Total estimasi' }), h('span', { text: rupiah(review.total_estimate) })),
            h('p', { class: 'text-xs text-muted-foreground', text: `Total berat ${review.total_weight_grams.toLocaleString('id-ID')} g. Ongkir ekspedisi dan total akhir dikonfirmasi penjual lewat WhatsApp.` }),
        ];
        summary.replaceChildren(h('ul', { class: 'grid gap-3' }, rows), h('div', { class: 'grid gap-2 border-t border-border pt-3' }, totals));

        const promoMessage = $('[data-promo-message]', form);
        promoMessage.textContent = promo.code ? (promo.valid ? `Kode ${promo.code} berlaku: potongan ${rupiah(promo.discount)}.` : promo.reason ?? '') : '';
        promoMessage.className = `text-sm font-semibold ${promo.valid ? 'text-green-700' : 'text-brand'}`;
    }

    /** Samakan keranjang di browser dengan hasil hitung server. */
    function syncCart(review) {
        const bases = new Map(cart.read().items.map((item) => [item.menu_id, item.base_price]));
        cart.write({ version: 1, items: review.lines.map((line) => toCartItem(line, bases)) });
    }

    async function runReview({ announce = true } = {}) {
        const data = cart.read();
        if (data.items.length === 0) return null;
        const response = await post(config.urls.review, requestBody());
        if (!response.ok) return null;
        const review = await response.json();
        if (announce && review.changes.length) {
            showAlert(review.changes.map((change) => change.message).join(' '));
            syncCart(review);
        }
        renderSummary(review);
        if (review.lines.length === 0) showEmpty();
        return review;
    }

    function showEmpty() {
        form.classList.add('hidden');
        $('[data-checkout-empty]', root).classList.remove('hidden');
    }

    $('[data-promo-apply]', form).addEventListener('click', () => runReview({ announce: false }));
    field('customer_phone').addEventListener('change', () => promoInput.value.trim() && runReview({ announce: false }));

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
        manualVillage.classList.toggle('hidden', !visible);
        if (!visible) field('manual_village_name').value = '';
    };

    fill(selects.province, config.urls.provinces, 'Pilih provinsi');
    reset('regency', 'district', 'village');

    selects.province.addEventListener('change', async () => {
        reset('regency', 'district', 'village'); setManual(false); postal.value = '';
        if (!selects.province.value) return;
        await fill(selects.regency, regionUrl(config.urls.regencies, '00', selects.province.value), 'Pilih kota/kabupaten');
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
        const rows = await fill(selects.village, regionUrl(config.urls.villages, '000000', selects.district.value), 'Pilih kelurahan/desa');
        villages.clear();
        rows.forEach((row) => villages.set(row.code, row));
        selects.village.disabled = false;
    });
    selects.village.addEventListener('change', () => {
        const village = villages.get(selects.village.value);
        const other = Boolean(village?.code.endsWith('LNY'));
        setManual(other);
        postal.value = village?.postal_code ?? '';
    });

    /* Kirim pesanan */
    async function placeOrder() {
        showAlert('');
        showErrors({});
        submit.disabled = true;
        const original = submit.textContent;
        submit.textContent = 'Menyimpan pesanan…';
        try {
            const address = {
                province_code: selects.province.value, regency_code: selects.regency.value, district_code: selects.district.value,
                village_code: selects.village.value || null, manual_village_name: field('manual_village_name').value.trim() || null,
                postal_code: postal.value.trim() || null, street_address: field('street_address').value.trim(), landmark: field('landmark').value.trim() || null,
            };
            const response = await post(config.urls.order, requestBody({
                customer_name: field('customer_name').value.trim(), address, notes: field('notes').value.trim() || null,
                idempotency_key: idempotencyKey, source: sessionStorage.getItem('halu_ref'), accept_changes: acceptChanges,
            }));
            const result = await response.json().catch(() => ({}));

            if (response.status === 409 && result.error_code === 'changes_require_approval') {
                latestReview = result.review;
                renderSummary(result.review);
                $('[data-approval-list]', approvalBox).replaceChildren(...result.changes.map((change) => h('li', { text: change.message })));
                approvalBox.classList.remove('hidden');
                approvalBox.scrollIntoView({ block: 'center', behavior: 'smooth' });
                return;
            }
            if (response.status === 422) {
                showErrors(result.errors ?? {});
                if (!result.errors) showAlert(result.message);
                else showAlert('Ada isian yang belum benar. Periksa tanda merah di formulir.');
                return;
            }
            if (!response.ok) {
                showAlert(result.message ?? 'Pesanan belum bisa disimpan. Coba lagi sebentar lagi.');
                return;
            }

            cart.clear();
            sessionStorage.removeItem('halu_idem');
            window.open(result.whatsapp_url, '_blank', 'noopener');
            location.href = result.sent_url;
        } catch {
            showAlert('Koneksi bermasalah. Pesanan belum tersimpan, coba lagi.');
        } finally {
            submit.disabled = false;
            submit.textContent = original;
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        placeOrder();
    });

    $('[data-approval-accept]', approvalBox).addEventListener('click', () => {
        acceptChanges = true;
        if (latestReview) syncCart(latestReview);
        approvalBox.classList.add('hidden');
        placeOrder();
    });
    $('[data-approval-cancel]', approvalBox).addEventListener('click', () => approvalBox.classList.add('hidden'));

    if (cart.read().items.length === 0) showEmpty();
    else runReview();
}

/* ---------- Mulai ---------- */

function start() {
    rememberSource();
    initDialogs();
    initCartPanel();
    initAddButtons();
    initCheckout();
    document.addEventListener('cart:change', renderCart);
    window.addEventListener('storage', (event) => event.key === CART_KEY && renderCart());
    renderCart();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
