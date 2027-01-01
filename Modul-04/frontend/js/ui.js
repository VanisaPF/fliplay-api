// ===== Dipakai semua halaman: notifikasi, menu, route guard, logout, kartu media =====

function showNotice(message, isError = false) {
  const el = $('#notice');
  el.textContent = message;
  el.classList.remove('hidden', 'error');
  if (isError) el.classList.add('error');
}

// Tampilkan pesan yang dititipkan halaman sebelumnya (sekali saja)
function showFlash() {
  const flash = sessionStorage.getItem(flashKey);
  if (!flash) return;
  sessionStorage.removeItem(flashKey);
  const { message, isError } = JSON.parse(flash);
  showNotice(message, isError);
}

// Menu mengikuti role
function renderNav() {
  const logged = Boolean(token());
  $('#account-label').textContent = logged ? `${userName() || 'Akun'} · ${role()}` : 'Belum login';
  $('#logout-btn').classList.toggle('hidden', !logged);
  $('#login-nav').classList.toggle('hidden', logged);
  $('#register-nav').classList.toggle('hidden', logged);
  $('#studio-nav').classList.toggle('hidden', !logged || role() !== 'creator');
  $('#loans-nav').classList.toggle('hidden', !logged || role() !== 'user');
}

// Route guard: belum login atau role salah dialihkan ke halaman login
function requireRole(requiredRole) {
  if (!token()) {
    goTo('login.html', 'Silakan login terlebih dahulu.', true);
    return false;
  }
  if (role() !== requiredRole) {
    goTo('login.html', `403 - Halaman ini hanya untuk role ${requiredRole}.`, true);
    return false;
  }
  return true;
}

// Error validasi (422) ditampilkan per field
function showErrors(errors) {
  $('#field-errors').innerHTML = Object.entries(errors)
    .map(([field, messages]) =>
      `<p><strong>${escapeHtml(field)}:</strong> ${escapeHtml(messages.join(', '))}</p>`)
    .join('');
}

// Cegah XSS
function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

function mediaCard(item, actions = '') {
  const typeNames = { anime: 'Anime', drama: 'Drama', manga: 'Manga', light_novel: 'Light Novel' };
  const cover = item.cover_url
    ? `<img src="${escapeHtml(item.cover_url)}" alt="Cover ${escapeHtml(item.title)}" loading="lazy">`
    : '<span class="cover-placeholder">▶</span>';
  return `<article class="media-card">
    <div class="cover">${cover}</div>
    <div class="media-content">
      <span class="tag">${escapeHtml(typeNames[item.type] || item.type)}</span>
      <h3>${escapeHtml(item.title)}</h3>
      <p class="meta">${escapeHtml(item.genre || 'Genre belum diisi')} · ${item.release_year || 'Tahun —'}
        ${item.rating != null ? '· ★ ' + item.rating : ''}</p>
      <p class="synopsis">${escapeHtml(item.synopsis || 'Belum ada sinopsis.')}</p>
      ${actions}
    </div>
  </article>`;
}

$('#logout-btn').addEventListener('click', async () => {
  const button = $('#logout-btn');
  button.disabled = true;
  button.textContent = 'Keluar...';
  try {
    await apiFetch('/logout', { method: 'POST' });
  } catch (e) {
    // token tetap dihapus walau request gagal
  } finally {
    clearSession();
    goTo('login.html', 'Kamu sudah logout.');
  }
});

// Tombol Back browser: muat ulang agar route guard diperiksa lagi
window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

renderNav();
showFlash();
