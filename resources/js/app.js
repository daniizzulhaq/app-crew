import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const APP = window.APP || { i18n: {} };
const t = (k) => APP.i18n?.[k] ?? k;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------------------------------------------------------------
 * Toast notifikasi: hilang otomatis setelah 6 detik, bisa ditutup
 * ------------------------------------------------------------- */
function closeToast(el) {
    el.classList.add('is-leaving');
    setTimeout(() => el.remove(), 220);
}
function initToasts() {
    document.querySelectorAll('.app-toast').forEach((el) => {
        el.querySelector('[data-toast-close]')?.addEventListener('click', () => closeToast(el));
        // Pesan gagal tetap tampil sampai ditutup agar sempat dibaca
        if (!el.classList.contains('toast-error')) setTimeout(() => closeToast(el), 6000);
    });
}

/* ---------------------------------------------------------------
 * Konfirmasi dengan dialog (form[data-confirm])
 * ------------------------------------------------------------- */
function initConfirm() {
    const modalEl = document.getElementById('confirmModal');
    if (!modalEl) return;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    let pending = null;

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = form;
        document.getElementById('confirmText').textContent = form.dataset.confirm || t('confirmDefault');
        const ok = document.getElementById('confirmOk');
        ok.textContent = form.dataset.confirmButton || ok.dataset.default || ok.textContent;
        modal.show();
    }, true);

    const ok = document.getElementById('confirmOk');
    ok.dataset.default = ok.textContent;
    ok.addEventListener('click', () => {
        if (!pending) return;
        pending.dataset.confirmed = '1';
        modal.hide();
        pending.requestSubmit ? pending.requestSubmit() : pending.submit();
    });
    modalEl.addEventListener('hidden.bs.modal', () => { pending = null; });
}

/* ---------------------------------------------------------------
 * Tombol simpan menampilkan loading & mencegah klik ganda
 * ------------------------------------------------------------- */
function initSubmitLoading() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || form.method.toLowerCase() === 'get' || form.target === '_blank' || form.hasAttribute('data-no-loading')) return;
        const btn = e.submitter || form.querySelector('[type="submit"], button:not([type])');
        if (!btn || btn.classList.contains('btn-close')) return;
        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');
        setTimeout(() => btn.setAttribute('disabled', 'disabled'), 0);
        // Jika halaman tidak berpindah (mis. download file), kembalikan tombol
        setTimeout(() => { btn.classList.remove('is-loading'); btn.removeAttribute('disabled'); btn.removeAttribute('aria-busy'); }, 8000);
    });
}

/* ---------------------------------------------------------------
 * Pencarian cepat crew & kapal di topbar  (tekan "/" untuk fokus)
 * ------------------------------------------------------------- */
function initQuickSearch() {
    const form = document.querySelector('[data-quick-search]');
    if (!form || !APP.searchUrl) return;
    const input = form.querySelector('input');
    const panel = form.querySelector('.qs-panel');
    let timer = null; let controller = null; let active = -1;

    const items = () => [...panel.querySelectorAll('.qs-item')];
    const setActive = (i) => {
        const list = items();
        list.forEach((el) => el.classList.remove('is-active'));
        active = Math.max(-1, Math.min(i, list.length - 1));
        if (active >= 0) { list[active].classList.add('is-active'); list[active].scrollIntoView({ block: 'nearest' }); }
    };
    const open = (html) => { panel.innerHTML = html; panel.hidden = false; input.setAttribute('aria-expanded', 'true'); active = -1; };
    const close = () => { panel.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; };

    const render = (q, data) => {
        let html = '';
        if (data.crews?.length) {
            html += `<div class="qs-group">${esc(t('crews'))}</div>`;
            html += data.crews.map((c) => `<a class="qs-item" href="${esc(c.url)}"><span class="qs-ico fw-bold small">${esc(c.initials)}</span><span><span class="qs-main d-block">${esc(c.title)}</span><span class="qs-sub">${esc(c.subtitle)}</span></span></a>`).join('');
        }
        if (data.vessels?.length) {
            html += `<div class="qs-group">${esc(t('vessels'))}</div>`;
            html += data.vessels.map((v) => `<a class="qs-item" href="${esc(v.url)}"><span class="qs-ico"><i class="bi bi-water"></i></span><span><span class="qs-main d-block">${esc(v.title)}</span><span class="qs-sub">${esc(v.subtitle)}</span></span></a>`).join('');
        }
        if (!html) html = `<div class="qs-empty">${esc(t('noResult'))}</div>`;
        else html += `<a class="qs-item" href="${esc(form.action)}?q=${encodeURIComponent(q)}"><span class="qs-ico"><i class="bi bi-search"></i></span><span class="qs-sub">${esc(t('seeAll'))} “${esc(q)}”</span></a>`;
        open(html);
    };

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 2) { close(); return; }
        timer = setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();
            open(`<div class="qs-empty">${esc(t('searching'))}</div>`);
            try {
                const res = await fetch(`${APP.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                render(q, await res.json());
            } catch (err) {
                if (err.name !== 'AbortError') close();
            }
        }, 220);
    });

    input.addEventListener('keydown', (e) => {
        if (panel.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
        else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); items()[active].click(); }
        else if (e.key === 'Escape') { close(); }
    });
    input.addEventListener('focus', () => { if (panel.innerHTML && input.value.trim().length >= 2) panel.hidden = false; });
    document.addEventListener('click', (e) => { if (!form.contains(e.target)) close(); });

    document.addEventListener('keydown', (e) => {
        const typing = e.target.closest('input, textarea, select, [contenteditable="true"]');
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) { e.preventDefault(); input.focus(); input.select(); }
    });
}

/* ---------------------------------------------------------------
 * Tampilan tanggal dengan nama bulan (mis. "15 Jan 2024").
 * Input date/datetime-local asli tetap ada (disembunyikan) dan tetap
 * mengirim nilai Y-m-d; di atasnya ditampilkan teks berformat yang
 * membuka kalender bawaan browser saat diklik.
 * ------------------------------------------------------------- */
const monthNames = (document.documentElement.lang || 'id').toLowerCase().startsWith('en')
    ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
function formatDateValue(value, withTime) {
    if (!value) return '';
    const [datePart, timePart] = value.split('T');
    const [y, m, d] = datePart.split('-').map(Number);
    if (!y || !m || !d) return value;
    let text = `${String(d).padStart(2, '0')} ${monthNames[m - 1]} ${y}`;
    if (withTime && timePart) text += ` ${timePart.slice(0, 5)}`;
    return text;
}
function enhanceDateInput(input) {
    if (input.dataset.dateEnhanced || typeof input.showPicker !== 'function') return;
    input.dataset.dateEnhanced = '1';
    const withTime = input.type === 'datetime-local';

    const display = document.createElement('input');
    display.type = 'text';
    display.readOnly = true;
    display.className = `${input.className} date-display`;
    display.placeholder = withTime ? 'dd Mmm yyyy hh:mm' : 'dd Mmm yyyy';
    if (input.getAttribute('aria-label')) display.setAttribute('aria-label', input.getAttribute('aria-label'));
    if (input.title) display.title = input.title;
    input.classList.add('date-native');
    input.tabIndex = -1;
    input.after(display);
    input._dateDisplay = display;

    const sync = () => {
        display.value = formatDateValue(input.value, withTime);
        display.disabled = input.disabled;
        display.classList.toggle('d-none', input.classList.contains('d-none'));
        display.classList.toggle('is-invalid', input.classList.contains('is-invalid'));
    };
    const open = () => {
        if (input.disabled) return;
        try { input.showPicker(); } catch { input.focus(); }
    };
    display.addEventListener('click', open);
    display.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') { e.preventDefault(); open(); }
        if ((e.key === 'Backspace' || e.key === 'Delete') && !input.required) {
            e.preventDefault();
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    // Klik label (for=id) memfokuskan input asli: alihkan ke tampilan
    input.addEventListener('focus', () => display.focus());
    input.addEventListener('input', sync);
    input.addEventListener('change', sync);
    input.addEventListener('date:sync', sync);
    // Perubahan atribut (disabled/class) dari script lain ikut tersinkron
    new MutationObserver(sync).observe(input, { attributes: true, attributeFilter: ['disabled', 'class'] });
    sync();
}
function initDateInputs(root = document) {
    root.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(enhanceDateInput);
}
// Input tanggal yang ditambahkan belakangan (mis. baris pengalaman) ikut ditingkatkan
function watchDateInputs() {
    new MutationObserver((mutations) => {
        mutations.forEach((m) => m.addedNodes.forEach((node) => {
            if (node.nodeType !== 1) return;
            if (node.matches?.('input[type="date"], input[type="datetime-local"]')) enhanceDateInput(node);
            else initDateInputs(node);
        }));
    }).observe(document.body, { childList: true, subtree: true });
}

/* ---------------------------------------------------------------
 * Masa berlaku dokumen/sertifikat/medical ([data-validity]):
 * "Berlaku Sampai" = tanggal terbit + masa berlaku − 1 hari.
 * Masa berlaku diisi otomatis dari jenis sertifikat (data-validity-map,
 * dalam bulan) dan tetap bisa diubah; tanggal hasil tetap bisa diedit manual.
 * ------------------------------------------------------------- */
function addPeriod(isoDate, length, unit) {
    const [y, m, d] = isoDate.split('-').map(Number);
    if (!y || !m || !d) return null;
    const months = unit === 'months' ? length : length * 12;
    const target = new Date(Date.UTC(y, m - 1 + months, 1));
    const lastDay = new Date(Date.UTC(target.getUTCFullYear(), target.getUTCMonth() + 1, 0)).getUTCDate();
    target.setUTCDate(Math.min(d, lastDay));
    target.setUTCDate(target.getUTCDate() - 1);
    return target.toISOString().slice(0, 10);
}
function initValidity() {
    document.querySelectorAll('[data-validity]').forEach((box) => {
        const field = (name) => box.querySelector(`[name="${name}"]`);
        const from = field(box.dataset.validityFrom || 'issue_date');
        const expiry = field('expiry_date');
        const length = field('validity_length');
        const unit = field('validity_unit');
        const type = box.dataset.validityType ? field(box.dataset.validityType) : null;
        if (!from || !expiry || !length || !unit) return;

        let map = {};
        try { map = JSON.parse(box.dataset.validityMap || '{}') || {}; } catch { map = {}; }

        const recalc = () => {
            const n = parseInt(length.value, 10);
            if (!from.value || !n || n < 1) return;
            const result = addPeriod(from.value, n, unit.value);
            if (result) { expiry.value = result; expiry.dispatchEvent(new Event('date:sync')); }
        };
        const applyTypeDefault = (andRecalc) => {
            const months = parseInt(map[type?.value] ?? box.dataset.validityDefault, 10);
            if (!months) return;
            if (months % 12 === 0) { length.value = months / 12; unit.value = 'years'; }
            else { length.value = months; unit.value = 'months'; }
            if (andRecalc) recalc();
        };

        // Jenis seumur hidup (data-validity-lifetime): ganti input masa berlaku & tanggal
        // berlaku dengan teks "Seumur Hidup" (input asli dinonaktifkan agar tidak terkirim).
        let lifetimeIds = [];
        try { lifetimeIds = (JSON.parse(box.dataset.validityLifetime || '[]') || []).map(String); } catch { lifetimeIds = []; }
        const lifetimeLabel = box.dataset.validityLifetimeLabel || 'Lifetime';
        const lengthGroup = length.closest('.input-group') || length;
        const makeBadge = (anchor) => {
            const el = document.createElement('input');
            el.type = 'text';
            el.className = 'form-control d-none';
            el.value = lifetimeLabel;
            el.readOnly = true;
            el.tabIndex = -1;
            anchor.after(el);
            return el;
        };
        const lengthBadge = makeBadge(lengthGroup);
        const expiryBadge = makeBadge(expiry);
        const isLifetime = () => !!type && lifetimeIds.includes(String(type.value));
        const applyLifetime = () => {
            const on = isLifetime();
            [lengthGroup, expiry].forEach((el) => el.classList.toggle('d-none', on));
            [lengthBadge, expiryBadge].forEach((el) => el.classList.toggle('d-none', !on));
            [expiry, length, unit].forEach((el) => { el.disabled = on; });
            if (on) { expiry.value = ''; length.value = ''; }
            expiry.dispatchEvent(new Event('date:sync'));
            return on;
        };

        // Saat form dibuka: isi masa berlaku dari jenis, tanpa menimpa tanggal yang sudah ada
        if (!applyLifetime() && !length.value) applyTypeDefault(!expiry.value);

        type?.addEventListener('change', () => {
            if (!applyLifetime()) applyTypeDefault(true);
        });
        [from, length, unit].forEach((el) => {
            el.addEventListener('change', recalc);
            el.addEventListener('input', recalc);
        });
    });
}

/* ---------------------------------------------------------------
 * Ganti bahasa tanpa kehilangan isian form.
 * Tombol bahasa memuat ulang halaman, jadi isian form POST yang sudah
 * diubah disimpan sementara (sessionStorage) lalu dipulihkan setelah
 * halaman tampil dalam bahasa baru. File upload tidak bisa dipulihkan.
 * ------------------------------------------------------------- */
const DRAFT_KEY = 'formDraft';
const draftSkip = (el) => !el.name || el.disabled || ['_token', '_method'].includes(el.name)
    || ['file', 'password', 'submit', 'button', 'reset'].includes(el.type);
const draftForms = () => [...document.querySelectorAll('form')].filter((f) => (f.getAttribute('method') || 'get').toLowerCase() === 'post');
const draftFormKey = (form, index) => `${form.getAttribute('action') || ''}#${index}`;
function showToast(message, type = 'info') {
    const stack = document.getElementById('toastStack');
    if (!stack) return;
    const el = document.createElement('div');
    el.className = `app-toast toast-${type}`;
    el.setAttribute('role', 'status');
    el.innerHTML = `<i class="bi bi-info-circle-fill toast-ico"></i><div>${esc(message)}</div><button type="button" class="btn-close" data-toast-close aria-label="Close"></button>`;
    stack.append(el);
    el.querySelector('[data-toast-close]').addEventListener('click', () => closeToast(el));
    setTimeout(() => closeToast(el), 8000);
}
function initFormDrafts() {
    // Tandai form yang sudah diisi/diubah pengguna
    draftForms().forEach((form) => {
        const mark = (e) => { if (e.isTrusted) form.dataset.dirty = '1'; };
        form.addEventListener('input', mark);
        form.addEventListener('change', mark);
    });

    // Simpan isian sebelum pindah bahasa
    document.querySelectorAll('.lang-switch a').forEach((link) => {
        link.addEventListener('click', () => {
            const forms = {};
            draftForms().forEach((form, i) => {
                if (form.dataset.dirty !== '1') return;
                const fields = [];
                let hadFile = false;
                [...form.elements].forEach((el) => {
                    if (el.type === 'file' && el.files?.length) hadFile = true;
                    if (draftSkip(el)) return;
                    if (el.type === 'checkbox' || el.type === 'radio') fields.push({ n: el.name, v: el.value, c: el.checked });
                    else if (el.multiple) fields.push({ n: el.name, m: [...el.selectedOptions].map((o) => o.value) });
                    else fields.push({ n: el.name, v: el.value });
                });
                forms[draftFormKey(form, i)] = { fields, hadFile, modal: form.closest('.modal')?.id || null };
            });
            if (Object.keys(forms).length) {
                sessionStorage.setItem(DRAFT_KEY, JSON.stringify({ path: location.pathname + location.search, at: Date.now(), forms }));
            }
        });
    });

    // Pulihkan setelah halaman dimuat ulang (maks. 10 menit, halaman yang sama)
    let draft = null;
    try { draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY) || 'null'); } catch { draft = null; }
    sessionStorage.removeItem(DRAFT_KEY);
    if (!draft || draft.path !== location.pathname + location.search || Date.now() - draft.at > 10 * 60 * 1000) return;

    let restored = false;
    let hadFile = false;
    draftForms().forEach((form, i) => {
        const saved = draft.forms[draftFormKey(form, i)];
        if (!saved) return;
        // Beri kesempatan script halaman membuat ulang baris dinamis
        form.dispatchEvent(new CustomEvent('draft:restore', { detail: { fields: saved.fields } }));
        const used = {};
        saved.fields.forEach((f) => {
            const candidates = [...form.elements].filter((el) => el.name === f.n && !draftSkip(el));
            let el;
            if ('c' in f) el = candidates.find((c) => c.value === f.v && (c.type === 'checkbox' || c.type === 'radio'));
            else { used[f.n] = (used[f.n] ?? -1) + 1; el = candidates.filter((c) => c.type !== 'checkbox' && c.type !== 'radio')[used[f.n]]; }
            if (!el) return;
            if ('c' in f) el.checked = f.c;
            else if (f.m) [...el.options].forEach((o) => { o.selected = f.m.includes(o.value); });
            else el.value = f.v;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
        form.dataset.dirty = '1';
        restored = true;
        hadFile = hadFile || saved.hadFile;
        if (saved.modal && window.bootstrap) {
            const modalEl = document.getElementById(saved.modal);
            if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
    if (restored) showToast(hadFile ? `${t('draftRestored')} ${t('draftFileReselect')}` : t('draftRestored'));
}

document.addEventListener('DOMContentLoaded', () => {
    initDateInputs();
    watchDateInputs();
    initValidity();
    initToasts();
    initConfirm();
    initSubmitLoading();
    initQuickSearch();
    initFormDrafts();

    document.querySelectorAll('[data-priority-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = button.closest('.pulse-priorities');
            if (!panel) return;
            const onlyOpen = button.dataset.priorityFilter === 'open';
            const rows = [...panel.querySelectorAll('[data-priority-open]')];
            rows.forEach((row) => { row.hidden = onlyOpen && row.dataset.priorityOpen !== '1'; });
            panel.querySelectorAll('[data-priority-filter]').forEach((filter) => {
                const active = filter === button;
                filter.classList.toggle('is-active', active);
                filter.setAttribute('aria-pressed', String(active));
            });
            const empty = panel.querySelector('[data-priorities-empty]');
            if (empty) empty.hidden = !(onlyOpen && rows.length > 0 && rows.every((row) => row.hidden));
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? button.dataset.hideLabel : button.dataset.showLabel);
            button.querySelector('i')?.classList.toggle('bi-eye', !show);
            button.querySelector('i')?.classList.toggle('bi-eye-slash', show);
        });
    });

    // Tooltip
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    // Baris tabel yang bisa diklik (tr[data-href])
    document.querySelectorAll('tr[data-href]').forEach((tr) => {
        tr.addEventListener('click', (e) => {
            if (!e.target.closest('a, button, input, select, label, form')) window.location.href = tr.dataset.href;
        });
    });

    // Matrix permission: centang semua per baris / per grup / semua
    document.querySelectorAll('[data-check-row]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            document.querySelectorAll(`input[data-row="${toggle.dataset.checkRow}"]`).forEach((cb) => (cb.checked = toggle.checked));
        });
    });
    document.querySelectorAll('[data-check-group]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            document.querySelectorAll(`input[data-group="${toggle.dataset.checkGroup}"]`).forEach((cb) => (cb.checked = toggle.checked));
        });
    });
    document.querySelectorAll('[data-check-all]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const state = btn.dataset.checkAll === '1';
            document.querySelectorAll('.perm-matrix input[type="checkbox"]').forEach((cb) => (cb.checked = state));
        });
    });

    // Preview gambar sebelum upload
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            const [file] = input.files;
            if (target && file) {
                target.src = URL.createObjectURL(file);
                target.classList.remove('d-none');
            }
        });
    });
});
