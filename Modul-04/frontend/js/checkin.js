// Daily check-in, hanya untuk pengguna yang sudah login
async function loadCheckin() {
  const button = $('#checkin-btn');
  try {
    const result = await apiFetch('/check-ins/status');
    $('#checkin-status').textContent =
      `${result.checked_in_today ? 'Sudah' : 'Belum'} check-in hari ini · Streak: ${result.streak} hari`;
    button.disabled = result.checked_in_today;
  } catch (e) {
    $('#checkin-status').textContent = `Gagal memuat check-in: ${e.message}`;
  }
}

$('#checkin-btn').addEventListener('click', async () => {
  const button = $('#checkin-btn');
  button.disabled = true;
  button.textContent = 'Memproses...';
  try {
    const result = await apiFetch('/check-ins', { method: 'POST' });
    showNotice(result.message);
  } catch (e) {
    showNotice(e.message, true);
  }
  button.textContent = 'Check-in';
  await loadCheckin();
});

if (token()) {
  $('#checkin-box').classList.remove('hidden');
  loadCheckin();
}
