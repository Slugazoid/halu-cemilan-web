/*
 * Keranjang, dialog varian, dan checkout storefront (tanpa akun).
 * Format keranjang di localStorage "halu_cart": lihat docs/05-kontrak-checkout.md.
 * Harga di browser hanya untuk tampilan; server menghitung ulang semuanya.
 */
const CART_KEY = 'halu_cart';
const CART_TTL_MS = 7 * 24 * 60 * 60 * 1000;
const MAX_QTY = 99;
const config = window.haluStore ?? { urls: {}, labels: {} };

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const rupiah = (amount) => `Rp ${Number(amount).toLocaleString('id-ID')}`;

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

/* ---------- Toast ---------- */

function toast(message) {
    const region = $('[data-toast]');
    if (!region) return;
    const node = h('p', { class: 'pointer-events-auto rounded-full bg-ink px-5 py-3 text-sm font-semibold text-cream shadow-lg', text: message });
    region.replaceChildren(node);
    setTimeout(() => node.remove(), 2600);
}

/* ---------- Dialog keranjang ---------- */

function optionText(item) {
    return item.options.map((o) => `${o.group_name}: ${o.name}`).join(' · ');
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
    $$('[data-cart-fab]').forEach((node) => (node.hidden = count === 0 || Boolean($('[data-checkout-root]'))));

    const dialog = $('[data-cart-dialog]');
    if (!dialog) return;

    $('[data-cart-subtotal]', dialog).textContent = rupiah(subtotal);
    $('[data-cart-footer]', dialog).classList.toggle('hidden', data.items.length === 0);

    const body = $('[data-cart-body]', dialog);
    if (data.items.length === 0) {
        body.replaceChildren(
            h('div', { class: 'grid justify-items-center gap-3 py-8 text-center' },
                h('p', { class: 'text-lg font-semibold', text: 'Keranjang masih kosong.' }),
                h('a', { class: 'store-btn store-btn-primary', href: config.urls.catalog, text: 'Lihat menu' })),
        );
        return;
    }

    body.replaceChildren(...data.items.map((item, index) => {
        const stepper = (label, onClick, disabled = false) =>
            h('button', { type: 'button', class: 'inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-border bg-white text-lg font-bold hover:bg-cream disabled:cursor-not-allowed disabled:opacity-40', 'aria-label': label, disabled, onclick: onClick, text: label.startsWith('Kurangi') ? '−' : '+' });

        return h('article', { class: 'grid gap-2 rounded-2xl border border-border bg-white p-3' },
            h('div', { class: 'flex items-start justify-between gap-3' },
                h('div', { class: 'min-w-0' },
                    h('p', { class: 'font-semibold break-words', text: item.name }),
                    optionText(item) ? h('p', { class: 'text-sm text-muted-foreground', text: optionText(item) }) : null),
                h('p', { class: 'shrink-0 font-bold text-brand', text: rupiah(cart.unitTotal(item) * item.quantity) })),
            h('input', {
                type: 'text', maxlength: '100', value: item.notes ?? '', placeholder: 'Catatan (opsional)', 'aria-label': `Catatan untuk ${item.name}`,
                class: 'store-input', onchange: (event) => cart.update(index, { notes: event.target.value.trim() || null }),
            }),
            h('div', { class: 'flex items-center justify-between gap-2' },
                h('div', { class: 'flex items-center gap-2' },
                    stepper(`Kurangi ${item.name}`, () => cart.update(index, { quantity: item.quantity - 1 }), item.quantity <= 1),
                    h('span', { class: 'min-w-8 text-center font-bold', 'aria-live': 'polite', text: item.quantity }),
                    stepper(`Tambah ${item.name}`, () => cart.update(index, { quantity: item.quantity + 1 }), item.quantity >= MAX_QTY)),
                h('button', { type: 'button', class: 'min-h-11 cursor-pointer px-2 text-sm font-semibold text-muted-foreground underline underline-offset-4', onclick: () => cart.remove(index), 'aria-label': `Hapus ${item.name}`, text: 'Hapus' })));
    }));
}

function openDialog(dialog) {
    if (dialog && !dialog.open) dialog.showModal();
}

function initCartDialog() {
    const dialog = $('[data-cart-dialog]');
    if (!dialog) return;
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-cart-open]')) {
            renderCart();
            openDialog(dialog);
        }
    });
    $('[data-cart-clear]', dialog)?.addEventListener('click', () => {
        if (confirm('Kosongkan semua isi keranjang?')) cart.clear();
    });
    $$('dialog').forEach((node) => {
        node.addEventListener('click', (event) => {
            if (event.target === node || event.target.closest('[data-dialog-close]')) node.close();
        });
    });
}

/* ---------- Dialog varian + tombol "+" ---------- */

async function openVariantDialog(menuId, trigger) {
    const dialog = $('[data-variant-dialog]');
    const form = $('[data-variant-form]', dialog);
    const body = $('[data-variant-body]', dialog);
    const errorNode = $('[data-variant-error]', dialog);
    const submit = $('[data-variant-submit]', dialog);

    $('[data-variant-title]', dialog).textContent = trigger.dataset.menuName;
    body.replaceChildren(h('p', { class: 'text-muted-foreground', text: 'Memuat pilihan…' }));
    errorNode.classList.add('hidden');
    submit.disabled = true;
    openDialog(dialog);

    let menu;
    try {
        const response = await fetch(config.urls.menuOptions.replace('__ID__', menuId), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        menu = await response.json();
    } catch {
        body.replaceChildren(h('p', { class: 'font-semibold text-brand', text: 'Pilihan menu tidak dapat dimuat. Coba lagi.' }));
        return;
    }

    let quantity = 1;
    const priceNode = h('span', { class: 'font-bold text-brand' });
    const qtyNode = h('span', { class: 'min-w-8 text-center font-bold', 'aria-live': 'polite' });

    const selected = () => menu.option_groups.map((group) => {
        const checked = form.querySelector(`input[name="group-${group.id}"]:checked`);
        return checked && checked.value ? { group, option: group.options.find((o) => String(o.id) === checked.value) } : { group, option: null };
    });
    const unitTotal = () => menu.unit_price + selected().reduce((sum, { option }) => sum + (option?.extra_price ?? 0), 0);
    const refresh = () => {
        qtyNode.textContent = quantity;
        priceNode.textContent = rupiah(unitTotal() * quantity);
    };

    const groups = menu.option_groups.map((group) => h('fieldset', { class: 'grid gap-2' },
        h('legend', { class: 'mb-1 font-semibold' }, group.name, h('span', { class: 'ml-2 text-xs font-normal text-muted-foreground', text: group.is_required ? 'Wajib dipilih' : 'Opsional' })),
        group.is_required ? null : h('label', { class: 'flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-border bg-white px-3' },
            h('input', { type: 'radio', name: `group-${group.id}`, value: '', checked: true, onchange: refresh }), h('span', { class: 'flex-1', text: 'Tanpa pilihan' })),
        ...group.options.map((option) => h('label', { class: 'flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-border bg-white px-3' },
            h('input', { type: 'radio', name: `group-${group.id}`, value: option.id, onchange: refresh }),
            h('span', { class: 'flex-1', text: option.name }),
            option.extra_price > 0 ? h('span', { class: 'text-sm text-muted-foreground', text: `+${rupiah(option.extra_price)}` }) : null))));

    const notes = h('input', { type: 'text', maxlength: '100', placeholder: 'Catatan (opsional)', 'aria-label': 'Catatan untuk menu ini', class: 'store-input' });
    const stepper = (label, symbol, delta) => h('button', { type: 'button', class: 'inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-border bg-white text-lg font-bold hover:bg-cream', 'aria-label': label, text: symbol, onclick: () => { quantity = Math.min(MAX_QTY, Math.max(1, quantity + delta)); refresh(); } });

    body.replaceChildren(...groups, notes,
        h('div', { class: 'flex items-center justify-between gap-3' },
            h('div', { class: 'flex items-center gap-2' }, stepper('Kurangi jumlah', '−', -1), qtyNode, stepper('Tambah jumlah', '+', 1)), priceNode));
    refresh();
    submit.disabled = false;

    form.onsubmit = (event) => {
        event.preventDefault();
        const picks = selected();
        const missing = picks.find(({ group, option }) => group.is_required && !option);
        if (missing) {
            errorNode.textContent = `Pilih ${missing.group.name} dulu.`;
            errorNode.classList.remove('hidden');
            return;
        }
        const capped = cart.add({
            menu_id: menu.id, name: menu.name, slug: menu.slug, photo_url: menu.photo_url, unit_price: menu.unit_price, weight_grams: menu.weight_grams,
            options: picks.filter(({ option }) => option).map(({ group, option }) => ({ group_id: group.id, group_name: group.name, option_id: option.id, name: option.name, extra_price: option.extra_price, extra_weight_grams: option.extra_weight_grams })),
            notes: notes.value, quantity,
        });
        dialog.close();
        toast(capped ? `Maksimal ${MAX_QTY} per item. ${menu.name} ditambahkan.` : `${menu.name} ditambahkan ke keranjang.`);
    };
}

function initAddButtons() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-to-cart]');
        if (!button || button.disabled) return;
        const { menuId, menuName } = button.dataset;
        if (button.dataset.hasOptions === '1') {
            openVariantDialog(menuId, button);
            return;
        }
        const capped = cart.add({
            menu_id: Number(menuId), name: menuName, slug: button.dataset.menuSlug, photo_url: button.dataset.menuPhoto || null,
            unit_price: Number(button.dataset.menuPrice), weight_grams: Number(button.dataset.menuWeight), options: [], notes: null, quantity: 1,
        });
        toast(capped ? `Maksimal ${MAX_QTY} per item. ${menuName} ditambahkan.` : `${menuName} ditambahkan ke keranjang.`);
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

function toCartItem(line) {
    return {
        menu_id: line.menu_id, name: line.name, slug: line.slug, photo_url: line.photo_url, unit_price: line.unit_price, weight_grams: line.menu_weight_grams,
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
        cart.write({ version: 1, items: review.lines.map(toCartItem) });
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
    initCartDialog();
    initAddButtons();
    initCheckout();
    document.addEventListener('cart:change', renderCart);
    window.addEventListener('storage', (event) => event.key === CART_KEY && renderCart());
    renderCart();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
