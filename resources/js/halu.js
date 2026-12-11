/*
 * Interaksi storefront sesuai desain Figma: menu HP dan filter katalog.
 * Filter berjalan di browser terhadap kartu yang sudah dirender server,
 * jadi tanpa JavaScript semua produk tetap tampil.
 */
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const esc = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/* ===== foto kartu: hentikan kilau skeleton saat gambar siap ===== */
const markReady = (img) => img.closest('.sk-img')?.classList.add('ready');
$$('.sk-img img').forEach((img) => {
    if (img.complete) {
        markReady(img);
    } else {
        img.addEventListener('load', () => markReady(img), { once: true });
        img.addEventListener('error', () => markReady(img), { once: true });
    }
});

/* ===== menu HP ===== */
const menuBtn = $('#menuBtn');
const nav = $('#nav');

if (menuBtn && nav) {
    menuBtn.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        menuBtn.setAttribute('aria-expanded', String(open));
        menuBtn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
    nav.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            nav.classList.remove('open');
            menuBtn.setAttribute('aria-expanded', 'false');
        }
    });
}

/* ===== katalog ===== */
const root = $('#catalog-root');

if (root) {
    const PRICES = [
        ['all', 'Semua harga', () => true],
        ['lt20', 'Di bawah Rp20.000', (p) => p < 20000],
        ['20-35', 'Rp20.000–Rp35.000', (p) => p >= 20000 && p <= 35000],
        ['gt35', 'Di atas Rp35.000', (p) => p > 35000],
    ];
    const cards = $$('[data-product]').map((el) => ({
        el,
        cat: el.dataset.cat,
        type: el.dataset.type,
        min: Number(el.dataset.min),
        max: Number(el.dataset.max),
        weights: JSON.parse(el.dataset.weights || '[]'),
        pct: Number(el.dataset.pct),
        promo: el.dataset.promo === '1',
        name: el.dataset.name,
        search: el.dataset.search,
    }));
    const weightOrder = (label) => (label.endsWith('kg') ? parseFloat(label.replace(',', '.')) * 1000 : parseFloat(label));
    const WEIGHTS = [...new Set(cards.flatMap((c) => c.weights))].sort((a, b) => weightOrder(a) - weightOrder(b));
    const CATS = $$('[data-cat]', $('#catFilters')).map((b) => b.dataset.cat);

    const F = {
        cat: root.dataset.initialCat || 'Semua',
        promo: root.dataset.initialPromo === '1',
        type: 'all',
        price: 'all',
        w: [],
        q: root.dataset.initialQ || '',
        sort: 'rek',
    };
    let draft = null;
    const order = new Map(cards.map((c, i) => [c.el, i]));

    const match = (c, f) => {
        if (f.promo && !c.promo) return false;
        const q = f.q.trim().toLocaleLowerCase('id');

        return (
            (f.cat === 'Semua' || c.cat === f.cat) &&
            PRICES.find((x) => x[0] === f.price)[2](c.min) &&
            (!f.w.length || c.weights.some((w) => f.w.includes(w))) &&
            (f.type === 'all' || c.type === f.type) &&
            (!q || c.search.includes(q))
        );
    };
    const cnt = (f, patch) => cards.filter((c) => match(c, { ...f, ...patch })).length;
    const nOn = (f) => Number(f.promo) + Number(f.price !== 'all') + f.w.length + Number(f.type !== 'all');

    const groups = (f, pre) => `
        <fieldset class="fgroup"><legend>Promo</legend><label class="opt"><input type="checkbox" data-f="promo" ${f.promo ? 'checked' : ''}>Sedang promo<small>${cnt(f, { promo: true })}</small></label></fieldset>
        <fieldset class="fgroup"><legend>Jenis</legend>${[['all', 'Semua'], ['satuan', 'Satuan'], ['bundling', 'Paket bundling']]
            .map((x) => `<label class="opt"><input type="radio" name="${pre}type" data-f="type" value="${x[0]}" ${f.type === x[0] ? 'checked' : ''}>${x[1]}<small>${cnt(f, { type: x[0] })}</small></label>`)
            .join('')}</fieldset>
        <fieldset class="fgroup"><legend>Harga</legend>${PRICES.map((x) => {
            const n = cnt(f, { price: x[0] });

            return `<label class="opt"><input type="radio" name="${pre}price" data-f="price" value="${x[0]}" ${f.price === x[0] ? 'checked' : ''} ${n || f.price === x[0] ? '' : 'disabled'}>${x[1]}<small>${n}</small></label>`;
        }).join('')}</fieldset>
        <fieldset class="fgroup"><legend>Berat</legend><div class="wpick">${WEIGHTS.map((w) => {
            const n = cnt(f, { w: [w] });

            return `<label class="vchip sm"><input type="checkbox" data-f="w" value="${esc(w)}" ${f.w.includes(w) ? 'checked' : ''} ${n || f.w.includes(w) ? '' : 'disabled'}>${esc(w)}</label>`;
        }).join('')}</div></fieldset>`;

    const readGroups = (box, f) => {
        f.type = ($('[data-f=type]:checked', box) || { value: 'all' }).value;
        f.price = ($('[data-f=price]:checked', box) || { value: 'all' }).value;
        f.w = $$('[data-f=w]:checked', box).map((i) => i.value);
        f.promo = Boolean($('[data-f=promo]:checked', box));
    };

    const sorters = {
        murah: (a, b) => a.min - b.min,
        mahal: (a, b) => b.max - a.max,
        az: (a, b) => a.name.localeCompare(b.name, 'id'),
        diskon: (a, b) => b.pct - a.pct,
    };

    function render() {
        $('#catFilters').innerHTML = CATS.map(
            (c) => `<button type="button" class="filter" data-cat="${esc(c)}" aria-pressed="${c === F.cat}">${esc(c)} <span style="opacity:.7;font-weight:500">${cnt(F, { cat: c })}</span></button>`,
        ).join('');
        $('#side').innerHTML = groups(F, 's');

        const list = cards.filter((c) => match(c, F));
        const shown = new Set(list.map((c) => c.el));
        const sorted = F.sort === 'rek' ? [...cards].sort((a, b) => order.get(a.el) - order.get(b.el)) : [...cards].sort(sorters[F.sort]);
        const box = $('#products');
        sorted.forEach((c) => {
            c.el.hidden = !shown.has(c.el);
            box.append(c.el);
        });
        $('#empty').hidden = list.length > 0;
        $('#resultsCount').textContent = `Menampilkan ${list.length} dari ${cards.length} produk`;

        const af = [];
        if (F.cat !== 'Semua') af.push(['cat', '', F.cat]);
        if (F.promo) af.push(['promo', '', 'Sedang promo']);
        if (F.type !== 'all') af.push(['type', '', F.type === 'bundling' ? 'Paket bundling' : 'Satuan']);
        if (F.price !== 'all') af.push(['price', '', PRICES.find((x) => x[0] === F.price)[1]]);
        F.w.forEach((w) => af.push(['w', w, w]));
        if (F.q.trim()) af.push(['q', '', `“${F.q.trim()}”`]);
        $('#activeFilters').innerHTML =
            af.map((a) => `<button type="button" class="chip-x" data-unf="${a[0]}" data-v="${esc(a[1])}" aria-label="Hapus filter ${esc(a[2])}">${esc(a[2])}<span aria-hidden="true">×</span></button>`).join('') +
            (af.length > 1 ? '<button type="button" class="clear-all" data-unf="all">Hapus semua</button>' : '');
        $('#fN').textContent = nOn(F) ? ` · ${nOn(F)}` : '';
    }

    $('#catFilters').addEventListener('click', (event) => {
        const button = event.target.closest('[data-cat]');
        if (!button) return;
        F.cat = button.dataset.cat;
        render();
    });
    $('#side').addEventListener('change', () => {
        readGroups($('#side'), F);
        render();
    });
    let timer;
    $('#searchInput').addEventListener('input', (event) => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            F.q = event.target.value;
            render();
        }, 200);
    });
    $('#sortSel').addEventListener('change', (event) => {
        F.sort = event.target.value;
        render();
    });
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-unf]');
        if (!button) return;
        const key = button.dataset.unf;
        if (key === 'all') {
            Object.assign(F, { cat: 'Semua', promo: false, type: 'all', price: 'all', w: [], q: '' });
            $('#searchInput').value = '';
        } else if (key === 'w') {
            F.w = F.w.filter((w) => w !== button.dataset.v);
        } else if (key === 'q') {
            F.q = '';
            $('#searchInput').value = '';
        } else if (key === 'cat') {
            F.cat = 'Semua';
        } else if (key === 'promo') {
            F.promo = false;
        } else {
            F[key] = 'all';
        }
        render();
    });

    /* lembar filter untuk HP */
    const sheet = $('#sheetBg');
    const sheetCount = () => ($('#applySheet').textContent = `Tampilkan ${cnt(draft, {})} produk`);
    const closeSheet = () => {
        sheet.hidden = true;
        $('#openSheet').focus();
    };
    $('#openSheet').addEventListener('click', () => {
        draft = JSON.parse(JSON.stringify(F));
        $('#sheetBody').innerHTML = groups(draft, 'm');
        sheetCount();
        sheet.hidden = false;
        $('#shT').focus();
    });
    $('#sheetBody').addEventListener('change', () => {
        readGroups($('#sheetBody'), draft);
        $('#sheetBody').innerHTML = groups(draft, 'm');
        sheetCount();
    });
    $('#closeSheet').addEventListener('click', closeSheet);
    sheet.addEventListener('click', (event) => {
        if (event.target === sheet) closeSheet();
    });
    sheet.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeSheet();
    });
    $('#resetSheet').addEventListener('click', () => {
        Object.assign(draft, { price: 'all', w: [], type: 'all', promo: false });
        $('#sheetBody').innerHTML = groups(draft, 'm');
        sheetCount();
    });
    $('#applySheet').addEventListener('click', () => {
        Object.assign(F, draft);
        closeSheet();
        render();
    });

    render();
}

/* ===== hero: 3 slide (panah, titik, geser jari, otomatis 7 detik; tanpa tombol jeda) ===== */
const hero = $('[data-hero]');

if (hero) {
    const slides = $$('[data-hero-slide]', hero);
    const dots = $$('[data-hero-dot]', hero);
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = 0;
    let hold = false;
    const show = (next) => {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const on = i === index;
            slide.classList.toggle('on', on);
            slide.toggleAttribute('inert', !on);
            if (on) slide.removeAttribute('aria-hidden');
            else slide.setAttribute('aria-hidden', 'true');
        });
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
    };

    if (slides.length > 1) {
        $('[data-hero-prev]', hero).addEventListener('click', () => show(index - 1));
        $('[data-hero-next]', hero).addEventListener('click', () => show(index + 1));
        dots.forEach((dot) => dot.addEventListener('click', () => show(Number(dot.dataset.heroDot))));
        hero.addEventListener('mouseenter', () => { hold = true; });
        hero.addEventListener('mouseleave', () => { hold = false; });
        hero.addEventListener('focusin', () => { hold = true; });
        hero.addEventListener('focusout', () => { hold = false; });
        hero.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') show(index + 1);
            if (e.key === 'ArrowLeft') show(index - 1);
        });

        let startX = null;
        hero.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; hold = true; }, { passive: true });
        hero.addEventListener('touchend', (e) => {
            hold = false;
            if (startX === null) return;
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
            startX = null;
        });

        if (!reduceMotion) {
            setInterval(() => { if (!hold && !document.hidden) show(index + 1); }, 7000);
        }
    }
}

/* ===== halaman Promo: hitung mundur dan tombol "Pakai" ===== */
const countdown = $('[data-countdown]');

if (countdown) {
    const end = new Date(countdown.dataset.countdown).getTime();
    const cells = Object.fromEntries($$('[data-cd]', countdown).map((el) => [el.dataset.cd, el]));
    const pad = (n) => String(n).padStart(2, '0');
    const tick = () => {
        const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
        cells.d.textContent = pad(Math.floor(left / 86400));
        cells.h.textContent = pad(Math.floor((left % 86400) / 3600));
        cells.m.textContent = pad(Math.floor((left % 3600) / 60));
        cells.s.textContent = pad(left % 60);

        if (left === 0) {
            $('[data-countdown-title]', countdown).textContent = 'Promo sudah berakhir';
            clearInterval(timer);
        }
    };
    const timer = setInterval(tick, 1000);
    tick();
}

$$('[data-voucher-use]').forEach((button) => {
    button.addEventListener('click', async () => {
        const code = button.dataset.voucherUse;
        const message = $('[data-voucher-msg]');

        try {
            localStorage.setItem('halu_promo_code', code);
        } catch {
            /* penyimpanan browser tidak tersedia: kode tetap bisa diketik manual */
        }

        try {
            await navigator.clipboard.writeText(code);
        } catch {
            /* clipboard tidak diizinkan: abaikan */
        }

        if (message) message.textContent = `Kode ${code} disimpan. Masukkan di halaman Detail pesanan.`;
        const label = button.textContent;
        button.textContent = 'Tersalin ✓';
        setTimeout(() => { button.textContent = label; }, 2000);
    });
});
