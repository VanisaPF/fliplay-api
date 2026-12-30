const API_BASE_URL =
    window.FLIPPLAY_API_BASE_URL ||
    'http://127.0.0.1:8000/api';

const $ = (selector) => document.querySelector(selector);

const tokenKey = 'flipplay_token';
const roleKey = 'flipplay_role';
const userKey = 'flipplay_user';

let authMode = 'login';
let catalogPage = 1;
let editingId = null;
let currentView = '';

const token = () => localStorage.getItem(tokenKey);
const role = () => localStorage.getItem(roleKey);
const user = () => localStorage.getItem(userKey);


// ==================== NOTICE ====================

function showNotice(message, error = false) {
    const el = $('#notice');

    el.textContent = message;
    el.classList.remove('hidden', 'error');

    if (error) {
        el.classList.add('error');
    }
}

function clearNotice() {
    $('#notice').classList.add('hidden');
}


// ==================== SESSION ====================

function handleExpiredSession() {
    localStorage.removeItem(tokenKey);
    localStorage.removeItem(roleKey);
    localStorage.removeItem(userKey);

    renderNav();
    showView('auth');

    showNotice(
        'Sesi berakhir atau token tidak valid. Silakan login kembali.',
        true
    );
}


// ==================== API FETCH ====================

async function apiFetch(endpoint, options = {}) {
    const headers = {
        Accept: 'application/json',
        ...(options.headers || {})
    };

    const body = options.body;

    if (token()) {
        headers.Authorization = `Bearer ${token()}`;
    }

    if (
        !(body instanceof FormData) &&
        body !== undefined &&
        body !== null
    ) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(
        `${API_BASE_URL}${endpoint}`,
        {
            ...options,
            headers
        }
    );

    if (response.status === 401) {
        handleExpiredSession();

        throw new Error(
            'Sesi berakhir. Silakan login kembali.'
        );
    }

    const payload =
        response.status === 204
            ? null
            : await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(
            payload?.message || 'Permintaan gagal.'
        );

        error.status = response.status;
        error.errors = payload?.errors || {};

        throw error;
    }

    return payload;
}


// ==================== NAVIGATION ====================

function renderNav() {
    const logged = Boolean(token());

    $('#account-label').textContent = logged
        ? `${user() || 'Akun'} · ${role()}`
        : 'Belum login';

    $('#logout-btn').classList.toggle(
        'hidden',
        !logged
    );

    $('#login-nav').classList.toggle(
        'hidden',
        logged
    );

    $('#studio-nav').classList.toggle(
        'hidden',
        !logged || role() !== 'creator'
    );

    $('#loans-nav').classList.toggle(
        'hidden',
        !logged || role() !== 'user'
    );
}

function showView(view, updateHash = true) {
    if (
        view === 'loans' &&
        (!token() || role() !== 'user')
    ) {
        showView('auth');

        showNotice(
            token()
                ? 'Pinjaman hanya tersedia untuk role user (403).'
                : 'Login terlebih dahulu untuk melihat pinjaman.',
            true
        );

        return;
    }

    if (
        view === 'studio' &&
        (!token() || role() !== 'creator')
    ) {
        showView('auth');

        showNotice(
            token()
                ? 'Creator Studio hanya bisa dibuka oleh creator (403).'
                : 'Login terlebih dahulu untuk membuka Creator Studio.',
            true
        );

        return;
    }

    currentView = view;

    document.querySelectorAll('.view').forEach(el => {
        el.classList.add('hidden');
    });

    $(`#${view}-view`).classList.remove('hidden');

    if (
        updateHash &&
        location.hash !== `#${view}`
    ) {
        location.hash = view;
    }

    clearNotice();

    if (view === 'catalog') {
        loadCatalog();
    }

    if (view === 'studio') {
        loadStudio();
    }

    if (view === 'loans') {
        loadLoans();
    }
}

document.querySelectorAll('[data-view]').forEach(el => {
    el.addEventListener('click', e => {
        e.preventDefault();
        showView(el.dataset.view);
    });
});


// ==================== MEDIA ====================

function typeName(type) {
    return ({
        anime: 'Anime',
        drama: 'Drama',
        manga: 'Manga',
        light_novel: 'Light Novel'
    })[type] || type || 'Media';
}

function mediaCard(item, studio = false) {
    const cover = item.cover_url
        ? `<img
            src="${escapeAttr(item.cover_url)}"
            alt="Cover ${escapeAttr(item.title)}"
            loading="lazy"
        >`
        : '<span class="cover-placeholder">▶</span>';

    const actions = studio
        ? `<div class="card-actions">
            <button
                class="button secondary"
                data-edit="${item.id}"
            >
                Ubah
            </button>

            <button
                class="button"
                data-delete="${item.id}"
            >
                Hapus
            </button>
        </div>`
        : role() === 'user'
        ? `<div class="card-actions">
            <button
                class="button"
                data-borrow="${item.id}"
                ${item.is_available === false ? 'disabled' : ''}
            >
                ${item.is_available === false
                    ? 'Tidak tersedia'
                    : 'Pinjam'}
            </button>
        </div>`
        : '';

    return `<article class="media-card">
        <div class="cover">
            ${cover}
        </div>

        <div class="media-content">
            <span class="tag">
                ${escapeHtml(typeName(item.type))}
            </span>

            <h3>
                ${escapeHtml(item.title)}
            </h3>

            <p class="meta">
                ${escapeHtml(item.genre || 'Genre belum diisi')}
                · ${item.release_year || 'Tahun —'}
                ${item.rating != null ? '· ★ ' + item.rating : ''}
            </p>

            <p class="synopsis">
                ${escapeHtml(item.synopsis || 'Belum ada sinopsis.')}
            </p>

            ${actions}
        </div>
    </article>`;
}

function escapeHtml(value) {
    return String(value ?? '').replace(
        /[&<>"']/g,
        c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[c])
    );
}

function escapeAttr(value) {
    return escapeHtml(value);
}


// ==================== CATALOG ====================

async function loadCatalog(page = 1) {
    catalogPage = page;

    $('#catalog-status').textContent = 'Memuat katalog...';
    $('#catalog-grid').innerHTML = '';
    $('#pagination').innerHTML = '';

    try {
        const params = new URLSearchParams({
            page: String(page),
            search: $('#search').value.trim(),
            type: $('#type-filter').value
        });

        const result = await apiFetch(
            `/media?${params}`
        );

        const items = result.data || [];

        $('#catalog-status').textContent = items.length
            ? ''
            : 'Belum ada media yang cocok.';

        $('#catalog-grid').innerHTML = items
            .map(x => mediaCard(x))
            .join('');

        $('#catalog-grid')
            .querySelectorAll('[data-borrow]')
            .forEach(b => {
                b.addEventListener('click', () => {
                    borrowMedia(b.dataset.borrow);
                });
            });

        const meta = result.meta || {};

        for (let p = 1; p <= meta.last_page; p++) {
            const b = document.createElement('button');

            b.textContent = p;
            b.disabled = p === meta.current_page;

            b.addEventListener('click', () => {
                loadCatalog(p);
            });

            $('#pagination').appendChild(b);
        }
    } catch (e) {
        $('#catalog-status').textContent =
            `Gagal memuat katalog: ${e.message}`;

        showNotice(e.message, true);
    }
}

$('#search-btn').addEventListener('click', () => {
    loadCatalog(1);
});

$('#search').addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        loadCatalog(1);
    }
});

$('#type-filter').addEventListener('change', () => {
    loadCatalog(1);
});


// ==================== BORROW MEDIA ====================

async function borrowMedia(id) {
    const button = $(`[data-borrow="${id}"]`);

    if (button) {
        button.disabled = true;
        button.textContent = 'Meminjam...';
    }

    try {
        await apiFetch(
            `/media/${id}/borrow`,
            { method: 'POST' }
        );

        showNotice('Media berhasil dipinjam.');

        await loadCatalog(catalogPage);
        await loadLoans();
    } catch (e) {
        showNotice(
            e.status === 403
                ? 'Akses ditolak (403): fitur pinjam hanya untuk user.'
                : e.message,
            true
        );
    } finally {
        if (button) {
            button.disabled = false;
            button.textContent = 'Pinjam';
        }
    }
}


// ==================== LOANS ====================

async function loadLoans() {
    if (!token() || role() !== 'user') {
        return;
    }

    $('#loans-status').textContent = 'Memuat pinjaman...';
    $('#loans-grid').innerHTML = '';

    try {
        const result = await apiFetch('/loans');
        const items = result.data || [];

        $('#loans-status').textContent = items.length
            ? ''
            : 'Belum ada media yang sedang kamu pinjam.';

        $('#loans-grid').innerHTML = items
            .map(loan => `
                <div>
                    ${mediaCard(loan.media)}

                    <div class="card-actions">
                        <small>
                            Dipinjam:
                            ${escapeHtml(
                                new Date(loan.borrowed_at)
                                    .toLocaleString('id-ID')
                            )}
                        </small>

                        <button
                            class="button secondary"
                            data-return="${loan.loan_id}"
                        >
                            Kembalikan
                        </button>
                    </div>
                </div>
            `)
            .join('');

        $('#loans-grid')
            .querySelectorAll('[data-return]')
            .forEach(b => {
                b.addEventListener('click', () => {
                    returnLoan(b.dataset.return);
                });
            });
    } catch (e) {
        $('#loans-status').textContent =
            `Gagal memuat pinjaman: ${e.message}`;

        showNotice(e.message, true);
    }
}

async function returnLoan(id) {
    const button = $(`[data-return="${id}"]`);

    if (button) {
        button.disabled = true;
        button.textContent = 'Mengembalikan...';
    }

    try {
        await apiFetch(
            `/loans/${id}/return`,
            { method: 'POST' }
        );

        showNotice('Media berhasil dikembalikan.');

        await loadLoans();
        await loadCatalog(catalogPage);
    } catch (e) {
        showNotice(
            e.status === 403
                ? 'Akses ditolak (403): pinjaman ini bukan milik akunmu.'
                : e.message,
            true
        );
    } finally {
        if (button) {
            button.disabled = false;
            button.textContent = 'Kembalikan';
        }
    }
}


// ==================== AUTHENTICATION ====================

function setAuthMode(mode) {
    authMode = mode;

    $('#auth-title').textContent =
        mode === 'login'
            ? 'Masuk akun'
            : 'Buat akun FlipPlay';

    $('#auth-submit').textContent =
        mode === 'login'
            ? 'Login'
            : 'Register';

    $('#name-wrap').classList.toggle(
        'hidden',
        mode === 'login'
    );

    $('#role-wrap').classList.toggle(
        'hidden',
        mode === 'login'
    );

    $('#auth-form [name=name]').required =
        mode === 'register';

    $('#show-login').classList.toggle(
        'active',
        mode === 'login'
    );

    $('#show-register').classList.toggle(
        'active',
        mode === 'register'
    );
}

$('#show-login').addEventListener('click', () => {
    setAuthMode('login');
});

$('#show-register').addEventListener('click', () => {
    setAuthMode('register');
});


// ==================== AUTH FORM ====================

$('#auth-form').addEventListener('submit', async e => {
    e.preventDefault();

    const form = e.currentTarget;
    const button = $('#auth-submit');

    button.disabled = true;
    button.textContent = 'Memproses...';

    const data = Object.fromEntries(
        new FormData(form)
    );

    try {
        const result = await fetch(
            `${API_BASE_URL}/${authMode === 'login' ? 'login' : 'register'}`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                },
                body: JSON.stringify(data)
            }
        );

        const payload = await result
            .json()
            .catch(() => ({}));

        if (!result.ok) {
            const err = new Error(
                payload.message || 'Autentikasi gagal'
            );

            err.status = result.status;
            err.errors = payload.errors || {};

            throw err;
        }

        if (authMode === 'register') {
            showNotice(
                'Registrasi berhasil. Silakan login dengan akun baru.'
            );

            setAuthMode('login');
            form.reset();

            return;
        }

        localStorage.setItem(tokenKey, payload.token);
        localStorage.setItem(roleKey, payload.user.role);

        localStorage.setItem(
            userKey,
            payload.user.name || payload.user.email
        );

        renderNav();
        showView('catalog');

        showNotice(
            `Login berhasil sebagai ${payload.user.role}.`
        );
    } catch (err) {
        showNotice(
            err.status === 422
                ? Object.values(err.errors).flat().join(' ')
                : err.message,
            true
        );
    } finally {
        button.disabled = false;

        button.textContent =
            authMode === 'login'
                ? 'Login'
                : 'Register';
    }
});


// ==================== LOGOUT ====================

$('#logout-btn').addEventListener('click', async () => {
    const button = $('#logout-btn');

    button.disabled = true;
    button.textContent = 'Keluar...';

    try {
        await apiFetch(
            '/logout',
            { method: 'POST' }
        );
    } catch (e) {
        /* Token tetap dibersihkan walau request logout gagal */
    } finally {
        button.disabled = false;
        button.textContent = 'Logout';

        localStorage.removeItem(tokenKey);
        localStorage.removeItem(roleKey);
        localStorage.removeItem(userKey);

        renderNav();
        showView('catalog');

        showNotice('Kamu sudah logout.');
    }
});


// ==================== MEDIA FORM ====================

function resetMediaForm() {
    const form = $('#media-form');

    form.reset();

    form.elements.media_id.value = '';
    form.elements.is_available.checked = true;

    editingId = null;

    $('#form-title').textContent = 'Tambah konten';
    $('#save-media').textContent = 'Simpan konten';

    $('#cancel-edit').classList.add('hidden');
    $('#field-errors').textContent = '';
}

$('#cancel-edit').addEventListener('click', resetMediaForm);


// ==================== CREATOR STUDIO ====================

async function loadStudio() {
    if (!token() || role() !== 'creator') {
        return;
    }

    $('#studio-status').textContent =
        'Memuat konten creator...';

    $('#studio-grid').innerHTML = '';

    try {
        const result = await apiFetch('/studio/media');
        const items = result.data || [];

        $('#studio-status').textContent = items.length
            ? ''
            : 'Kamu belum memiliki konten.';

        $('#studio-grid').innerHTML = items
            .map(x => mediaCard(x, true))
            .join('');

        $('#studio-grid')
            .querySelectorAll('[data-edit]')
            .forEach(b => {
                b.addEventListener('click', () => {
                    editMedia(
                        items.find(
                            x => String(x.id) === b.dataset.edit
                        )
                    );
                });
            });

        $('#studio-grid')
            .querySelectorAll('[data-delete]')
            .forEach(b => {
                b.addEventListener('click', () => {
                    deleteMedia(b.dataset.delete);
                });
            });
    } catch (e) {
        $('#studio-status').textContent =
            `Gagal memuat Creator Studio: ${e.message}`;

        showNotice(e.message, true);
    }
}


// ==================== EDIT MEDIA ====================

function editMedia(item) {
    if (!item) {
        return;
    }

    editingId = item.id;

    const f = $('#media-form');

    for (const key of [
        'title',
        'type',
        'genre',
        'release_year',
        'rating',
        'creator',
        'episodes',
        'chapters',
        'synopsis'
    ]) {
        f.elements[key].value = item[key] ?? '';
    }

    f.elements.is_available.checked =
        Boolean(item.is_available);

    f.elements.media_id.value = item.id;

    $('#form-title').textContent = 'Ubah konten';
    $('#save-media').textContent = 'Simpan perubahan';

    $('#cancel-edit').classList.remove('hidden');

    f.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}


// ==================== FORM ERRORS ====================

function showErrors(errors) {
    $('#field-errors').innerHTML =
        Object.entries(errors)
            .map(([field, msgs]) => `
                <p>
                    <strong>${escapeHtml(field)}:</strong>
                    ${escapeHtml(msgs.join(', '))}
                </p>
            `)
            .join('');
}


// ==================== SAVE MEDIA ====================

$('#media-form').addEventListener('submit', async e => {
    e.preventDefault();

    if (role() !== 'creator') {
        showNotice(
            'Akses ditolak (403): akun harus ber-role creator.',
            true
        );

        return;
    }

    const form = e.currentTarget;
    const button = $('#save-media');

    button.disabled = true;
    button.textContent = 'Menyimpan...';

    $('#field-errors').textContent = '';
    $('#form-status').textContent = 'Mengirim data...';

    const fd = new FormData(form);

    fd.delete('media_id');

    if (fd.get('rating') === '') {
        fd.delete('rating');
    }

    fd.set(
        'is_available',
        form.elements.is_available.checked ? '1' : '0'
    );

    try {
        const id = editingId;
        let result;

        if (id) {
            if (form.elements.cover.files.length) {
                fd.append('_method', 'PATCH');

                result = await apiFetch(
                    `/studio/media/${id}`,
                    {
                        method: 'POST',
                        body: fd
                    }
                );
            } else {
                fd.delete('cover');
                fd.delete('_method');

                const json = Object.fromEntries(fd);

                json.is_available =
                    form.elements.is_available.checked;

                result = await apiFetch(
                    `/studio/media/${id}`,
                    {
                        method: 'PATCH',
                        body: JSON.stringify(json)
                    }
                );
            }
        } else {
            result = await apiFetch(
                '/studio/media',
                {
                    method: 'POST',
                    body: fd
                }
            );
        }

        $('#form-status').textContent =
            'Berhasil menyimpan konten.';

        resetMediaForm();

        await loadStudio();
        await loadCatalog(catalogPage);
    } catch (err) {
        $('#form-status').textContent = err.message;

        if (err.status === 422) {
            showErrors(err.errors);
        } else {
            showNotice(
                err.status === 403
                    ? 'Akses ditolak (403). Pastikan akun ber-role creator.'
                    : err.message,
                true
            );
        }
    } finally {
        button.disabled = false;

        button.textContent =
            editingId
                ? 'Simpan perubahan'
                : 'Simpan konten';
    }
});


// ==================== DELETE MEDIA ====================

async function deleteMedia(id) {
    if (!confirm('Yakin ingin menghapus konten ini?')) {
        return;
    }

    const button = $(`[data-delete="${id}"]`);

    if (button) {
        button.disabled = true;
        button.textContent = 'Menghapus...';
    }

    try {
        await apiFetch(
            `/studio/media/${id}`,
            { method: 'DELETE' }
        );

        showNotice('Konten berhasil dihapus.');

        await loadStudio();
        await loadCatalog(catalogPage);
    } catch (e) {
        showNotice(
            e.status === 403
                ? 'Akses ditolak (403).'
                : e.message,
            true
        );
    } finally {
        if (button) {
            button.disabled = false;
            button.textContent = 'Hapus';
        }
    }
}


// ==================== HASH NAVIGATION ====================

window.addEventListener('hashchange', () => {
    const target = location.hash.slice(1);

    if (target === currentView) {
        return;
    }

    showView(
        ['catalog', 'auth', 'studio', 'loans'].includes(target)
            ? target
            : 'catalog',
        false
    );
});


// ==================== INITIALIZATION ====================

renderNav();

setAuthMode('login');

showView(
    ['catalog', 'auth', 'studio', 'loans'].includes(
        location.hash.slice(1)
    )
        ? location.hash.slice(1)
        : 'catalog',
    false
);
