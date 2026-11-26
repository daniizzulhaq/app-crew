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

document.addEventListener('DOMContentLoaded', () => {
    initToasts();
    initConfirm();
    initSubmitLoading();
    initQuickSearch();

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
