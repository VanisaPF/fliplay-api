// ===== Halaman Pinjaman Saya (loans.html), khusus role user =====

async function loadLoans() {
  $('#loans-status').textContent = 'Memuat pinjaman...';
  $('#loans-grid').innerHTML = '';
  try {
    const result = await apiFetch('/loans');
    const items = result.data || [];
    $('#loans-status').textContent = items.length ? '' : 'Belum ada media yang sedang kamu pinjam.';
    $('#loans-grid').innerHTML = items.map((loan) => mediaCard(loan.media,
      `<div class="card-actions">
         <small>Dipinjam: ${escapeHtml(new Date(loan.borrowed_at).toLocaleString('id-ID'))}</small>
         <button class="button secondary" data-return="${loan.loan_id}">Kembalikan</button>
       </div>`)).join('');
    document.querySelectorAll('[data-return]').forEach((b) =>
      b.addEventListener('click', () => returnLoan(b)));
  } catch (e) {
    $('#loans-status').textContent = `Gagal memuat pinjaman: ${e.message}`;
  }
}

async function returnLoan(button) {
  button.disabled = true;
  button.textContent = 'Mengembalikan...';
  try {
    await apiFetch(`/loans/${button.dataset.return}/return`, { method: 'POST' });
    showNotice('Media berhasil dikembalikan.');
    await loadLoans();
  } catch (e) {
    showNotice(e.message, true);
    button.disabled = false;
    button.textContent = 'Kembalikan';
  }
}

if (requireRole('user')) loadLoans();
