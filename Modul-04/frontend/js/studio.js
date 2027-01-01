// ===== Halaman Creator Studio (studio.html), khusus role creator =====

let editingId = null; // null = tambah, berisi id = ubah

function resetForm() {
  $('#media-form').reset();
  editingId = null;
  $('#form-title').textContent = 'Tambah konten';
  $('#save-media').textContent = 'Simpan konten';
  $('#cancel-edit').classList.add('hidden');
  $('#field-errors').textContent = '';
}

async function loadStudio() {
  $('#studio-status').textContent = 'Memuat konten creator...';
  $('#studio-grid').innerHTML = '';
  try {
    const result = await apiFetch('/studio/media');
    const items = result.data || [];
    $('#studio-status').textContent = items.length ? '' : 'Kamu belum memiliki konten.';
    $('#studio-grid').innerHTML = items.map((item) => mediaCard(item,
      `<div class="card-actions">
         <button class="button secondary" data-edit="${item.id}">Ubah</button>
         <button class="button" data-delete="${item.id}">Hapus</button>
       </div>`)).join('');
    document.querySelectorAll('[data-edit]').forEach((b) =>
      b.addEventListener('click', () => editMedia(items.find((x) => String(x.id) === b.dataset.edit))));
    document.querySelectorAll('[data-delete]').forEach((b) =>
      b.addEventListener('click', () => deleteMedia(b)));
  } catch (e) {
    $('#studio-status').textContent = `Gagal memuat Creator Studio: ${e.message}`;
    showNotice(e.message, true);
  }
}

function editMedia(item) {
  resetForm();
  editingId = item.id;
  const form = $('#media-form');
  const fields = ['title', 'type', 'genre', 'release_year', 'rating', 'creator', 'episodes', 'chapters', 'synopsis'];
  fields.forEach((key) => { form.elements[key].value = item[key] ?? ''; });
  form.elements.is_available.checked = Boolean(item.is_available);
  $('#form-title').textContent = 'Ubah konten';
  $('#save-media').textContent = 'Simpan perubahan';
  $('#cancel-edit').classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth' });
}

async function deleteMedia(button) {
  if (!confirm('Yakin ingin menghapus konten ini?')) return;
  button.disabled = true;
  button.textContent = 'Menghapus...';
  try {
    await apiFetch(`/studio/media/${button.dataset.delete}`, { method: 'DELETE' });
    showNotice('Konten berhasil dihapus.');
    resetForm();
    await loadStudio();
  } catch (e) {
    showNotice(e.message, true);
    button.disabled = false;
    button.textContent = 'Hapus';
  }
}

$('#media-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const button = $('#save-media');
  button.disabled = true;
  button.textContent = 'Menyimpan...';
  $('#field-errors').textContent = '';
  $('#form-status').textContent = 'Mengirim data...';

  const formData = new FormData(form); // FormData bisa membawa file
  if (formData.get('rating') === '') formData.delete('rating');
  formData.set('is_available', form.elements.is_available.checked ? '1' : '0');

  try {
    if (editingId) {
      // PHP tidak membaca multipart pada PATCH, jadi kirim POST + _method=PATCH
      formData.append('_method', 'PATCH');
      await apiFetch(`/studio/media/${editingId}`, { method: 'POST', body: formData });
    } else {
      await apiFetch('/studio/media', { method: 'POST', body: formData });
    }
    resetForm();
    $('#form-status').textContent = 'Berhasil menyimpan konten.';
    await loadStudio();
  } catch (err) {
    $('#form-status').textContent = err.message;
    if (err.status === 422) showErrors(err.errors);
    else showNotice(err.message, true);
  } finally {
    button.disabled = false;
    button.textContent = editingId ? 'Simpan perubahan' : 'Simpan konten';
  }
});

$('#cancel-edit').addEventListener('click', resetForm);
if (requireRole('creator')) loadStudio();
