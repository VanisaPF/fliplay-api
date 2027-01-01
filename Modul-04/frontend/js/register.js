// ===== Halaman register (register.html) =====

$('#register-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const button = e.target.querySelector('[type=submit]');
  button.disabled = true;
  button.textContent = 'Memproses...';
  $('#field-errors').textContent = '';
  try {
    await apiFetch('/register', {
      method: 'POST',
      auth: false,
      body: JSON.stringify(Object.fromEntries(new FormData(e.target))),
    });
    goTo('login.html', 'Registrasi berhasil. Silakan login.');
  } catch (err) {
    if (err.status === 422) showErrors(err.errors);
    else showNotice(err.message, true);
    button.disabled = false;
    button.textContent = 'Register';
  }
});
