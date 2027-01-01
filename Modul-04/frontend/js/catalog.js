// ===== Halaman utama (index.html) =====

async function loadCatalog(page = 1) {
  const searchButton = $('#search-btn');
  searchButton.disabled = true;
  $('#catalog-status').textContent = 'Memuat katalog...';
  $('#catalog-grid').innerHTML = '';
  $('#pagination').innerHTML = '';
  try {
    const params = new URLSearchParams({
      page, search: $('#search').value.trim(), type: $('#type-filter').value,
    });
    const result = await apiFetch(`/media?${params}`, { auth: false }); // route publik
    const items = result.data || [];
    $('#catalog-status').textContent = items.length ? '' : 'Belum ada media yang cocok.';

    $('#catalog-grid').innerHTML = items.map((item) => {
      const button = role() === 'user'
        ? `<div class="card-actions"><button class="button" data-borrow="${item.id}"
             ${item.is_available ? '' : 'disabled'}>${item.is_available ? 'Pinjam' : 'Tidak tersedia'}</button></div>`
        : '';
      return mediaCard(item, button);
    }).join('');
    document.querySelectorAll('[data-borrow]').forEach((b) =>
      b.addEventListener('click', () => borrowMedia(b)));

    for (let p = 1; p <= result.meta.last_page; p++) {
      const b = document.createElement('button');
      b.textContent = p;
      b.disabled = p === result.meta.current_page;
      b.addEventListener('click', () => loadCatalog(p));
      $('#pagination').appendChild(b);
    }
  } catch (e) {
    $('#catalog-status').textContent = `Gagal memuat katalog: ${e.message}`;
  } finally {
    searchButton.disabled = false;
  }
}

async function borrowMedia(button) {
  button.disabled = true;
  button.textContent = 'Meminjam...';
  try {
    await apiFetch(`/media/${button.dataset.borrow}/borrow`, { method: 'POST' });
    showNotice('Media berhasil dipinjam.');
    await loadCatalog();
  } catch (e) {
    showNotice(e.message, true);
    button.disabled = false;
    button.textContent = 'Pinjam';
  }
}

$('#search-btn').addEventListener('click', () => loadCatalog());
$('#search').addEventListener('keydown', (e) => { if (e.key === 'Enter') loadCatalog(); });
$('#type-filter').addEventListener('change', () => loadCatalog());
loadCatalog();
